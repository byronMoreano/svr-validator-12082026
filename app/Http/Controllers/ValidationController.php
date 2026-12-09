<?php

namespace App\Http\Controllers;

use App\Models\Criterion;
use App\Models\Question;
use App\Models\ValidationDisagreement;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class ValidationController extends Controller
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
    | Estados revisables
    |--------------------------------------------------------------------------
    */

    private const REVIEWABLE_STATUSES = [
        'revisado_por_ai',
        'revisado_comparativo',
        'en_revision_humana',
    ];

    /**
     * Listado de preguntas disponibles
     * para revisión humana.
     */
    public function index(): View
    {
        $user = Auth::user();

        abort_unless(
            in_array(
                $user->role,
                [
                    'validador',
                    'administrador',
                ],
                true
            ),
            403
        );

        /*
        |--------------------------------------------------------------------------
        | Consulta base
        |--------------------------------------------------------------------------
        */

        $query = Question::query()
            ->with([
                'author',
                'career',
                'assignedValidator',
            ])
            ->whereIn(
                'status',
                self::REVIEWABLE_STATUSES
            )

            /*
             * Solamente carreras activas.
             */
            ->whereHas(
                'career',
                function ($careerQuery): void {
                    $careerQuery->where(
                        'is_active',
                        true
                    );
                }
            );

        /*
        |--------------------------------------------------------------------------
        | Validador normal
        |--------------------------------------------------------------------------
        |
        | Solo ve:
        |
        | - preguntas de su carrera;
        | - que estén asignadas a él.
        |
        */

        if (
            $user->role === 'validador'
            &&
            (int) $user->career_id !==
                self::GLOBAL_VALIDATOR_CAREER_ID
        ) {
            $query
                ->where(
                    'career_id',
                    $user->career_id
                )
                ->where(
                    'assigned_validator_id',
                    $user->id
                );
        }

        /*
        |--------------------------------------------------------------------------
        | Validador global
        |--------------------------------------------------------------------------
        |
        | career_id = 999999
        |
        | NO aplicamos:
        |
        | ->where('career_id', ...)
        | ->where('assigned_validator_id', ...)
        |
        | Por eso ve todas las preguntas revisables
        | de todas las carreras activas.
        |
        */

        $pendingQuestions = $query
            ->orderBy(
                'career_id'
            )
            ->orderBy(
                'updated_at'
            )
            ->orderBy(
                'id'
            )
            ->get();

        Log::info(
            'ValidationController@index cargó preguntas pendientes.',
            [
                'user_id' =>
                    $user->id,

                'role' =>
                    $user->role,

                'career_id' =>
                    $user->career_id,

                'global_validator' =>
                    $user->role === 'validador'
                    &&
                    (int) $user->career_id ===
                        self::GLOBAL_VALIDATOR_CAREER_ID,

                'count' =>
                    $pendingQuestions->count(),
            ]
        );

        return view(
            'validations.index',
            compact(
                'pendingQuestions'
            )
        );
    }

    /**
     * Mostrar revisión humana.
     */
    public function review(
        Question $question
    ): View {
        /*
         * QuestionPolicy contiene también
         * la regla del validador global.
         */
        $this->authorize(
            'review',
            $question
        );

        if (
            !in_array(
                $question->status,
                self::REVIEWABLE_STATUSES,
                true
            )
        ) {
            abort(
                409,
                'La pregunta no está disponible para revisión humana.'
            );
        }

        /*
         * La carrera debe continuar activa.
         */
        $careerActive = $question
            ->career()
            ->where(
                'is_active',
                true
            )
            ->exists();

        if (!$careerActive) {
            abort(
                403,
                'La carrera de esta pregunta no está activa.'
            );
        }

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
            ->orderBy(
                'category'
            )
            ->orderBy(
                'sort_order'
            )
            ->orderBy(
                'id'
            )
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Última validación IA
        |--------------------------------------------------------------------------
        */

        $aiValidation = $question
            ->validations()
            ->whereNotNull(
                'ai_engine'
            )
            ->with(
                'responses'
            )
            ->latest('id')
            ->first();

        /*
        |--------------------------------------------------------------------------
        | Cambio de estado
        |--------------------------------------------------------------------------
        */

        if (
            in_array(
                $question->status,
                [
                    'revisado_por_ai',
                    'revisado_comparativo',
                ],
                true
            )
        ) {
            $question->update([
                'status' =>
                    'en_revision_humana',
            ]);
        }

        return view(
            'validations.review',
            [
                'question' =>
                    $question->fresh([
                        'author',
                        'career',
                        'assignedValidator',
                        'options',
                    ]),

                'criteria' =>
                    $criteria,

                'aiValidation' =>
                    $aiValidation,
            ]
        );
    }

    /**
     * Procesar revisión humana.
     */
    public function processReview(
        Request $request,
        Question $question
    ): RedirectResponse {
        $this->authorize(
            'review',
            $question
        );

        $validated = $request->validate([
            'decision' => [
                'required',
                Rule::in([
                    'aprobar',
                    'corregir',
                    'rechazar',
                ]),
            ],

            'revision_feedback' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'criteria' => [
                'nullable',
                'array',
            ],

            'criteria.*' => [
                'nullable',
                Rule::in([
                    'si',
                    'no',
                    'adecuar',
                ]),
            ],
        ]);

        try {
            DB::transaction(
                function () use (
                    $question,
                    $validated
                ): void {
                    /*
                    |--------------------------------------------------------------------------
                    | Lock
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
                            self::REVIEWABLE_STATUSES,
                            true
                        )
                    ) {
                        throw new RuntimeException(
                            'La pregunta ya no está disponible para revisión.'
                        );
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Carrera activa
                    |--------------------------------------------------------------------------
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
                            'La carrera de esta pregunta ya no está activa.'
                        );
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Revalidar permisos dentro de transacción
                    |--------------------------------------------------------------------------
                    */

                    $user = Auth::user();

                    if ($user->role === 'validador') {

                        $isGlobalValidator =
                            (int) $user->career_id ===
                            self::GLOBAL_VALIDATOR_CAREER_ID;

                        /*
                         * Validador normal.
                         */
                        if (!$isGlobalValidator) {

                            if (
                                (int)
                                $lockedQuestion
                                    ->assigned_validator_id
                                !==
                                (int) $user->id
                            ) {
                                abort(
                                    403,
                                    'Esta pregunta no está asignada al validador autenticado.'
                                );
                            }

                            if (
                                (int)
                                $lockedQuestion->career_id
                                !==
                                (int) $user->career_id
                            ) {
                                abort(
                                    403,
                                    'La pregunta pertenece a otra carrera.'
                                );
                            }
                        }

                        /*
                         * Global:
                         *
                         * no requiere assigned_validator_id
                         * ni coincidencia de career_id.
                         */
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Desacuerdos IA / humano
                    |--------------------------------------------------------------------------
                    */

                    $this->logDisagreements(
                        $lockedQuestion,
                        $validated['criteria']
                            ?? []
                    );

                    /*
                    |--------------------------------------------------------------------------
                    | Estado final
                    |--------------------------------------------------------------------------
                    */

                    $status =
                        match (
                            $validated[
                                'decision'
                            ]
                        ) {
                            'aprobar' =>
                                'aprobado',

                            'corregir' =>
                                'necesita_correccion',

                            'rechazar' =>
                                'rechazado',

                            default =>
                                throw new RuntimeException(
                                    'Decisión no válida.'
                                ),
                        };

                    /*
                     * El validador no modifica
                     * el contenido de la pregunta.
                     */
                    $lockedQuestion->update([
                        'status' =>
                            $status,

                        'revision_feedback' =>
                            $validated[
                                'revision_feedback'
                            ]
                            ?? null,
                    ]);

                    Log::info(
                        'Revisión humana finalizada.',
                        [
                            'question_id' =>
                                $lockedQuestion->id,

                            'validator_id' =>
                                $user->id,

                            'validator_career_id' =>
                                $user->career_id,

                            'global_validator' =>
                                (int) $user->career_id ===
                                self::GLOBAL_VALIDATOR_CAREER_ID,

                            'question_career_id' =>
                                $lockedQuestion
                                    ->career_id,

                            'decision' =>
                                $validated[
                                    'decision'
                                ],

                            'final_status' =>
                                $status,
                        ]
                    );
                }
            );

            return redirect()
                ->route(
                    'validations.index'
                )
                ->with(
                    'status',
                    'La revisión humana fue registrada correctamente.'
                );
        } catch (Throwable $e) {

            report($e);

            return back()
                ->withInput()
                ->with(
                    'error',
                    'No fue posible registrar la revisión: '
                    . $e->getMessage()
                );
        }
    }

    /**
     * Registrar desacuerdos entre
     * evaluación IA y humana.
     */
    private function logDisagreements(
        Question $question,
        array $humanResponses
    ): void {
        if ($humanResponses === []) {
            return;
        }

        $aiValidation = $question
            ->validations()
            ->whereNotNull(
                'ai_engine'
            )
            ->with(
                'responses'
            )
            ->latest('id')
            ->first();

        if ($aiValidation === null) {
            return;
        }

        foreach (
            $humanResponses
            as $criterionId =>
                $humanResponse
        ) {
            $aiResponse =
                $aiValidation
                    ->responses
                    ->firstWhere(
                        'criterion_id',
                        (int) $criterionId
                    );

            if ($aiResponse === null) {
                continue;
            }

            $aiValue =
                mb_strtolower(
                    trim(
                        (string)
                        $aiResponse->response
                    )
                );

            $humanValue =
                mb_strtolower(
                    trim(
                        (string)
                        $humanResponse
                    )
                );

            if (
                $aiValue ===
                $humanValue
            ) {
                continue;
            }

            ValidationDisagreement::query()
                ->updateOrCreate(
                    [
                        'question_id' =>
                            $question->id,

                        'criterion_id' =>
                            (int)
                            $criterionId,

                        'validator_id' =>
                            Auth::id(),
                    ],
                    [
                        'ai_response' =>
                            $aiValue,

                        'human_response' =>
                            $humanValue,
                    ]
                );
        }
    }
}