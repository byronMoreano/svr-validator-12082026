<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Models\User;
use App\Services\ParameterService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class QuestionAssignmentController extends Controller
{
    use AuthorizesRequests;

    /*
    |--------------------------------------------------------------------------
    | Validador global
    |--------------------------------------------------------------------------
    */

    private const GLOBAL_VALIDATOR_CAREER_ID = 999999;

    /*
    |--------------------------------------------------------------------------
    | Estados
    |--------------------------------------------------------------------------
    */

    private const ASSIGNABLE_STATUSES = [
        'revisado_por_ai',
        'revisado_comparativo',
        'en_revision_humana',
    ];

    private const VALIDATOR_ROLE = 'validador';

    /**
     * Asignar/reasignar aleatoriamente
     * un validador humano de la carrera.
     */
    public function assign(
        Question $question,
        ParameterService $parameters
    ): RedirectResponse {
        $this->authorize(
            'assignValidator',
            $question
        );

        try {
            $assignedValidator = DB::transaction(
                function () use (
                    $question,
                    $parameters
                ): User {

                    /*
                    |--------------------------------------------------------------------------
                    | Bloquear pregunta
                    |--------------------------------------------------------------------------
                    */

                    $lockedQuestion =
                        Question::query()
                            ->lockForUpdate()
                            ->findOrFail(
                                $question->id
                            );

                    /*
                    |--------------------------------------------------------------------------
                    | Estado
                    |--------------------------------------------------------------------------
                    */

                    if (
                        !in_array(
                            $lockedQuestion->status,
                            self::ASSIGNABLE_STATUSES,
                            true
                        )
                    ) {
                        throw new RuntimeException(
                            'La pregunta todavía no está disponible para asignación humana.'
                        );
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Carrera
                    |--------------------------------------------------------------------------
                    */

                    if (
                        $lockedQuestion->career_id === null
                    ) {
                        throw new RuntimeException(
                            'La pregunta no tiene una carrera asociada.'
                        );
                    }

                    /*
                     * La carrera debe estar activa.
                     */
                    $careerIsActive =
                        $lockedQuestion
                            ->career()
                            ->where(
                                'is_active',
                                true
                            )
                            ->exists();

                    if (!$careerIsActive) {
                        throw new RuntimeException(
                            'La carrera de la pregunta no está activa.'
                        );
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Cuentas IA
                    |--------------------------------------------------------------------------
                    */

                    $aiEmails = collect([
                        $parameters->string(
                            'ai.chatgpt.validator_email',
                            'ai_chatgpt@example.com'
                        ),

                        $parameters->string(
                            'ai.gemini.validator_email',
                            'ai_gemini@example.com'
                        ),

                        $parameters->string(
                            'ai.validator.email',
                            'ai@svr.com'
                        ),
                    ])
                        ->map(
                            static fn ($email) =>
                                mb_strtolower(
                                    trim(
                                        (string) $email
                                    )
                                )
                        )
                        ->filter()
                        ->unique()
                        ->values()
                        ->all();

                    /*
                    |--------------------------------------------------------------------------
                    | Candidatos
                    |--------------------------------------------------------------------------
                    */

                    $validatorQuery =
                        User::query()
                            ->where(
                                'role',
                                self::VALIDATOR_ROLE
                            )
                            ->where(
                                'activo',
                                true
                            )
                            ->where(
                                'career_id',
                                $lockedQuestion
                                    ->career_id
                            )

                            /*
                             * Seguridad adicional:
                             * nunca sortear global.
                             */
                            ->where(
                                'career_id',
                                '<>',
                                self::GLOBAL_VALIDATOR_CAREER_ID
                            );

                    /*
                     * Excluir usuarios IA.
                     */
                    if ($aiEmails !== []) {
                        $validatorQuery
                            ->whereNotIn(
                                DB::raw(
                                    'LOWER(email)'
                                ),
                                $aiEmails
                            );
                    }

                    $candidateIds =
                        $validatorQuery
                            ->pluck('id');

                    if (
                        $candidateIds->isEmpty()
                    ) {
                        throw new RuntimeException(
                            'No existen validadores humanos activos para la carrera de esta pregunta.'
                        );
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Reasignación
                    |--------------------------------------------------------------------------
                    */

                    if (
                        $lockedQuestion
                            ->assigned_validator_id
                        !== null
                        &&
                        $candidateIds->count() > 1
                    ) {
                        $candidateIds =
                            $candidateIds
                                ->reject(
                                    fn ($validatorId) =>
                                        (int)
                                        $validatorId
                                        ===
                                        (int)
                                        $lockedQuestion
                                            ->assigned_validator_id
                                )
                                ->values();
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Sorteo
                    |--------------------------------------------------------------------------
                    */

                    $selectedValidatorId =
                        $candidateIds->random();

                    $validator =
                        User::query()
                            ->findOrFail(
                                $selectedValidatorId
                            );

                    $previousValidatorId =
                        $lockedQuestion
                            ->assigned_validator_id;

                    /*
                    |--------------------------------------------------------------------------
                    | Asignación
                    |--------------------------------------------------------------------------
                    */

                    $lockedQuestion->update([
                        'assigned_validator_id' =>
                            $validator->id,
                    ]);

                    /*
                    |--------------------------------------------------------------------------
                    | Auditoría
                    |--------------------------------------------------------------------------
                    */

                    Log::info(
                        'Validador asignado aleatoriamente.',
                        [
                            'question_id' =>
                                $lockedQuestion->id,

                            'career_id' =>
                                $lockedQuestion
                                    ->career_id,

                            'previous_validator_id' =>
                                $previousValidatorId,

                            'new_validator_id' =>
                                $validator->id,

                            'candidate_count' =>
                                $candidateIds
                                    ->count(),

                            'assigned_by_admin_id' =>
                                auth()->id(),

                            'assignment_method' =>
                                'random-career',
                        ]
                    );

                    return $validator;
                }
            );

            return back()->with(
                'status',
                'Validador asignado aleatoriamente: '
                . $assignedValidator->name
                . '.'
            );
        } catch (Throwable $e) {

            report($e);

            Log::error(
                'Error en asignación aleatoria de validador.',
                [
                    'question_id' =>
                        $question->id,

                    'career_id' =>
                        $question->career_id,

                    'admin_id' =>
                        auth()->id(),

                    'exception' =>
                        get_class($e),

                    'message' =>
                        $e->getMessage(),
                ]
            );

            return back()->with(
                'error',
                'No fue posible asignar el validador: '
                . $e->getMessage()
            );
        }
    }
}