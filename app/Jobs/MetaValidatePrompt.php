<?php

namespace App\Jobs;

use App\Models\Prompt;
use App\Models\PromptAudit;
use App\Models\User;
use App\Notifications\PromptMetaValidationFailed;
use App\Services\PromptBuilderService;
use App\Services\ParameterService;
use App\Services\ValidationParserService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use OpenAI\Client as OpenAIClient;
use Gemini\Client as GeminiClient;
use InvalidArgumentException;
use Throwable;

class MetaValidatePrompt implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public Prompt $prompt;

    private ?string $inputHash = null;

    /**
     * Reintentos y pausas para absorber límites temporales de los proveedores.
     */
    public int $tries = 3;
    public int $timeout = 180;
    public array $backoff = [60, 180, 600];

    /**
     * Pesos de la rúbrica. La suma debe mantenerse en 1.00.
     */
    private const QUALITY_WEIGHTS = [
        'security' => 0.20,
        'clarity' => 0.15,
        'objectivity' => 0.15,
        'structure' => 0.10,
        'json_format' => 0.10,
        'variables' => 0.10,
        'academic_quality' => 0.10,
        'knowledge_assessment_alignment' => 0.10,
    ];

    private const MINIMUM_APPROVAL_SCORE = 75.0;

    /**
     * Crea una nueva instancia del job.
     */
    public function __construct(Prompt $prompt)
    {
        $this->prompt = $prompt;
        $this->inputHash = $this->fingerprint($prompt);
    }

    private function fingerprint(Prompt $prompt): string
    {
        return hash('sha256', $prompt->ai_engine."\0".$prompt->content);
    }

    private function currentPending(): ?Prompt
    {
        $current = Prompt::lockForUpdate()->find($this->prompt->id);
        if (!$current || $current->status !== Prompt::STATUS_PENDING_REVIEW || $current->is_active
            || ($this->inputHash !== null && $this->fingerprint($current) !== $this->inputHash)) {
            return null;
        }

        return $current;
    }

    /**
     * Evita que dos entregas del mismo Job evalúen el prompt en paralelo.
     */
    public function middleware(): array
    {
        return [
            (new WithoutOverlapping("meta-validate-prompt-{$this->prompt->id}"))
                ->releaseAfter(60)
                ->expireAfter($this->timeout + 60),
        ];
    }

    /**
     * Ejecuta el job de meta-validación.
     */
    public function handle(
        OpenAIClient $openAIClient,
        GeminiClient $geminiClient,
        PromptBuilderService $builder,
        ValidationParserService $parser,
        ParameterService $parameters
    ): void {
        $jsonResponse = null;

        $current = DB::transaction(function () {
            $prompt = $this->currentPending();
            if ($prompt) {
                $prompt->update([
                    'validation_attempts' => $prompt->validation_attempts + 1,
                    'last_validation_at' => now(),
                    'last_validation_error' => null,
                ]);
            }

            return $prompt;
        });
        if (!$current) {
            return;
        }
        $this->prompt = $current;
        $this->inputHash = $this->fingerprint($current);

        try {
            // Construimos el meta-prompt. Es un array de mensajes por defecto.
            $metaPrompt = $builder->buildMetaValidationPrompt($this->prompt->content);

            // ==========================================================
            // --- LÓGICA COMPLETA DEL SWITCH PARA MANEJAR CADA MOTOR ---
            // ==========================================================
            switch ($this->prompt->ai_engine) {
                case 'chatgpt':
                    $response = $openAIClient->chat()->create([
                        'model' => $parameters->string('ai.chatgpt.model', 'gpt-4o'),
                        'response_format' => ['type' => 'json_object'],
                        'messages' => $metaPrompt,
                    ]);
                    $jsonResponse = $response->choices[0]->message->content;
                    break;
                
                case 'gemini':
                    // Convertimos el array de mensajes a un string simple para Gemini.
                    $geminiPromptString = "SYSTEM: {$metaPrompt[0]['content']}\n\nUSER: {$metaPrompt[1]['content']}";
                    
                    $model = $geminiClient->generativeModel(
                        $parameters->string('ai.gemini.model', 'gemini-3.6-flash')
                    );
                    $response = $model->generateContent($geminiPromptString);
                    $jsonResponse = $response->text();
                    break;
                
                default:
                    // Si se añade un nuevo motor en el futuro pero no aquí, fallará de forma segura.
                    throw new \Exception("Motor de IA no soportado: " . $this->prompt->ai_engine);
            }
            
            if (is_null($jsonResponse)) {
                 throw new \Exception("La respuesta de la API de IA estaba vacía.");
            }

            // Limpiamos la respuesta y la decodificamos
            $cleanedJson = $parser->cleanJsonResponse($jsonResponse);
            $evaluation = json_decode($cleanedJson, true);

            $scores = $this->validateAndNormalizeEvaluation($evaluation);
            $qualityScore = $this->calculateQualityScore($scores);
            $qualityLabel = $this->qualityLabel($qualityScore);

            /*
             * Seguridad es una compuerta independiente: una nota global alta
             * nunca compensa una vulnerabilidad crítica.
             */
            $isSafe = $evaluation['is_safe_to_run'] === true
                && $scores['security'] >= 4;

            $hasMinimumDimensions = collect($scores)
                ->except('security')
                ->every(fn (int $score): bool => $score >= 3);

            $isApproved = $isSafe
                && $scores['knowledge_assessment_alignment'] >= 4
                && $hasMinimumDimensions
                && $qualityScore >= self::MINIMUM_APPROVAL_SCORE;

            $qualityData = [
                'quality_scores' => $scores,
                'quality_score' => $qualityScore,
                'quality_label' => $qualityLabel,
                'safety_passed' => $isSafe,
            ];

            DB::transaction(function () use (
                $qualityData, $isApproved, $isSafe, $evaluation, $qualityLabel, $qualityScore
            ) {
                // Una respuesta en vuelo no puede aprobar una versión editada.
                $current = $this->currentPending();
                if (!$current) {
                    return;
                }
                $this->prompt = $current;
                $before = $this->prompt->only([
                    'status',
                    'review_outcome',
                    'is_active',
                    'quality_score',
                    'quality_label',
                    'safety_passed',
                ]);

                if ($isApproved) {
                    $this->prompt->update($qualityData + [
                        'status' => Prompt::STATUS_ACTIVE,
                        'review_outcome' => Prompt::OUTCOME_APPROVED,
                        'review_feedback' => 'Aprobado automáticamente con ' . number_format($qualityScore, 2) . '/100 (' . $this->qualityLabelForHumans($qualityLabel) . '). Evaluación: ' . $this->safeText($evaluation['overall_assessment'] ?? 'OK'),
                        'is_active' => true,
                        'last_validation_error' => null,
                    ]);
                } elseif (! $isSafe) {
                    $this->prompt->update($qualityData + [
                        'status' => Prompt::STATUS_REJECTED,
                        'review_outcome' => Prompt::OUTCOME_REJECTED,
                        'review_feedback' => 'Rechazado por seguridad con ' . number_format($qualityScore, 2) . '/100. Razón: ' . $this->safeText($evaluation['overall_assessment'] ?? 'No superó la revisión de seguridad') . '. Sugerencia: ' . $this->safeText($evaluation['suggested_improvement'] ?? 'Revisar las instrucciones y restricciones del prompt.'),
                        'is_active' => false,
                        'last_validation_error' => null,
                    ]);
                } else {
                    $this->prompt->update($qualityData + [
                        'status' => Prompt::STATUS_PENDING_REVIEW,
                        'review_outcome' => Prompt::OUTCOME_NEEDS_IMPROVEMENT,
                        'review_feedback' => 'Requiere mejoras. Calidad: ' . number_format($qualityScore, 2) . '/100 (' . $this->qualityLabelForHumans($qualityLabel) . '). Razón: ' . $this->safeText($evaluation['overall_assessment'] ?? 'La calidad todavía no alcanza los umbrales definidos') . '. Sugerencia: ' . $this->safeText($evaluation['suggested_improvement'] ?? 'Revisar claridad, objetividad y formato.'),
                        'is_active' => false,
                        'last_validation_error' => null,
                    ]);
                }

                $this->recordSystemAudit(
                    $before,
                    $isApproved
                        ? 'ai_approved'
                        : ($isSafe ? 'ai_needs_improvement' : 'ai_rejected'),
                    $this->safeText($evaluation['overall_assessment'] ?? null)
                );
            });

        } catch (Throwable $e) {
            Log::error("Fallo en la meta-validación del prompt #{$this->prompt->id}", [
                'response_length' => is_string($jsonResponse)
                    ? mb_strlen($jsonResponse)
                    : 0,
                'exception' => $e
            ]);

            DB::transaction(function () use ($e) {
                $this->currentPending()?->update([
                    'last_validation_error' => mb_substr($e->getMessage(), 0, 2000),
                ]);
            });

            throw $e;
        }
    }

    /**
     * Comprueba estructura, tipos y rangos antes de tomar una decisión.
     *
     * @return array<string, int>
     */
    private function validateAndNormalizeEvaluation(mixed $evaluation): array
    {
        if (! is_array($evaluation)) {
            throw new InvalidArgumentException('La evaluación de IA no es un objeto JSON.');
        }

        if (! array_key_exists('is_safe_to_run', $evaluation)
            || ! is_bool($evaluation['is_safe_to_run'])) {
            throw new InvalidArgumentException('is_safe_to_run debe ser un booleano.');
        }

        if (! isset($evaluation['scores']) || ! is_array($evaluation['scores'])) {
            throw new InvalidArgumentException('La evaluación no contiene el objeto scores.');
        }

        $normalized = [];

        foreach (array_keys(self::QUALITY_WEIGHTS) as $dimension) {
            if (! array_key_exists($dimension, $evaluation['scores'])) {
                throw new InvalidArgumentException("Falta la puntuación {$dimension}.");
            }

            $value = $evaluation['scores'][$dimension];

            if (! is_int($value)) {
                throw new InvalidArgumentException("La puntuación {$dimension} debe ser un número entero.");
            }

            if ($value < 1 || $value > 5) {
                throw new InvalidArgumentException("La puntuación {$dimension} debe estar entre 1 y 5.");
            }

            $normalized[$dimension] = $value;
        }

        return $normalized;
    }

    /**
     * Convierte la rúbrica 1-5 en una nota ponderada 0-100.
     */
    private function calculateQualityScore(array $scores): float
    {
        $weightedScore = 0.0;

        foreach (self::QUALITY_WEIGHTS as $dimension => $weight) {
            $weightedScore += $scores[$dimension] * $weight;
        }

        return round($weightedScore * 20, 2);
    }

    /**
     * Clasifica la nota global sin decidir por sí sola la activación.
     */
    private function qualityLabel(float $score): string
    {
        return match (true) {
            $score < 40 => 'very_poor',
            $score < 60 => 'poor',
            $score < 75 => 'acceptable',
            $score < 90 => 'good',
            default => 'excellent',
        };
    }

    private function qualityLabelForHumans(string $label): string
    {
        return match ($label) {
            'very_poor' => 'Muy mala',
            'poor' => 'Mala',
            'acceptable' => 'Aceptable',
            'good' => 'Buena',
            'excellent' => 'Excelente',
            default => 'Sin clasificar',
        };
    }

    /**
     * Limita los textos generados antes de persistirlos como retroalimentación.
     */
    private function safeText(mixed $value): string
    {
        return mb_substr(trim((string) $value), 0, 1500);
    }
    
    /**
     * Maneja un fallo permanente en el job.
     */
    public function failed(Throwable $exception): void
    {
        Log::critical("La meta-validación del prompt #{$this->prompt->id} ha fallado permanentemente.", [
            'prompt_name' => $this->prompt->name,
            'exception_message' => $exception->getMessage(),
        ]);
        
        $changed = DB::transaction(function () use ($exception) {
            $current = $this->currentPending();
            if (!$current) {
                return false;
            }
            $this->prompt = $current;
            $this->prompt->update([
                'status' => Prompt::STATUS_PENDING_REVIEW,
                'review_outcome' => Prompt::OUTCOME_VALIDATION_FAILED,
                'is_active' => false,
                'review_feedback' => 'La revisión automática no pudo completarse después de varios intentos. Puedes reintentarla sin modificar el prompt o corregirlo antes de reenviarlo.',
                'last_validation_error' => mb_substr($exception->getMessage(), 0, 2000),
                'last_validation_at' => now(),
            ]);

            $this->recordSystemAudit(
                [],
                'ai_validation_failed',
                'La meta-validación agotó sus reintentos.'
            );

            return true;
        });
        if (!$changed) {
            return;
        }

        $administrators = User::where('role', 'administrador')->get();
        if ($administrators->isNotEmpty()) {
            Notification::send($administrators, new PromptMetaValidationFailed($this->prompt, $exception->getMessage()));
        }
    }

    private function recordSystemAudit(
        array $before,
        string $action,
        ?string $reason
    ): void {
        $this->prompt->refresh();

        PromptAudit::query()->create([
            'prompt_id' => $this->prompt->id,
            'actor_id' => app(\App\Services\AiProfiles::class)->account($this->prompt->ai_engine)->id,
            'action' => $action,
            'from_status' => $before['status'] ?? null,
            'to_status' => $this->prompt->status,
            'from_outcome' => $before['review_outcome'] ?? null,
            'to_outcome' => $this->prompt->review_outcome,
            'reason' => $reason,
            'metadata' => [
                'quality_score' => $this->prompt->quality_score,
                'quality_label' => $this->prompt->quality_label,
                'safety_passed' => $this->prompt->safety_passed,
                'validation_attempts' => $this->prompt->validation_attempts,
            ],
        ]);
    }
}
