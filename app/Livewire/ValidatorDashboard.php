<?php

namespace App\Livewire;

use App\Models\Question;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class ValidatorDashboard extends Component
{
    /*
    |--------------------------------------------------------------------------
    | Estados válidos para revisión humana
    |--------------------------------------------------------------------------
    */

    private const REVIEWABLE_STATUSES = [
        'revisado_por_ai',
        'revisado_comparativo',
        'pendiente_de_revision',
        'en_revision_humana',
    ];

    /*
    |--------------------------------------------------------------------------
    | Dominios reservados para cuentas NO humanas
    |--------------------------------------------------------------------------
    |
    | En la base actual existen:
    |
    | ai_chatgpt@example.com
    | ai_gemini@example.com
    |
    | Conservamos también example.om por compatibilidad con configuraciones
    | anteriores.
    |
    */

    private const NON_HUMAN_DOMAINS = [
        'example.com',
        'example.om',
    ];

    /*
    |--------------------------------------------------------------------------
    | Propiedades Livewire
    |--------------------------------------------------------------------------
    */

    public bool $showReassignModal = false;

    public ?int $reassignQuestionId = null;

    /*
     * IMPORTANTE:
     *
     * No usamos ?int aquí.
     *
     * Los valores de un <select> nacen como strings en HTML.
     * La conversión a entero la hacemos mediante wire:model.number
     * y, adicionalmente, en el método PHP.
     */
    public $newValidatorId = null;

    public ?string $statusMessage = null;

    /*
    |--------------------------------------------------------------------------
    | Abrir modal de reasignación
    |--------------------------------------------------------------------------
    */

    public function openReassignValidatorModal(int $questionId): void
    {
        $this->authorizeAdministrator();

        $this->resetValidation();

        $this->statusMessage = null;

        $question = Question::query()
            ->select([
                'id',
                'assigned_validator_id',
                'status',
            ])
            ->whereIn(
                'status',
                self::REVIEWABLE_STATUSES
            )
            ->findOrFail($questionId);

        $this->reassignQuestionId = (int) $question->id;

        /*
         * El administrador debe seleccionar explícitamente
         * el nuevo validador.
         */
        $this->newValidatorId = null;

        $this->showReassignModal = true;

        logger()->debug(
            'Modal de reasignación abierto.',
            [
                'question_id' => $question->id,
                'current_validator_id' =>
                    $question->assigned_validator_id,
                'administrator_id' => Auth::id(),
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Cuando cambia el select
    |--------------------------------------------------------------------------
    |
    | Este método permite comprobar que Livewire recibió realmente el ID.
    |
    */

    public function updatedNewValidatorId($value): void
    {
        /*
         * Normalizamos el valor.
         */

        if (
            $value === null
            || $value === ''
        ) {
            $this->newValidatorId = null;
        } else {
            $this->newValidatorId = (int) $value;
        }

        /*
         * Eliminar error anterior en cuanto se selecciona
         * un nuevo validador.
         */

        $this->resetValidation(
            'newValidatorId'
        );

        logger()->debug(
            'Nuevo validador seleccionado.',
            [
                'question_id' =>
                    $this->reassignQuestionId,

                'new_validator_id' =>
                    $this->newValidatorId,

                'administrator_id' =>
                    Auth::id(),
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Cerrar modal
    |--------------------------------------------------------------------------
    */

    public function closeReassignValidatorModal(): void
    {
        $this->resetValidation();

        $this->showReassignModal = false;

        $this->reassignQuestionId = null;

        $this->newValidatorId = null;
    }

    /*
    |--------------------------------------------------------------------------
    | Reasignar
    |--------------------------------------------------------------------------
    */

    public function reassignValidator(): void
    {
        $this->authorizeAdministrator();

        /*
        |--------------------------------------------------------------------------
        | Normalización defensiva
        |--------------------------------------------------------------------------
        */

        if (
            $this->newValidatorId !== null
            && $this->newValidatorId !== ''
        ) {
            $this->newValidatorId =
                (int) $this->newValidatorId;
        }

        logger()->debug(
            'Inicio de reasignación.',
            [
                'question_id' =>
                    $this->reassignQuestionId,

                'new_validator_id' =>
                    $this->newValidatorId,

                'new_validator_type' =>
                    gettype(
                        $this->newValidatorId
                    ),

                'administrator_id' =>
                    Auth::id(),
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | Validación
        |--------------------------------------------------------------------------
        */

        $this->validate(
            [
                'reassignQuestionId' => [
                    'required',
                    'integer',
                    'exists:questions,id',
                ],

                'newValidatorId' => [
                    'required',
                    'integer',

                    Rule::exists(
                        'users',
                        'id'
                    )->where(
                        function ($query): void {

                            $query
                                ->where(
                                    'role',
                                    'validador'
                                )
                                ->whereNotNull(
                                    'email'
                                )
                                ->whereRaw(
                                    "TRIM(email) <> ''"
                                )
                                ->whereRaw(
                                    'LOWER(TRIM(email)) NOT LIKE ?',
                                    [
                                        '%@example.com',
                                    ]
                                )
                                ->whereRaw(
                                    'LOWER(TRIM(email)) NOT LIKE ?',
                                    [
                                        '%@example.om',
                                    ]
                                );
                        }
                    ),
                ],
            ],
            [
                'newValidatorId.required' =>
                    'Debe seleccionar un nuevo validador humano.',

                'newValidatorId.integer' =>
                    'El identificador del validador no es válido.',

                'newValidatorId.exists' =>
                    'El usuario seleccionado no corresponde a un validador humano válido.',

                'reassignQuestionId.required' =>
                    'No se pudo determinar la pregunta a reasignar.',

                'reassignQuestionId.exists' =>
                    'La pregunta seleccionada ya no existe.',
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | Transacción
        |--------------------------------------------------------------------------
        */

        $result = DB::transaction(
            function (): array {

                /*
                |--------------------------------------------------------------------------
                | Bloqueo pesimista
                |--------------------------------------------------------------------------
                */

                $question = Question::query()
                    ->lockForUpdate()
                    ->findOrFail(
                        $this->reassignQuestionId
                    );

                /*
                |--------------------------------------------------------------------------
                | Validar estado
                |--------------------------------------------------------------------------
                */

                if (
                    ! in_array(
                        $question->status,
                        self::REVIEWABLE_STATUSES,
                        true
                    )
                ) {
                    throw ValidationException::withMessages([
                        'newValidatorId' =>
                            'La pregunta ya no está disponible para reasignación.',
                    ]);
                }

                /*
                |--------------------------------------------------------------------------
                | Obtener nuevo validador HUMANO
                |--------------------------------------------------------------------------
                */

                $newValidator = User::query()
                    ->select([
                        'id',
                        'name',
                        'email',
                        'role',
                    ])
                    ->where(
                        'id',
                        (int) $this->newValidatorId
                    )
                    ->where(
                        'role',
                        'validador'
                    )
                    ->whereNotNull(
                        'email'
                    )
                    ->whereRaw(
                        "TRIM(email) <> ''"
                    )

                    /*
                     * Cuentas IA actuales:
                     *
                     * ai_chatgpt@example.com
                     * ai_gemini@example.com
                     */

                    ->whereRaw(
                        'LOWER(TRIM(email)) NOT LIKE ?',
                        [
                            '%@example.com',
                        ]
                    )

                    /*
                     * Compatibilidad con el dominio
                     * indicado anteriormente.
                     */

                    ->whereRaw(
                        'LOWER(TRIM(email)) NOT LIKE ?',
                        [
                            '%@example.om',
                        ]
                    )
                    ->first();

                /*
                |--------------------------------------------------------------------------
                | Validar usuario encontrado
                |--------------------------------------------------------------------------
                */

                if ($newValidator === null) {

                    throw ValidationException::withMessages([
                        'newValidatorId' =>
                            'El usuario seleccionado no corresponde a un validador humano válido.',
                    ]);
                }

                /*
                |--------------------------------------------------------------------------
                | Validador anterior
                |--------------------------------------------------------------------------
                */

                $previousValidatorId =
                    $question->assigned_validator_id;

                /*
                |--------------------------------------------------------------------------
                | Evitar reasignación al mismo usuario
                |--------------------------------------------------------------------------
                */

                if (
                    $previousValidatorId !== null
                    &&
                    (int) $previousValidatorId ===
                    (int) $newValidator->id
                ) {
                    throw ValidationException::withMessages([
                        'newValidatorId' =>
                            'Debe seleccionar un validador diferente al actualmente asignado.',
                    ]);
                }

                /*
                |--------------------------------------------------------------------------
                | Actualizar pregunta
                |--------------------------------------------------------------------------
                */

                $question->update([
                    'assigned_validator_id' =>
                        $newValidator->id,

                    'status' =>
                        'pendiente_de_revision',
                ]);

                /*
                |--------------------------------------------------------------------------
                | Refrescar
                |--------------------------------------------------------------------------
                */

                $question->refresh();

                /*
                |--------------------------------------------------------------------------
                | Auditoría
                |--------------------------------------------------------------------------
                */

                logger()->info(
                    'Pregunta reasignada por administrador.',
                    [
                        'question_id' =>
                            $question->id,

                        'previous_validator_id' =>
                            $previousValidatorId,

                        'new_validator_id' =>
                            $newValidator->id,

                        'new_validator_name' =>
                            $newValidator->name,

                        'new_validator_email' =>
                            $newValidator->email,

                        'administrator_id' =>
                            Auth::id(),

                        'new_status' =>
                            $question->status,
                    ]
                );

                return [
                    'question_id' =>
                        $question->id,

                    'validator_id' =>
                        $newValidator->id,

                    'validator_name' =>
                        $newValidator->name,
                ];
            }
        );

        /*
        |--------------------------------------------------------------------------
        | Cerrar modal
        |--------------------------------------------------------------------------
        */

        $this->showReassignModal = false;

        $this->reassignQuestionId = null;

        $this->newValidatorId = null;

        $this->resetValidation();

        /*
        |--------------------------------------------------------------------------
        | Mensaje
        |--------------------------------------------------------------------------
        */

        $this->statusMessage =
            'Pregunta #'
            . $result['question_id']
            . ' asignada correctamente a '
            . $result['validator_name']
            . '.';
    }

    /*
    |--------------------------------------------------------------------------
    | Autorización
    |--------------------------------------------------------------------------
    */

    private function authorizeAdministrator(): void
    {
        $user = Auth::user();

        abort_unless(
            $user,
            401
        );

        abort_unless(
            $user->role === 'administrador',
            403,
            'Solo un administrador puede reasignar preguntas.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Render
    |--------------------------------------------------------------------------
    */

    public function render()
    {
        $user = Auth::user();

        abort_unless(
            $user,
            401
        );

        /*
        |--------------------------------------------------------------------------
        | Consulta de preguntas
        |--------------------------------------------------------------------------
        */

        $query = Question::query()
            ->select([
                'id',
                'code',
                'author_id',
                'career_id',
                'assigned_validator_id',
                'tema',
                'grado_dificultad',
                'status',
                'created_at',
            ])
            ->with([
                'author:id,name',
                'career:id,name',
                'assignedValidator:id,name,email',
            ])
            ->whereIn(
                'status',
                self::REVIEWABLE_STATUSES
            );

        /*
        |--------------------------------------------------------------------------
        | Validador
        |--------------------------------------------------------------------------
        */

        if (
            $user->role ===
            'validador'
        ) {
            $query->where(
                'assigned_validator_id',
                $user->id
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Administrador
        |--------------------------------------------------------------------------
        */

        elseif (
            $user->role ===
            'administrador'
        ) {
            /*
             * Sin filtro.
             *
             * Ve preguntas:
             * - sin asignar
             * - asignadas
             * - reasignadas
             */
        }

        /*
        |--------------------------------------------------------------------------
        | Otros roles
        |--------------------------------------------------------------------------
        */

        else {
            $query->whereRaw(
                '1 = 0'
            );
        }

        $pendingQuestions = $query
            ->latest(
                'created_at'
            )
            ->limit(100)
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Validadores HUMANOS
        |--------------------------------------------------------------------------
        */

        $validators =
            $user->role === 'administrador'

                ? User::query()
                    ->select([
                        'id',
                        'name',
                        'email',
                    ])
                    ->where(
                        'role',
                        'validador'
                    )
                    ->whereNotNull(
                        'email'
                    )
                    ->whereRaw(
                        "TRIM(email) <> ''"
                    )

                    /*
                     * CORRECCIÓN:
                     *
                     * Las capturas muestran que
                     * ChatGPT y Gemini utilizan @example.com.
                     */

                    ->whereRaw(
                        'LOWER(TRIM(email)) NOT LIKE ?',
                        [
                            '%@example.com',
                        ]
                    )

                    /*
                     * Conservamos también el dominio
                     * example.om por seguridad.
                     */

                    ->whereRaw(
                        'LOWER(TRIM(email)) NOT LIKE ?',
                        [
                            '%@example.om',
                        ]
                    )
                    ->orderBy(
                        'name'
                    )
                    ->get()

                : collect();

        logger()->debug(
            'ValidatorDashboard preguntas obtenidas.',
            [
                'user_id' =>
                    $user->id,

                'role' =>
                    $user->role,

                'count' =>
                    $pendingQuestions->count(),

                'question_ids' =>
                    $pendingQuestions
                        ->pluck('id')
                        ->all(),

                'human_validator_count' =>
                    $validators->count(),

                'human_validator_ids' =>
                    $validators
                        ->pluck('id')
                        ->all(),
            ]
        );

        return view(
            'livewire.validator-dashboard',
            [
                'pendingQuestions' =>
                    $pendingQuestions,

                'validators' =>
                    $validators,
            ]
        );
    }
}