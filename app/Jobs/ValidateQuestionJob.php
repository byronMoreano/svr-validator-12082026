<?php

namespace App\Jobs;

use App\Models\Criterion;
use App\Models\Question;
use App\Services\AiValidatorFactory;
use App\Services\ParameterService;
use App\Services\ValidationProcessorService;
use Illuminate\Bus\Batch;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class ValidateQuestionJob implements ShouldQueue
{
    use Batchable;
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 10;

    public int $timeout = 600;

    public bool $failOnTimeout = true;

    private const ALLOWED_STATUSES = [
        'en_validacion_ai',
        'en_validacion_comparativa',
    ];

    private const SUPPORTED_ENGINES = [
        'chatgpt',
        'gemini',
    ];

    private const COMPARATIVE_ENGINE =
        'comparative';

    public function __construct(
        public readonly int $questionId,
        public readonly string $engine,
        public readonly ?int $promptId = null,

        /**
         * TRUE:
         *
         * Este Job pertenece a un grupo de validaciones de la MISMA pregunta.
         * Solo debe persistir.
         *
         * FALSE:
         *
         * Este Job es responsable también de finalizar la pregunta.
         */
        public readonly bool $deferFinalization = false
    ) {
        $this->onQueue(
            $this->resolveQueueName()
        );
    }

    public function handle(
        AiValidatorFactory $validatorFactory,
        ValidationProcessorService $processor
    ): void {
        $engine = $this->normalizeEngine(
            $this->engine
        );

        Log::info(
            'ValidateQuestionJob iniciado.',
            [
                'job_id' =>
                    $this->job?->getJobId(),

                'question_id' =>
                    $this->questionId,

                'engine' =>
                    $engine,

                'prompt_id' =>
                    $this->promptId,

                'defer_finalization' =>
                    $this->deferFinalization,

                'attempt' =>
                    $this->attempts(),

                'batch_id' =>
                    $this->batch()?->id,
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | Batch cancelado
        |--------------------------------------------------------------------------
        */

        if (
            $this->batch() !== null
            && $this->batch()->cancelled()
        ) {
            Log::warning(
                'Job ignorado porque el Batch está cancelado.',
                [
                    'question_id' => $this->questionId,
                    'batch_id' => $this->batch()?->id,
                ]
            );

            return;
        }

        /*
        |--------------------------------------------------------------------------
        | Pregunta
        |--------------------------------------------------------------------------
        */

        $question = Question::query()
            ->with([
                'options',
                'author',
                'career',
            ])
            ->findOrFail(
                $this->questionId
            );

        /*
        |--------------------------------------------------------------------------
        | Estado
        |--------------------------------------------------------------------------
        */

        if (
            ! in_array(
                $question->status,
                self::ALLOWED_STATUSES,
                true
            )
        ) {
            Log::warning(
                'Job omitido por estado no permitido.',
                [
                    'question_id' => $question->id,
                    'status' => $question->status,
                    'engine' => $engine,
                ]
            );

            return;
        }

        /*
        |--------------------------------------------------------------------------
        | Comparative
        |--------------------------------------------------------------------------
        */

        if (
            $engine ===
            self::COMPARATIVE_ENGINE
        ) {
            $this->dispatchComparativeValidation(
                $question
            );

            return;
        }

        /*
        |--------------------------------------------------------------------------
        | Motor individual
        |--------------------------------------------------------------------------
        */

        $this->validateIndividualEngine(
            question: $question,
            engine: $engine,
            validatorFactory: $validatorFactory,
            processor: $processor
        );
    }

    private function validateIndividualEngine(
        Question $question,
        string $engine,
        AiValidatorFactory $validatorFactory,
        ValidationProcessorService $processor
    ): void {
        $this->assertSupportedIndividualEngine(
            $engine
        );

        /*
        |--------------------------------------------------------------------------
        | Evitar validación duplicada
        |--------------------------------------------------------------------------
        */

        if (
            $this->alreadyValidated(
                question: $question,
                engine: $engine,
                promptId: $this->promptId
            )
        ) {
            Log::warning(
                'Validación duplicada omitida.',
                [
                    'question_id' => $question->id,
                    'engine' => $engine,
                    'prompt_id' => $this->promptId,
                ]
            );

            return;
        }

        /*
        |--------------------------------------------------------------------------
        | Criterios
        |--------------------------------------------------------------------------
        */

        $criteria =
            $this->activeCriteria();

        if ($criteria->isEmpty()) {
            throw new RuntimeException(
                'No existen criterios activos para ejecutar la validación IA.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Proveedor
        |--------------------------------------------------------------------------
        */

        $validator =
            $validatorFactory->make(
                $engine
            );

        Log::info(
            'Ejecutando proveedor de IA.',
            [
                'question_id' => $question->id,
                'engine' => $engine,
                'prompt_id' => $this->promptId,
                'criteria_count' => $criteria->count(),
            ]
        );

        $jsonResponse =
            $validator->validate(
                question: $question,
                promptId: $this->promptId,
                criteriaBatch: $criteria
            );

        if (
            trim(
                $jsonResponse
            ) === ''
        ) {
            throw new RuntimeException(
                "El motor {$this->displayEngineName($engine)} "
                . 'devolvió una respuesta vacía.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Persistencia
        |--------------------------------------------------------------------------
        |
        | deferFinalization:
        |
        | FALSE → guarda + finaliza
        | TRUE  → solamente guarda
        */

        $processor->process(
            question: $question,
            jsonResponse: $jsonResponse,
            engineName:
                $this->displayEngineName(
                    $engine
                ),
            promptId: $this->promptId,
            finalizeImmediately:
                ! $this->deferFinalization
        );

        Log::info(
            'ValidateQuestionJob completado.',
            [
                'question_id' => $question->id,
                'engine' => $engine,
                'prompt_id' => $this->promptId,
                'defer_finalization' =>
                    $this->deferFinalization,
            ]
        );
    }

    /**
     * Construye el Batch comparativo.
     *
     * La finalización NO ocurre dentro de los Jobs hijos.
     *
     * Laravel ejecutará then() únicamente cuando todos los Jobs hayan
     * terminado satisfactoriamente.
     */
    private function dispatchComparativeValidation(
        Question $question
    ): void {
        if ($this->batch() !== null) {
            throw new RuntimeException(
                'No se puede iniciar una validación comparativa '
                . 'desde un Job que ya pertenece a un Batch.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Estado
        |--------------------------------------------------------------------------
        */

        if (
            $question->status
            !== 'en_validacion_comparativa'
        ) {
            $question->update([
                'status' =>
                    'en_validacion_comparativa',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Crear solamente Jobs pendientes
        |--------------------------------------------------------------------------
        */

        $jobs = collect(
            self::SUPPORTED_ENGINES
        )
            ->reject(
                fn (string $engine): bool =>
                    $this->alreadyValidated(
                        question: $question,
                        engine: $engine,
                        promptId: $this->promptId
                    )
            )
            ->map(
                fn (string $engine): self =>
                    new self(
                        questionId:
                            $question->id,

                        engine:
                            $engine,

                        promptId:
                            $this->promptId,

                        deferFinalization:
                            true
                    )
            )
            ->values()
            ->all();

        /*
        |--------------------------------------------------------------------------
        | Ambos resultados ya existen
        |--------------------------------------------------------------------------
        */

        if ($jobs === []) {
            Log::info(
                'La comparación ya dispone de ambas validaciones. '
                . 'Se despacha únicamente el finalizador.',
                [
                    'question_id' => $question->id,
                    'prompt_id' => $this->promptId,
                ]
            );

            FinalizeQuestionValidationJob::dispatch(
                questionId: $question->id,
                engineName: 'ChatGPT + Gemini',
                successful: true,
                finalStatus: 'revisado_comparativo'
            );

            return;
        }

        /*
        |--------------------------------------------------------------------------
        | No usar $this dentro de callbacks
        |--------------------------------------------------------------------------
        */

        $questionId =
            $question->id;

        $queueName =
            $this->resolveQueueName();

        /*
        |--------------------------------------------------------------------------
        | Batch
        |--------------------------------------------------------------------------
        */

        $batch = Bus::batch(
            $jobs
        )
            ->name(
                "Validación comparativa - Pregunta #{$questionId}"
            )
            ->onQueue(
                $queueName
            )

            /*
            |--------------------------------------------------------------------------
            | TODOS finalizaron correctamente
            |--------------------------------------------------------------------------
            */

            ->then(
                function (
                    Batch $batch
                ) use (
                    $questionId
                ): void {
                    FinalizeQuestionValidationJob::dispatch(
                        questionId:
                            $questionId,

                        engineName:
                            'ChatGPT + Gemini',

                        successful:
                            true,

                        finalStatus:
                            'revisado_comparativo'
                    );
                }
            )

            /*
            |--------------------------------------------------------------------------
            | Alguno falló definitivamente
            |--------------------------------------------------------------------------
            */

            ->catch(
                function (
                    Batch $batch,
                    Throwable $exception
                ) use (
                    $questionId
                ): void {
                    FinalizeQuestionValidationJob::dispatch(
                        questionId:
                            $questionId,

                        engineName:
                            'ChatGPT + Gemini',

                        successful:
                            false,

                        finalStatus:
                            null,

                        errorMessage:
                            $exception->getMessage()
                    );
                }
            )
            ->dispatch();

        Log::info(
            'Batch comparativo despachado.',
            [
                'question_id' => $questionId,
                'batch_id' => $batch->id,
                'jobs_count' => count($jobs),
                'prompt_id' => $this->promptId,
            ]
        );
    }

    /**
     * @return Collection<int, Criterion>
     */
    private function activeCriteria(): Collection
    {
        return Criterion::query()
            ->where(
                'is_active',
                true
            )
            ->orderBy(
                'sort_order'
            )
            ->orderBy(
                'id'
            )
            ->get();
    }

    /**
     * Evita procesar dos veces:
     *
     * question_id
     * +
     * ai_engine
     * +
     * prompt_id
     */
    private function alreadyValidated(
        Question $question,
        string $engine,
        ?int $promptId
    ): bool {
        $engineName =
            $this->displayEngineName(
                $engine
            );

        $query = $question
            ->validations()
            ->where(
                'status',
                'completado'
            )
            ->whereRaw(
                'LOWER(ai_engine) = ?',
                [
                    mb_strtolower(
                        $engineName
                    ),
                ]
            );

        if ($promptId === null) {
            $query->whereNull(
                'prompt_id'
            );
        } else {
            $query->where(
                'prompt_id',
                $promptId
            );
        }

        return $query->exists();
    }

    private function assertSupportedIndividualEngine(
        string $engine
    ): void {
        if (
            ! in_array(
                $engine,
                self::SUPPORTED_ENGINES,
                true
            )
        ) {
            throw new InvalidArgumentException(
                "Motor IA no soportado: {$engine}."
            );
        }
    }

    private function normalizeEngine(
        string $engine
    ): string {
        return match (
            mb_strtolower(
                trim($engine)
            )
        ) {
            'chatgpt',
            'openai',
            'gpt',
            'gpt-4o',
            'gpt4o' =>
                'chatgpt',

            'gemini',
            'google gemini',
            'gemini-pro',
            'gemini-2.5-pro',
            'gemini-2.5-flash' =>
                'gemini',

            'comparative',
            'comparativo' =>
                self::COMPARATIVE_ENGINE,

            default =>
                throw new InvalidArgumentException(
                    "Motor IA no soportado: {$engine}."
                ),
        };
    }

    private function displayEngineName(
        string $engine
    ): string {
        return match ($engine) {
            'chatgpt' =>
                'ChatGPT',

            'gemini' =>
                'Gemini',

            self::COMPARATIVE_ENGINE =>
                'ChatGPT + Gemini',

            default =>
                throw new InvalidArgumentException(
                    "Motor desconocido: {$engine}."
                ),
        };
    }

    /**
     * Reintentos parametrizados.
     */
    public function backoff(): array
    {
        try {
            $backoff = app(
                ParameterService::class
            )->array(
                'ai.backoff',
                [
                    60,
                    300,
                    600,
                    900,
                ]
            );

            if ($backoff !== []) {
                return array_map(
                    'intval',
                    $backoff
                );
            }
        } catch (Throwable) {
            //
        }

        return [
            60,
            300,
            600,
            900,
        ];
    }

    public function tags(): array
    {
        return [
            'ai-validation',

            "question:{$this->questionId}",

            "engine:{$this->engine}",

            'prompt:'
                . (
                    $this->promptId
                    ?? 'default'
                ),

            'defer-finalization:'
                . (
                    $this->deferFinalization
                    ? 'yes'
                    : 'no'
                ),
        ];
    }

    /**
     * Se ejecuta solamente cuando el Job agotó sus reintentos.
     */
    public function failed(
        Throwable $exception
    ): void {
        $engineName =
            $this->safeEngineName();

        Log::critical(
            'ValidateQuestionJob falló permanentemente.',
            [
                'question_id' =>
                    $this->questionId,

                'engine' =>
                    $engineName,

                'prompt_id' =>
                    $this->promptId,

                'defer_finalization' =>
                    $this->deferFinalization,

                'batch_id' =>
                    $this->batch()?->id,

                'exception_class' =>
                    $exception::class,

                'exception_message' =>
                    $exception->getMessage(),
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | Job agrupado
        |--------------------------------------------------------------------------
        |
        | NO cambiamos estado.
        |
        | Bus::batch()->catch() es responsable de finalizar el fallo.
        */

        if (
            $this->deferFinalization
            && $this->batch() !== null
        ) {
            return;
        }

        /*
        |--------------------------------------------------------------------------
        | Job individual
        |--------------------------------------------------------------------------
        */

        $question = Question::query()
            ->with(
                'author'
            )
            ->find(
                $this->questionId
            );

        if ($question === null) {
            Log::error(
                'No se encontró la pregunta al procesar fallo.',
                [
                    'question_id' =>
                        $this->questionId,
                ]
            );

            return;
        }

        try {
            app(
                ValidationProcessorService::class
            )->processFailure(
                question: $question,
                engineName: $engineName,
                exception: $exception
            );
        } catch (Throwable $failureException) {
            Log::emergency(
                'Falló también el procesamiento del error de IA.',
                [
                    'question_id' =>
                        $this->questionId,

                    'original_exception' =>
                        $exception->getMessage(),

                    'failure_exception_class' =>
                        $failureException::class,

                    'failure_exception_message' =>
                        $failureException->getMessage(),
                ]
            );
        }
    }

    private function safeEngineName(): string
    {
        try {
            return $this->displayEngineName(
                $this->normalizeEngine(
                    $this->engine
                )
            );
        } catch (Throwable) {
            return trim(
                $this->engine
            ) !== ''
                ? trim($this->engine)
                : 'Motor IA desconocido';
        }
    }

    private function resolveQueueName(): string
    {
        try {
            $queue = app(
                ParameterService::class
            )->string(
                'ai.queue',
                'high'
            );

            if (
                $queue !== null
                && trim($queue) !== ''
            ) {
                return trim(
                    $queue
                );
            }
        } catch (Throwable) {
            //
        }

        return 'high';
    }
}