<?php

namespace App\Services;

use App\Models\Question;
use App\Models\User;
use App\Notifications\AiValidationCompleted;
use App\Notifications\AiValidationFailed;
use App\Notifications\ReviewRequestForValidators;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Throwable;

class ValidationProcessorService
{
    private const STATUS_DRAFT = 'borrador';

    private const STATUS_AI_REVIEWED = 'revisado_por_ai';

    private const STATUS_COMPARATIVE_REVIEWED = 'revisado_comparativo';

    private const VALIDATOR_ROLE = 'validador';

    public function __construct(
        private readonly ValidationParserService $parser,
        private readonly ParameterService $parameters
    ) {
    }

    /**
     * Guarda el resultado producido por un proveedor de IA.
     *
     * Cuando $finalizeImmediately es TRUE:
     * - guarda
     * - cambia estado
     * - notifica
     *
     * Cuando es FALSE:
     * - solamente guarda
     * - el Batch será responsable de finalizar posteriormente
     */
    public function process(
        Question $question,
        string $jsonResponse,
        string $engineName,
        ?int $promptId = null,
        bool $finalizeImmediately = true,
        ?string $finalStatus = null
    ): void {
        $engineName = $this->normalizeEngineName(
            $engineName
        );

        Log::info(
            'ValidationProcessorService procesando respuesta.',
            [
                'question_id' => $question->id,
                'engine' => $engineName,
                'prompt_id' => $promptId,
                'finalize_immediately' => $finalizeImmediately,
                'final_status' => $finalStatus,
            ]
        );

        $saved = $this->parser->saveAiValidation(
            question: $question,
            jsonResponse: $jsonResponse,
            engineName: $engineName,
            promptId: $promptId
        );

        if (! $saved) {
            throw new RuntimeException(
                "No se pudo almacenar la validación de {$engineName} "
                . "para la pregunta #{$question->id}."
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Procesamiento agrupado
        |--------------------------------------------------------------------------
        |
        | Comparativa o múltiples prompts:
        |
        | solamente persistimos aquí.
        |
        | El callback then() del Batch ejecutará:
        |
        | FinalizeQuestionValidationJob
        |
        */

        if (! $finalizeImmediately) {
            Log::info(
                'Validación almacenada; finalización delegada al Batch.',
                [
                    'question_id' => $question->id,
                    'engine' => $engineName,
                    'prompt_id' => $promptId,
                ]
            );

            return;
        }

        /*
        |--------------------------------------------------------------------------
        | Procesamiento individual
        |--------------------------------------------------------------------------
        */

        $this->finalizeSuccessfulProcessing(
            question: $question,
            engineName: $engineName,
            finalStatus: $finalStatus
        );
    }

    /**
     * Finaliza una validación satisfactoria.
     *
     * El método es público para permitir que
     * FinalizeQuestionValidationJob lo invoque.
     */
    public function finalizeSuccessfulProcessing(
        Question $question,
        string $engineName,
        ?string $finalStatus = null
    ): void {
        $engineName = $this->normalizeEngineName(
            $engineName
        );

        $question->refresh();

        $targetStatus = $finalStatus
            ?? $this->resolveSuccessStatus(
                $question
            );

        /*
        |--------------------------------------------------------------------------
        | Idempotencia
        |--------------------------------------------------------------------------
        |
        | Si el Job finalizador se reintenta y la pregunta ya alcanzó el
        | estado final, no volvemos a enviar notificaciones.
        */

        if ($question->status === $targetStatus) {
            Log::info(
                'Finalización ignorada porque la pregunta ya está finalizada.',
                [
                    'question_id' => $question->id,
                    'status' => $question->status,
                    'engine' => $engineName,
                ]
            );

            return;
        }

        $previousStatus = $question->status;

        $question->update([
            'status' => $targetStatus,
        ]);

        Log::info(
            'Pregunta finalizada correctamente.',
            [
                'question_id' => $question->id,
                'previous_status' => $previousStatus,
                'new_status' => $targetStatus,
                'engine' => $engineName,
            ]
        );

        if (
            ! $this->parameters->boolean(
                'validation.notifications.enabled',
                true
            )
        ) {
            return;
        }

        $this->notifyAuthorOfSuccess(
            question: $question,
            engineName: $engineName
        );

        $this->notifyHumanValidators(
            question: $question,
            engineName: $engineName
        );
    }

    /**
     * Procesa un fallo de una validación individual.
     *
     * Se conserva este método para los Jobs que NO forman parte de una
     * operación agrupada.
     */
    public function processFailure(
        Question $question,
        string $engineName,
        Throwable $exception
    ): void {
        $this->finalizeFailedProcessing(
            question: $question,
            engineName: $engineName,
            exception: $exception
        );
    }

    /**
     * Finaliza una validación con error.
     */
    public function finalizeFailedProcessing(
        Question $question,
        string $engineName,
        Throwable $exception
    ): void {
        $engineName = $this->normalizeEngineName(
            $engineName
        );

        $question->refresh();

        Log::critical(
            'Finalizando validación IA con error.',
            [
                'question_id' => $question->id,
                'engine' => $engineName,
                'status' => $question->status,
                'exception_class' => $exception::class,
                'exception_message' => $exception->getMessage(),
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | Idempotencia
        |--------------------------------------------------------------------------
        */

        $alreadyDraft = (
            $question->status ===
            self::STATUS_DRAFT
        );

        if (! $alreadyDraft) {
            $previousStatus = $question->status;

            $question->update([
                'status' => self::STATUS_DRAFT,
            ]);

            Log::warning(
                'Pregunta devuelta a borrador por fallo de IA.',
                [
                    'question_id' => $question->id,
                    'previous_status' => $previousStatus,
                ]
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Si ya estaba en borrador probablemente estamos ante un reintento
        | del Job finalizador. No duplicamos la notificación.
        |--------------------------------------------------------------------------
        */

        if ($alreadyDraft) {
            return;
        }

        if (
            ! $this->parameters->boolean(
                'validation.notifications.enabled',
                true
            )
        ) {
            return;
        }

        $this->notifyAuthorOfFailure(
            question: $question,
            engineName: $engineName,
            exception: $exception
        );
    }

    private function resolveSuccessStatus(
        Question $question
    ): string {
        if (
            $question->status ===
            'en_validacion_comparativa'
        ) {
            return self::STATUS_COMPARATIVE_REVIEWED;
        }

        return self::STATUS_AI_REVIEWED;
    }

    private function notifyAuthorOfSuccess(
        Question $question,
        string $engineName
    ): void {
        try {
            $author = $question
                ->author()
                ->first();

            if ($author === null) {
                Log::warning(
                    'No se encontró autor para notificación de validación.',
                    [
                        'question_id' => $question->id,
                    ]
                );

                return;
            }

            /*
            |--------------------------------------------------------------------------
            | Posicional
            |--------------------------------------------------------------------------
            |
            | Evitamos depender del nombre exacto de los parámetros del
            | constructor de la Notification.
            */

            $author->notify(
                new AiValidationCompleted(
                    $question,
                    $engineName
                )
            );
        } catch (Throwable $exception) {
            Log::error(
                'No se pudo notificar al autor sobre validación completada.',
                [
                    'question_id' => $question->id,
                    'engine' => $engineName,
                    'exception_class' => $exception::class,
                    'exception_message' => $exception->getMessage(),
                ]
            );
        }
    }

    private function notifyAuthorOfFailure(
        Question $question,
        string $engineName,
        Throwable $exception
    ): void {
        try {
            $author = $question
                ->author()
                ->first();

            if ($author === null) {
                Log::warning(
                    'No se encontró autor para notificación de fallo.',
                    [
                        'question_id' => $question->id,
                    ]
                );

                return;
            }

            $author->notify(
                new AiValidationFailed(
                    $question,
                    $engineName,
                    $exception->getMessage()
                )
            );
        } catch (Throwable $notificationException) {
            Log::error(
                'No se pudo notificar el fallo de IA al autor.',
                [
                    'question_id' => $question->id,
                    'engine' => $engineName,
                    'original_error' => $exception->getMessage(),
                    'notification_error' =>
                        $notificationException->getMessage(),
                ]
            );
        }
    }

    private function notifyHumanValidators(
        Question $question,
        string $engineName
    ): void {
        try {
            $validators =
                $this->getHumanValidators();

            if ($validators->isEmpty()) {
                Log::info(
                    'No existen validadores humanos para notificar.',
                    [
                        'question_id' => $question->id,
                    ]
                );

                return;
            }

            Notification::send(
                $validators,
                new ReviewRequestForValidators(
                    $question,
                    $engineName
                )
            );

            Log::info(
                'Validadores humanos notificados.',
                [
                    'question_id' => $question->id,
                    'engine' => $engineName,
                    'validator_count' => $validators->count(),
                ]
            );
        } catch (Throwable $exception) {
            Log::error(
                'No se pudo notificar a validadores humanos.',
                [
                    'question_id' => $question->id,
                    'engine' => $engineName,
                    'exception_class' => $exception::class,
                    'exception_message' => $exception->getMessage(),
                ]
            );
        }
    }

    private function getHumanValidators(): EloquentCollection
    {
        $aiValidatorEmail =
            $this->parameters->string(
                'ai.validator.email',
                'ai@svr.com'
            );

        return User::query()
            ->where(
                'role',
                self::VALIDATOR_ROLE
            )
            ->when(
                $aiValidatorEmail !== null
                && trim($aiValidatorEmail) !== '',
                function ($query) use (
                    $aiValidatorEmail
                ) {
                    $query->where(
                        'email',
                        '!=',
                        trim($aiValidatorEmail)
                    );
                }
            )
            ->get();
    }

    private function normalizeEngineName(
        string $engineName
    ): string {
        $normalized = mb_strtolower(
            trim($engineName)
        );

        return match ($normalized) {
            'chatgpt',
            'openai',
            'gpt',
            'gpt-4o',
            'gpt4o' =>
                'ChatGPT',

            'gemini',
            'google gemini',
            'gemini-pro',
            'gemini-2.5-pro',
            'gemini-2.5-flash' =>
                'Gemini',

            'comparative',
            'comparativo',
            'chatgpt + gemini' =>
                'ChatGPT + Gemini',

            default =>
                trim($engineName),
        };
    }
}