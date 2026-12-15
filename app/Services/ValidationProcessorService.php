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
     * - guarda la validación;
     * - cambia el estado de la pregunta;
     * - notifica al autor y a los validadores humanos.
     *
     * Cuando $finalizeImmediately es FALSE:
     * - solamente guarda la validación;
     * - el Batch será responsable de finalizar posteriormente.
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

        /*
        |--------------------------------------------------------------------------
        | Persistir validación
        |--------------------------------------------------------------------------
        */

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
        | En validación comparativa o múltiples prompts solamente
        | persistimos aquí.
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
     * Este método es público porque también es utilizado por
     * FinalizeQuestionValidationJob.
     */
    public function finalizeSuccessfulProcessing(
        Question $question,
        string $engineName,
        ?string $finalStatus = null
    ): void {
        $engineName = $this->normalizeEngineName(
            $engineName
        );

        /*
        |--------------------------------------------------------------------------
        | Refrescar estado
        |--------------------------------------------------------------------------
        */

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
        | Si el finalizador se vuelve a ejecutar y la pregunta ya
        | alcanzó el estado esperado, no actualizamos ni volvemos
        | a enviar notificaciones.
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

        /*
        |--------------------------------------------------------------------------
        | Actualizar estado
        |--------------------------------------------------------------------------
        */

        $expected = $engineName === 'ChatGPT + Gemini' ? 'en_validacion_comparativa' : 'en_validacion_ai';
        if (!Question::whereKey($question->id)->where('status', $expected)->update(['status' => $targetStatus])) {
            return;
        }
        $question->refresh();

        Log::info(
            'Pregunta finalizada correctamente.',
            [
                'question_id' => $question->id,
                'previous_status' => $previousStatus,
                'new_status' => $targetStatus,
                'engine' => $engineName,
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | Notificaciones habilitadas
        |--------------------------------------------------------------------------
        */

        if (
            ! $this->parameters->boolean(
                'validation.notifications.enabled',
                true
            )
        ) {
            Log::info(
                'Notificaciones de validación deshabilitadas por parametrización.',
                [
                    'question_id' => $question->id,
                    'engine' => $engineName,
                ]
            );

            return;
        }

        /*
        |--------------------------------------------------------------------------
        | Notificar
        |--------------------------------------------------------------------------
        */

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
     * Se conserva como entrada para Jobs que NO forman
     * parte de una operación agrupada.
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

        $comparison = $engineName === 'ChatGPT + Gemini';
        $expected = $comparison ? 'en_validacion_comparativa' : 'en_validacion_ai';
        $target = $comparison ? 'fallo_comparativo' : self::STATUS_DRAFT;
        $changes = ['status' => $target];
        if ($comparison) {
            $changes['revision_feedback'] = self::comparisonReason($exception);
        }
        if (!Question::whereKey($question->id)->where('status', $expected)->update($changes)) {
            return;
        }
        $question->refresh();
        if ($comparison) {
            $exception = new RuntimeException($changes['revision_feedback']);
        }

        /*
        |--------------------------------------------------------------------------
        | Notificaciones
        |--------------------------------------------------------------------------
        */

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

    /**
     * Devuelve un motivo que se puede mostrar al autor.
     */
    private static function comparisonReason(Throwable $error): string
    {
        // No exponer claves, consultas ni respuestas completas de los proveedores.
        $detail = mb_strtolower($error->getMessage());
        return match (true) {
            preg_match('/429|quota|rate limit|resource_exhausted/', $detail) === 1 => 'Se agotó la cuota o el límite de solicitudes.',
            preg_match('/401|403|unauthorized|api key|invalid project/', $detail) === 1 => 'El proveedor rechazó las credenciales o el proyecto.',
            preg_match('/timeout|timed out|curl error 28/', $detail) === 1 => 'Se agotó el tiempo de espera de la comparación.',
            preg_match('/almacenar|json|criterion_id/', $detail) === 1 => 'No se pudo interpretar o guardar la evaluación.',
            default => 'No se completó la comparación. Consulte el registro técnico del reactivo.',
        };
    }

    private function resolveSuccessStatus(
        Question $question
    ): string {
        if (
            $question->status === 'en_validacion_comparativa'
        ) {
            return self::STATUS_COMPARATIVE_REVIEWED;
        }

        return self::STATUS_AI_REVIEWED;
    }

    /**
     * Notifica al autor que la validación IA terminó correctamente.
     */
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
            | Argumentos posicionales
            |--------------------------------------------------------------------------
            |
            | Evitamos depender del nombre exacto de los parámetros
            | del constructor de la Notification.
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

    /**
     * Notifica al autor sobre un fallo de validación IA.
     */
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

    /**
     * Notifica únicamente a validadores humanos activos.
     *
     * Excluye explícitamente las cuentas técnicas utilizadas
     * por ChatGPT y Gemini.
     */
    private function notifyHumanValidators(
        Question $question,
        string $engineName
    ): void {
        try {
            $validators = $this->getHumanValidators();

            if ($validators->isEmpty()) {
                Log::info(
                    'No existen validadores humanos activos para notificar.',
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

    /**
     * Obtiene únicamente los validadores humanos activos.
     *
     * Se excluyen:
     * - la cuenta técnica utilizada por ChatGPT;
     * - la cuenta técnica utilizada por Gemini;
     * - cuentas de usuario inactivas.
     */
    private function getHumanValidators(): EloquentCollection
    {
        /*
        |--------------------------------------------------------------------------
        | Cuentas técnicas IA
        |--------------------------------------------------------------------------
        |
        | Cada proveedor debe tener su propia cuenta técnica para
        | mantener correctamente la trazabilidad de validator_id.
        */

        $chatGptEmail = trim(
            (string) $this->parameters->string(
                'ai.chatgpt.validator_email',
                'ai_chatgpt@example.com'
            )
        );

        $geminiEmail = trim(
            (string) $this->parameters->string(
                'ai.gemini.validator_email',
                'ai_gemini@example.com'
            )
        );

        /*
        |--------------------------------------------------------------------------
        | Compatibilidad con parametrización anterior
        |--------------------------------------------------------------------------
        |
        | Durante la transición puede seguir existiendo:
        |
        | ai.validator.email
        |
        | También lo excluimos para impedir que una cuenta técnica
        | antigua reciba solicitudes de revisión humana.
        */

        $legacyAiEmail = trim(
            (string) $this->parameters->string(
                'ai.validator.email',
                'ai@svr.com'
            )
        );

        /*
        |--------------------------------------------------------------------------
        | Normalizar correos
        |--------------------------------------------------------------------------
        */

        $aiEmails = array_values(
            array_unique(
                array_filter(
                    [
                        $chatGptEmail,
                        $geminiEmail,
                        $legacyAiEmail,
                    ],
                    static fn (string $email): bool =>
                        $email !== ''
                )
            )
        );

        /*
        |--------------------------------------------------------------------------
        | Validadores humanos
        |--------------------------------------------------------------------------
        */

        return User::query()
            ->where(
                'role',
                self::VALIDATOR_ROLE
            )
            ->where(
                'activo',
                true
            )
            ->when(
                $aiEmails !== [],
                static function ($query) use ($aiEmails): void {
                    $query->whereNotIn(
                        'email',
                        $aiEmails
                    );
                }
            )
            ->get();
    }

    /**
     * Normaliza los distintos alias utilizados para identificar
     * los motores de IA.
     */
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
            'gemini-3.6-flash',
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