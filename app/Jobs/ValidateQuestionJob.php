<?php

namespace App\Jobs;

use App\Models\Criterion;
use App\Models\Question;
use App\Services\AiValidatorFactory;
use App\Services\ParameterService;
use App\Services\ValidationProcessorService;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use OpenAI\Exceptions\ErrorException;
use OpenAI\Exceptions\RateLimitException;
use RuntimeException;
use Throwable;

class ValidateQuestionJob implements ShouldQueue
{
    use Batchable;
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /*
    |--------------------------------------------------------------------------
    | Configuración del Job
    |--------------------------------------------------------------------------
    */

    public int $tries = 10;

    public int $timeout = 600;

    public bool $failOnTimeout = true;

    /*
    |--------------------------------------------------------------------------
    | Estados
    |--------------------------------------------------------------------------
    */

    private const STATUS_PROCESSING_AI = 'en_validacion_ai';

    private const STATUS_PROCESSING_COMPARATIVE = 'en_validacion_comparativa';

    private const STATUS_SUCCESS_AI = 'revisado_por_ai';

    private const STATUS_SUCCESS_COMPARATIVE = 'revisado_comparativo';

    private const STATUS_ERROR_AI = 'error_validacion_ai';

    /*
    |--------------------------------------------------------------------------
    | Motores
    |--------------------------------------------------------------------------
    */

    private const ENGINE_CHATGPT = 'chatgpt';

    private const ENGINE_GEMINI = 'gemini';

    private const ENGINE_COMPARATIVE = 'comparative';

    /*
    |--------------------------------------------------------------------------
    | Datos serializados
    |--------------------------------------------------------------------------
    */

    public int $questionId;

    public string $engine;

    public ?int $promptId;

    public bool $deferFinalization;

    /**
     * Crear Job.
     */
    public function __construct(
        int $questionId,
        string $engine,
        ?int $promptId = null,
        bool $deferFinalization = false
    ) {
        $this->questionId = $questionId;

        $this->engine = $this->normalizeEngine(
            $engine
        );

        $this->promptId = $promptId;

        $this->deferFinalization = $deferFinalization;

        /*
        |--------------------------------------------------------------------------
        | Cola parametrizada
        |--------------------------------------------------------------------------
        */

        try {
            $queue = app(ParameterService::class)
                ->string(
                    'ai.queue',
                    'high'
                );

            $queue = trim($queue);

            $this->onQueue(
                $queue !== ''
                    ? $queue
                    : 'high'
            );
        } catch (Throwable $e) {
            $this->onQueue('high');

            Log::warning(
                'No fue posible obtener ai.queue desde parametrización.',
                [
                    'question_id' => $this->questionId,
                    'engine' => $this->engine,
                    'message' => $e->getMessage(),
                ]
            );
        }
    }

    /**
     * Ejecutar Job.
     */
    public function handle(
        AiValidatorFactory $validatorFactory,
        ValidationProcessorService $processor
    ): void {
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
                'ValidateQuestionJob cancelado porque el Batch está cancelado.',
                [
                    'question_id' => $this->questionId,
                    'engine' => $this->engine,
                    'batch_id' => $this->batch()?->id,
                ]
            );

            return;
        }

        /*
        |--------------------------------------------------------------------------
        | Cargar pregunta
        |--------------------------------------------------------------------------
        */

        $question = Question::query()
            ->find(
                $this->questionId
            );

        if ($question === null) {
            Log::error(
                'ValidateQuestionJob no encontró la pregunta.',
                [
                    'question_id' => $this->questionId,
                    'engine' => $this->engine,
                ]
            );

            return;
        }

        Log::info(
            'ValidateQuestionJob iniciado.',
            [
                'job_id' => $this->job?->getJobId(),
                'question_id' => $question->id,
                'engine' => $this->engine,
                'prompt_id' => $this->promptId,
                'defer_finalization' => $this->deferFinalization,
                'attempt' => $this->attempts(),
                'batch_id' => $this->batch()?->id,
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | Verificar estado
        |--------------------------------------------------------------------------
        */

        if (
            !$this->questionCanBeProcessed(
                $question
            )
        ) {
            Log::warning(
                'ValidateQuestionJob detenido por estado no procesable.',
                [
                    'question_id' => $question->id,
                    'engine' => $this->engine,
                    'status' => $question->status,
                ]
            );

            return;
        }

        try {
            /*
            |--------------------------------------------------------------------------
            | Validación comparativa
            |--------------------------------------------------------------------------
            */

            if (
                $this->engine ===
                self::ENGINE_COMPARATIVE
            ) {
                $this->dispatchComparativeValidation(
                    $question
                );

                return;
            }

            /*
            |--------------------------------------------------------------------------
            | Validación individual
            |--------------------------------------------------------------------------
            */

            $this->validateIndividualEngine(
                $question,
                $this->engine,
                $validatorFactory,
                $processor
            );

            Log::info(
                'ValidateQuestionJob finalizado correctamente.',
                [
                    'question_id' => $question->id,
                    'engine' => $this->engine,
                    'attempt' => $this->attempts(),
                    'defer_finalization' =>
                        $this->deferFinalization,
                ]
            );
        }

        /*
        |--------------------------------------------------------------------------
        | OpenAI Rate Limit
        |--------------------------------------------------------------------------
        */

        catch (RateLimitException $e) {
            Log::warning(
                'OpenAI Rate Limit alcanzado. Se reintentará.',
                [
                    'question_id' => $question->id,
                    'engine' => $this->engine,
                    'attempt' => $this->attempts(),
                    'max_attempts' => $this->tries,
                    'message' => $e->getMessage(),
                ]
            );

            throw $e;
        }

        /*
        |--------------------------------------------------------------------------
        | OpenAI ErrorException
        |--------------------------------------------------------------------------
        */

        catch (ErrorException $e) {
            if (
                $this->engine === self::ENGINE_CHATGPT
                && $this->isNonRetryableOpenAiError($e)
            ) {
                Log::error(
                    'Error OpenAI no reintentable.',
                    [
                        'question_id' => $question->id,
                        'engine' => $this->engine,
                        'attempt' => $this->attempts(),
                        'exception' => get_class($e),
                        'message' => $e->getMessage(),
                    ]
                );

                $this->markQuestionAsFailed(
                    $question,
                    $e
                );

                $this->fail($e);

                return;
            }

            Log::warning(
                'Error OpenAI considerado reintentable.',
                [
                    'question_id' => $question->id,
                    'engine' => $this->engine,
                    'attempt' => $this->attempts(),
                    'message' => $e->getMessage(),
                ]
            );

            throw $e;
        }

        /*
        |--------------------------------------------------------------------------
        | Errores de programación/configuración
        |--------------------------------------------------------------------------
        */

        catch (
            InvalidArgumentException |
            RuntimeException $e
        ) {
            Log::error(
                'Error no reintentable de configuración en validación IA.',
                [
                    'question_id' => $question->id,
                    'engine' => $this->engine,
                    'attempt' => $this->attempts(),
                    'exception' => get_class($e),
                    'message' => $e->getMessage(),
                ]
            );

            $this->markQuestionAsFailed(
                $question,
                $e
            );

            $this->fail($e);

            return;
        }

        /*
        |--------------------------------------------------------------------------
        | Gemini y resto de excepciones
        |--------------------------------------------------------------------------
        */

        catch (Throwable $e) {
            /*
            |--------------------------------------------------------------------------
            | Gemini
            |--------------------------------------------------------------------------
            */

            if (
                $this->engine ===
                self::ENGINE_GEMINI
            ) {
                /*
                |--------------------------------------------------------------------------
                | Gemini: error transitorio
                |--------------------------------------------------------------------------
                */

                if (
                    $this->isRetryableGeminiError(
                        $e
                    )
                ) {
                    Log::warning(
                        'Error Gemini transitorio. Se aplicará retry/backoff.',
                        [
                            'question_id' => $question->id,
                            'engine' => $this->engine,
                            'attempt' => $this->attempts(),
                            'max_attempts' => $this->tries,
                            'exception' => get_class($e),
                            'message' => $e->getMessage(),
                        ]
                    );

                    throw $e;
                }

                /*
                |--------------------------------------------------------------------------
                | Gemini: error definitivo
                |--------------------------------------------------------------------------
                */

                if (
                    $this->isNonRetryableGeminiError(
                        $e
                    )
                ) {
                    Log::error(
                        'Error Gemini no reintentable.',
                        [
                            'question_id' => $question->id,
                            'engine' => $this->engine,
                            'attempt' => $this->attempts(),
                            'exception' => get_class($e),
                            'message' => $e->getMessage(),
                        ]
                    );

                    $this->markQuestionAsFailed(
                        $question,
                        $e
                    );

                    $this->fail($e);

                    return;
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Otros errores
            |--------------------------------------------------------------------------
            */

            Log::error(
                'Error durante ValidateQuestionJob.',
                [
                    'question_id' => $question->id,
                    'engine' => $this->engine,
                    'attempt' => $this->attempts(),
                    'exception' => get_class($e),
                    'message' => $e->getMessage(),
                ]
            );

            /*
             * Laravel realizará retry según:
             *
             * tries
             * backoff()
             */
            throw $e;
        }
    }

    /**
     * Ejecutar proveedor individual.
     */
    private function validateIndividualEngine(
        Question $question,
        string $engine,
        AiValidatorFactory $validatorFactory,
        ValidationProcessorService $processor
    ): void {
        /*
        |--------------------------------------------------------------------------
        | Criterios
        |--------------------------------------------------------------------------
        */

        $criteria = Criterion::query()
            ->where(
                'is_active',
                true
            )
            ->orderBy('category')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($criteria->isEmpty()) {
            throw new RuntimeException(
                'No existen criterios activos para realizar la validación IA.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Resolver proveedor
        |--------------------------------------------------------------------------
        */

        $validator = $validatorFactory->make(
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

        /*
        |--------------------------------------------------------------------------
        | Ejecutar proveedor
        |--------------------------------------------------------------------------
        */

        $response = $validator->validate(
            $question,
            $this->promptId,
            $criteria
        );

        if (
            !is_string($response)
            || trim($response) === ''
        ) {
            throw new RuntimeException(
                "El motor {$engine} devolvió una respuesta vacía."
            );
        }

        Log::info(
            'Proveedor IA respondió correctamente.',
            [
                'question_id' => $question->id,
                'engine' => $engine,
                'response_length' =>
                    mb_strlen($response),
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | Persistir respuesta
        |--------------------------------------------------------------------------
        */

        $processor->process(
            $question,
            $response,
            $engine,
            $this->promptId,
            !$this->deferFinalization
        );

        Log::info(
            'Respuesta IA procesada correctamente.',
            [
                'question_id' => $question->id,
                'engine' => $engine,
                'defer_finalization' =>
                    $this->deferFinalization,
            ]
        );
    }

    /**
     * Crear Batch comparativo.
     */
    private function dispatchComparativeValidation(
        Question $question
    ): void {
        $questionId = $question->id;

        $chatGptJob = new self(
            questionId: $questionId,
            engine: self::ENGINE_CHATGPT,
            promptId: $this->promptId,
            deferFinalization: true
        );

        $geminiJob = new self(
            questionId: $questionId,
            engine: self::ENGINE_GEMINI,
            promptId: $this->promptId,
            deferFinalization: true
        );

        Bus::batch([
            $chatGptJob,
            $geminiJob,
        ])
            ->name(
                'Comparative Validation for Q: '
                . $questionId
            )

            /*
             * Solo se ejecuta si ambos proveedores
             * terminan correctamente.
             */
            ->then(
                function () use (
                    $questionId
                ): void {
                    FinalizeQuestionValidationJob::dispatch(
                        questionId: $questionId,
                        engineName:
                            self::ENGINE_COMPARATIVE,
                        successful: true,
                        finalStatus:
                            self::STATUS_SUCCESS_COMPARATIVE,
                        errorMessage: null
                    );
                }
            )

            /*
             * Si cualquiera falla definitivamente.
             */
            ->catch(
                function (
                    $batch,
                    Throwable $e
                ) use (
                    $questionId
                ): void {
                    FinalizeQuestionValidationJob::dispatch(
                        questionId: $questionId,
                        engineName:
                            self::ENGINE_COMPARATIVE,
                        successful: false,
                        finalStatus: null,
                        errorMessage:
                            $e->getMessage()
                    );
                }
            )

            ->dispatch();

        Log::info(
            'Batch de validación comparativa creado.',
            [
                'question_id' => $questionId,
                'prompt_id' => $this->promptId,
            ]
        );
    }

    /**
     * Verificar estado válido.
     */
    private function questionCanBeProcessed(
        Question $question
    ): bool {
        /*
         * Job padre comparativo.
         */
        if (
            $this->engine ===
            self::ENGINE_COMPARATIVE
        ) {
            return $question->status ===
                self::STATUS_PROCESSING_COMPARATIVE;
        }

        /*
         * Hijos de Batch:
         *
         * - ChatGPT
         * - Gemini
         *
         * pueden ejecutarse mientras la pregunta esté
         * en estado comparativo.
         */
        if ($this->deferFinalization) {
            return in_array(
                $question->status,
                [
                    self::STATUS_PROCESSING_AI,
                    self::STATUS_PROCESSING_COMPARATIVE,
                ],
                true
            );
        }

        return $question->status ===
            self::STATUS_PROCESSING_AI;
    }

    /**
     * Detectar errores OpenAI definitivos.
     */
    private function isNonRetryableOpenAiError(
        Throwable $e
    ): bool {
        $message = mb_strtolower(
            $e->getMessage()
        );

        $patterns = [
            'incorrect api key',
            'invalid api key',
            'invalid_api_key',
            'authentication',
            'unauthorized',
            'invalid project id',
            'invalid project',
            'project id',
            'model not found',
            'does not exist',
            'unsupported model',
        ];

        foreach ($patterns as $pattern) {
            if (
                str_contains(
                    $message,
                    $pattern
                )
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Detectar errores Gemini transitorios.
     */
    private function isRetryableGeminiError(
        Throwable $e
    ): bool {
        $message = mb_strtolower(
            $e->getMessage()
        );

        $patterns = [
            /*
             * Límites.
             */
            'rate limit',
            'rate_limit',
            'too many requests',
            'resource_exhausted',
            'resource exhausted',
            'quota temporarily',
            '429',

            /*
             * Servicio.
             */
            'service unavailable',
            'temporarily unavailable',
            'unavailable',
            'internal server error',
            'internal error',
            'bad gateway',
            'gateway timeout',

            /*
             * HTTP.
             */
            '500',
            '502',
            '503',
            '504',

            /*
             * Red.
             */
            'timeout',
            'timed out',
            'connection timeout',
            'connection reset',
            'connection refused',
            'network error',
            'network',
        ];

        foreach ($patterns as $pattern) {
            if (
                str_contains(
                    $message,
                    $pattern
                )
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Detectar errores Gemini definitivos.
     */
    private function isNonRetryableGeminiError(
        Throwable $e
    ): bool {
        $message = mb_strtolower(
            $e->getMessage()
        );

        $patterns = [
            /*
             * Autenticación.
             */
            'api key not valid',
            'api key invalid',
            'invalid api key',
            'invalid_api_key',
            'unauthenticated',
            'authentication',
            'unauthorized',

            /*
             * Permisos.
             */
            'permission denied',
            'permission_denied',
            'forbidden',

            /*
             * Modelo.
             */
            'model not found',
            'unsupported model',
            'model does not exist',

            /*
             * Request inválido.
             */
            'invalid argument',
            'invalid_argument',
            'invalid request',

            /*
             * Configuración/billing.
             */
            'billing disabled',
            'billing account',
            'project not found',
        ];

        foreach ($patterns as $pattern) {
            if (
                str_contains(
                    $message,
                    $pattern
                )
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Cambiar pregunta a error.
     */
    private function markQuestionAsFailed(
        Question $question,
        Throwable $exception
    ): void {
        /*
         * Los Jobs hijos de un Batch NO son propietarios
         * del estado final.
         *
         * El FinalizeQuestionValidationJob será responsable.
         */
        if ($this->deferFinalization) {
            return;
        }

        try {
            if ($this->engine === self::ENGINE_COMPARATIVE) {
                app(ValidationProcessorService::class)->finalizeFailedProcessing($question, 'comparative', $exception);
                return;
            }

            $question->refresh();

            if (
                !in_array(
                    $question->status,
                    [
                        self::STATUS_PROCESSING_AI,
                    ],
                    true
                )
            ) {
                return;
            }

            $question->update([
                'status' =>
                    self::STATUS_ERROR_AI,

                'validation_report' => array_replace($question->validation_report ?? [], [
                    'failed_ai_engine' => $this->engine,
                ]),

                'revision_feedback' =>
                    mb_substr(
                        $exception->getMessage(),
                        0,
                        2000
                    ),
            ]);

            Log::warning(
                'Pregunta movida a error_validacion_ai.',
                [
                    'question_id' => $question->id,
                    'engine' => $this->engine,
                    'exception' =>
                        get_class($exception),
                    'message' =>
                        $exception->getMessage(),
                ]
            );
        } catch (Throwable $stateException) {
            Log::critical(
                'No fue posible actualizar el estado después del fallo IA.',
                [
                    'question_id' =>
                        $this->questionId,

                    'engine' =>
                        $this->engine,

                    'original_exception' =>
                        $exception->getMessage(),

                    'state_exception' =>
                        $stateException->getMessage(),
                ]
            );
        }
    }

    /**
     * Política de reintentos.
     */
    public function backoff(): array
    {
        return [
            60,
            300,
            600,
            900,
        ];
    }

    /**
     * Ejecución cuando el Job agota sus intentos.
     */
    public function failed(
        Throwable $exception
    ): void {
        Log::error(
            'ValidateQuestionJob falló definitivamente.',
            [
                'question_id' =>
                    $this->questionId,

                'engine' =>
                    $this->engine,

                'prompt_id' =>
                    $this->promptId,

                'defer_finalization' =>
                    $this->deferFinalization,

                'exception' =>
                    get_class($exception),

                'message' =>
                    $exception->getMessage(),
            ]
        );

        /*
         * Un Job hijo de Batch no modifica el estado
         * directamente.
         */
        if ($this->deferFinalization) {
            return;
        }

        $question = Question::query()
            ->find(
                $this->questionId
            );

        if ($question === null) {
            return;
        }

        $this->markQuestionAsFailed(
            $question,
            $exception
        );
    }

    /**
     * Normalizar motor.
     */
    private function normalizeEngine(
        string $engine
    ): string {
        $engine = mb_strtolower(
            trim($engine)
        );

        return match ($engine) {
            /*
             * OpenAI.
             */
            'chatgpt',
            'chat-gpt',
            'openai',
            'gpt'
                => self::ENGINE_CHATGPT,

            /*
             * Gemini.
             */
            'gemini',
            'google',
            'google-gemini'
                => self::ENGINE_GEMINI,

            /*
             * Comparativa.
             */
            'comparative',
            'comparativa',
            'comparativo',
            'comparison'
                => self::ENGINE_COMPARATIVE,

            default =>
                throw new InvalidArgumentException(
                    "Motor de IA no soportado: {$engine}"
                ),
        };
    }
}