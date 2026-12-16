<?php

namespace App\Http\Controllers;

use App\Models\Career;
use App\Models\Prompt;
use App\Models\Question;
use App\Models\User;
use App\Services\AiModelHealthService;
use App\Services\QuestionCodeGeneratorService;
use App\Services\QuestionImageService;
use App\Services\QuestionVersioningService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class QuestionController extends Controller
{
    use AuthorizesRequests;

    /**
     * Estados válidos de Question.
     *
     * Deben permanecer sincronizados con la restricción CHECK
     * questions_status_check de PostgreSQL.
     */
    public const QUESTION_STATUSES = [
        'borrador' => 'Borrador',

        'en_validacion_ai' =>
            'En Validación IA',

        'revisado_por_ai' =>
            'Revisado por IA',

        'error_validacion_ai' =>
            'Error de Validación IA',

        'en_revision_humana' =>
            'En Revisión Humana',

        'necesita_correccion' =>
            'Necesita Corrección',

        'aprobado' =>
            'Aprobado',

        'en_validacion_comparativa' =>
            'En Validación Comparativa',

        'revisado_comparativo' =>
            'Revisado Comparativo',

        'fallo_comparativo' =>
            'Fallo Comparativo',

        'rechazado' =>
            'Rechazado',

        'activo' =>
            'Activo',

        'pendiente_de_revision' =>
            'Pendiente de Revisión',

        'rechazado_permanentemente' =>
            'Rechazado Permanentemente',
    ];

    /**
     * Columnas permitidas para ordenación.
     */
    private const SORTABLE_COLUMNS = [
        'id',
        'author_id',
        'status',
        'created_at',
    ];

    /**
     * Valores válidos de dificultad.
     */
    private const DIFFICULTY_LEVELS = [
        'muy_facil',
        'facil',
        'mediana',
        'dificil',
        'muy_dificil',
    ];

    /**
     * Valores válidos de poder de discriminación.
     */
    private const DISCRIMINATION_LEVELS = [
        'muy_alto',
        'alto',
        'moderado',
        'bajo',
        'muy_bajo',
    ];

    /**
     * Muestra una lista paginada de preguntas.
     *
     * Administrador:
     * - puede visualizar todas las preguntas.
     *
     * Autor:
     * - visualiza únicamente sus propias preguntas.
     */
    public function index(
        Request $request
    ): View {
        $this->authorize(
            'viewAny',
            Question::class
        );

        $user = $request->user();

        /*
        |--------------------------------------------------------------------------
        | Prompts activos
        |--------------------------------------------------------------------------
        */

        $activePrompts = Prompt::query()
            ->where(
                'status',
                'active'
            )
            ->where(
                'is_active',
                true
            )
            ->orderBy(
                'name','asc'
            )
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Datos para filtros
        |--------------------------------------------------------------------------
        */

        $authors = User::query()
            ->whereIn(
                'role',
                [
                    'autor',
                    'administrador',
                ]
            )
            ->orderBy(
                'name','asc'
            )
            ->pluck(
                'name',
                'id'
            );

        $careers = Career::query()
            ->where(
                'is_active',
                true
            )
            ->orderBy(
                'name','asc'
            )
            ->pluck(
                'name',
                'id'
            );

        $statuses =
            self::QUESTION_STATUSES;

        /*
        |--------------------------------------------------------------------------
        | Validar filtros
        |--------------------------------------------------------------------------
        */

        $validated = $request->validate([
            'filter_author' => [
                'nullable',
                'integer',
                Rule::in(
                    $authors
                        ->keys()
                        ->all()
                ),
            ],

            'filter_status' => [
                'nullable',
                'string',
                Rule::in(
                    array_keys(
                        self::QUESTION_STATUSES
                    )
                ),
            ],

            'filter_career' => [
                'nullable',
                'integer',
                Rule::in(
                    $careers
                        ->keys()
                        ->all()
                ),
            ],

            'filter_date_from' => [
                'nullable',
                'date',
            ],

            'filter_date_to' => [
                'nullable',
                'date',
                'after_or_equal:filter_date_from',
            ],

            'sort_by' => [
                'nullable',
                'string',
                Rule::in(
                    self::SORTABLE_COLUMNS
                ),
            ],

            'sort_direction' => [
                'nullable',
                'string',
                Rule::in([
                    'asc',
                    'desc',
                ]),
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | Consulta según rol
        |--------------------------------------------------------------------------
        */

        if (
            $user !== null
            && $user->role === 'administrador'
        ) {
            $query = Question::query();
        } else {
            $query = $user
                ->questions();
        }

        /*
        |--------------------------------------------------------------------------
        | Relaciones
        |--------------------------------------------------------------------------
        */

        $query->with([
            'author',
            'career',
            'validations',
        ]);

        /*
        |--------------------------------------------------------------------------
        | Filtros
        |--------------------------------------------------------------------------
        */

        if (
            isset(
                $validated['filter_author']
            )
        ) {
            $query->where(
                'author_id',
                $validated['filter_author']
            );
        }

        if (
            isset(
                $validated['filter_status']
            )
        ) {
            $query->where(
                'status',
                $validated['filter_status']
            );
        }

        if (
            isset(
                $validated['filter_career']
            )
        ) {
            $query->where(
                'career_id',
                $validated['filter_career']
            );
        }

        if (
            isset(
                $validated['filter_date_from']
            )
        ) {
            $query->whereDate(
                'created_at',
                '>=',
                $validated[
                    'filter_date_from'
                ]
            );
        }

        if (
            isset(
                $validated['filter_date_to']
            )
        ) {
            $query->whereDate(
                'created_at',
                '<=',
                $validated[
                    'filter_date_to'
                ]
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Ordenación
        |--------------------------------------------------------------------------
        */

        $sortBy =
            $validated['sort_by']
            ?? 'created_at';

        $sortDirection =
            $validated[
                'sort_direction'
            ]
            ?? 'desc';

        $query->orderBy(
            $sortBy,
            $sortDirection
        );

        /*
        |--------------------------------------------------------------------------
        | Paginación
        |--------------------------------------------------------------------------
        */

        $questions = $query
            ->paginate(5)
            ->withQueryString();

        return view(
            'admin.questions.index',
            [
                'reviewers' => $user?->role === 'administrador'
                    ? User::where('role', 'validador')->where('activo', true)->orderBy('name')
                        ->get(['id', 'name', 'career_id'])
                    : collect(),

                'prompts' =>
                    $activePrompts,

                'questions' =>
                    $questions,

                'authors' =>
                    $authors,

                'statuses' =>
                    $statuses,

                'careers' =>
                    $careers,

                'filters' =>
                    $request->all(),
            ]
        );
    }

    /**
     * Muestra el formulario para crear una pregunta.
     */
    public function create(): View
    {
        $this->authorize(
            'create',
            Question::class
        );

        $careers = Career::query()
            ->where(
                'is_active',
                true
            )
            ->orderBy(
                'name','asc'
            )
            ->get();

        return view(
            'admin.questions.create',
            compact(
                'careers'
            )
        );
    }

    /**
     * Guarda una nueva pregunta.
     */
    public function store(
        Request $request,
        QuestionVersioningService $versioningService,
        QuestionImageService $questionImageService
    ): RedirectResponse {
        $this->authorize(
            'create',
            Question::class
        );

        $validated =
            $request->validate([
                'stem' => [
                    'required',
                    'string',
                    'min:20',
                ],

                'bibliography' => [
                    'required',
                    'string',
                    'min:10',
                ],

                'career_id' => [
                    'required',
                    'integer',
                    'exists:careers,id',
                ],

                'tema' => [
                    'nullable',
                    'string',
                    'max:255',
                ],

                'options' => [
                    'required',
                    'array',
                    'size:4',
                ],

                'options.*.text' => [
                    'required',
                    'string',
                    'min:1',
                ],

                'options.*.argumentation' => [
                    'nullable',
                    'string',
                    'max:1000',
                ],

                'correct_option' => [
                    'required',
                    'integer',
                    Rule::in([
                        0,
                        1,
                        2,
                        3,
                    ]),
                ],

                'grado_dificultad' => [
                    'required',
                    Rule::in(
                        self::DIFFICULTY_LEVELS
                    ),
                ],

                'poder_discriminacion' => [
                    'required',
                    Rule::in(
                        self::DISCRIMINATION_LEVELS
                    ),
                ],

                /*
                |--------------------------------------------------------------------------
                | Medios médicos del enunciado
                |--------------------------------------------------------------------------
                */

                'media_files' => [
                    'nullable',
                    'array',
                    'max:50',
                ],

                'media_files.*' => [
                    'file',
                    'max:' . ((int) config('medical_imaging.max_file_mb', 256) * 1024),
                ],

                'dicom_series_files' => [
                    'nullable',
                    'array',
                    'max:1000',
                ],

                'dicom_series_files.*' => [
                    'file',
                    'max:' . ((int) config('medical_imaging.max_file_mb', 256) * 1024),
                ],

                /* Compatibilidad con el campo images[] usado anteriormente. */
                'images' => [
                    'nullable',
                    'array',
                    'max:50',
                ],

                'images.*' => [
                    'file',
                    'max:' . ((int) config('medical_imaging.max_file_mb', 256) * 1024),
                ],

                'media_modality' => [
                    'nullable',
                    'string',
                    'max:20',
                ],

                'media_alt_text' => [
                    'nullable',
                    'string',
                    'max:500',
                ],

                'media_caption' => [
                    'nullable',
                    'string',
                    'max:2000',
                ],
            ]);

        $storedMedia = [];

        try {
            DB::transaction(
                function () use (
                    $validated,
                    $versioningService,
                    $request,
                    $questionImageService,
                    &$storedMedia
                ): void {
                $author = Auth::user();

                $question =
                    $author
                        ->questions()
                        ->create([
                            'stem' =>
                                $validated[
                                    'stem'
                                ],

                            'bibliography' =>
                                $validated[
                                    'bibliography'
                                ],

                            'status' =>
                                'borrador',

                            'career_id' =>
                                $validated[
                                    'career_id'
                                ],

                            'tema' =>
                                $validated[
                                    'tema'
                                ]
                                ?? null,

                            'grado_dificultad' =>
                                $validated[
                                    'grado_dificultad'
                                ],

                            'poder_discriminacion' =>
                                $validated[
                                    'poder_discriminacion'
                                ],
                        ]);

                foreach (
                    $validated['options']
                    as $index => $optionData
                ) {
                    $question
                        ->options()
                        ->create([
                            'option_text' =>
                                $optionData[
                                    'text'
                                ],

                            'is_correct' =>
                                $index
                                ===
                                $validated[
                                    'correct_option'
                                ],

                            'argumentation' =>
                                $optionData[
                                    'argumentation'
                                ]
                                ?? null,
                        ]);
                }

                $versioningService
                    ->createRevision(
                        $question->fresh(),
                        'Creación Inicial'
                    );

                $generalFiles = array_merge(
                    $request->file('media_files', []),
                    $request->file('images', [])
                );

                if ($generalFiles !== []) {
                    $storedMedia = array_merge(
                        $storedMedia,
                        $questionImageService->storeStemMediaBatch(
                            $question,
                            $generalFiles,
                            $validated['media_alt_text'] ?? null,
                            $validated['media_caption'] ?? null,
                            $validated['media_modality'] ?? null,
                            false,
                            null,
                            ['source' => 'question_create_form']
                        )
                    );
                }

                $seriesFiles = $request->file('dicom_series_files', []);

                if ($seriesFiles !== []) {
                    $storedMedia = array_merge(
                        $storedMedia,
                        $questionImageService->storeStemDicomSeries(
                            $question,
                            $seriesFiles,
                            $validated['media_alt_text'] ?? null,
                            $validated['media_caption'] ?? null,
                            $validated['media_modality'] ?? null,
                            null,
                            ['source' => 'question_create_dicom_series']
                        )
                    );
                }
            }
        );
        } catch (\Throwable $e) {
            $questionImageService->cleanupPhysicalFiles($storedMedia);
            throw $e;
        }

        return redirect()
            ->route(
                'questions.index'
            )
            ->with(
                'status',
                'Pregunta creada exitosamente como borrador. Los medios adjuntos fueron sanitizados automáticamente.'
            );
    }

    /**
     * Muestra los detalles de una pregunta.
     */
    public function show(
        Question $question,
        AiModelHealthService $healthService
    ): View {
        $this->authorize(
            'view',
            $question
        );

        /*
        |--------------------------------------------------------------------------
        | Estado real de proveedores IA
        |--------------------------------------------------------------------------
        */

        $healthStatus =
            $healthService
                ->checkModels();

        $availableEngines = [];

        if (
            $healthStatus['chatgpt']
            ?? false
        ) {
            $availableEngines[
                'chatgpt'
            ] = 'ChatGPT (OpenAI)';
        }

        if (
            $healthStatus['gemini']
            ?? false
        ) {
            $availableEngines[
                'gemini'
            ] = 'Gemini (Google)';
        }

        $activeEnginesCount =
            count(
                $availableEngines
            );

        /*
        |--------------------------------------------------------------------------
        | Relaciones
        |--------------------------------------------------------------------------
        */

        $question->load([
            'options',
            'author',
            'career',
            'stemImages',
            'validations.validator',
            'validations.responses.criterion',
        ]);

        /*
        |--------------------------------------------------------------------------
        | Última validación de cualquier tipo
        |--------------------------------------------------------------------------
        */

        $latestValidation =
            $question
                ->validations()
                ->orderByDesc(
                    'created_at'
                )
                ->first();

        /*
        |--------------------------------------------------------------------------
        | Última validación HUMANA
        |--------------------------------------------------------------------------
        |
        | Las validaciones IA tienen ai_engine.
        | Las humanas deben tener ai_engine = NULL.
        |
        | Esto es más fiable que buscar un supuesto rol "ia".
        */

        $humanValidation =
            $question
                ->validations()
                ->whereNull(
                    'ai_engine'
                )
                ->orderByDesc(
                    'created_at'
                )
                ->first();

        return view(
            'questions.show',
            compact(
                'question',
                'latestValidation',
                'humanValidation',
                'availableEngines',
                'activeEnginesCount',
                'healthStatus'
            )
        );
    }

    /**
     * Muestra la página de progreso de la validación.
     */
    public function progress(
        Question $question
    ): View {
        $this->authorize(
            'view',
            $question
        );

        return view(
            'questions.progress',
            [
                'question' =>
                    $question,
            ]
        );
    }

    /**
     * Vista administrativa alternativa.
     *
     * Se mantiene por compatibilidad con código/vistas existentes.
     */
    public function show1(
        Question $question
    ): View {
        $this->authorize(
            'view',
            $question
        );

        $question->load([
            'options',
            'author',
            'career',
            'revisions',
            'stemImages',
        ]);

        return view(
            'admin.questions.show',
            compact(
                'question'
            )
        );
    }

    /**
     * Muestra el formulario para editar una pregunta.
     */
    public function edit(
        Question $question
    ): View {
        $this->authorize(
            'update',
            $question
        );

        $question->load([
            'options',
            'stemImages',
        ]);

        $careers = Career::query()
            ->where(
                'is_active',
                true
            )
            ->orderBy(
                'name','asc'
            )
            ->get();

        $aiFailureReason = null;
        if ($question->status === 'error_validacion_ai') {
            // El mensaje del proveedor puede incluir credenciales o datos del reactivo.
            $detail = mb_strtolower((string) $question->revision_feedback);
            $aiFailureReason = match (true) {
                str_contains($detail, 'no existen criterios activos') => 'Faltan criterios activos para evaluar el reactivo.',
                str_contains($detail, 'invalid project') => 'El proveedor rechazó el proyecto configurado.',
                preg_match('/\b(401|403)\b|invalid api key|api key not valid|unauthorized/', $detail) === 1 => 'El proveedor rechazó el acceso. Solicite a soporte que revise los permisos.',
                preg_match('/\b429\b|rate limit|quota|resource_exhausted/', $detail) === 1 => 'Se alcanzó un límite de solicitudes o de cuota del proveedor.',
                preg_match('/timed? out|timeout|curl error 28/', $detail) === 1 => 'Se agotó el tiempo de espera de la validación.',
                preg_match('/\b(502|503|504)\b|service unavailable/', $detail) === 1 => 'El servicio de IA no estaba disponible.',
                str_contains($detail, 'respuesta vacía') => 'El motor de IA devolvió una respuesta vacía.',
                str_contains($detail, 'no contiene evaluaciones') => 'La respuesta de IA no contenía evaluaciones.',
                default => 'No se pudo identificar la causa. Soporte puede revisar el registro del proceso con el número del reactivo.',
            };
        }

        return view(
            'admin.questions.edit',
            compact(
                'question',
                'careers',
                'aiFailureReason'
            )
        );
    }

    /**
     * Actualiza una pregunta y crea una nueva revisión.
     *
     * El nombre ahora es update(), porque routes/web.php utiliza:
     *
     * [QuestionController::class, 'update']
     */
    public function update(
        Request $request,
        Question $question,
        QuestionVersioningService $versioningService,
        QuestionCodeGeneratorService $codeGenerator,
        QuestionImageService $questionImageService
    ): RedirectResponse {
        $this->authorize(
            'update',
            $question
        );

        $validated =
            $request->validate([
                'edit_version' => ['required', 'string', 'size:64'],
                'save_failed_as_draft' => ['sometimes', 'accepted'],
                'stem' => [
                    'required',
                    'string',
                    'min:20',
                ],

                'bibliography' => [
                    'required',
                    'string',
                    'min:10',
                ],

                'career_id' => [
                    'required',
                    'integer',
                    'exists:careers,id',
                ],

                'tema' => [
                    'nullable',
                    'string',
                    'max:255',
                ],

                'options' => [
                    'required',
                    'array',
                    'size:4',
                ],

                'options.*.id' => [
                    'nullable',
                    'integer',

                    Rule::exists(
                        'options',
                        'id'
                    )->where(
                        fn ($query) =>
                            $query->where(
                                'question_id',
                                $question->id
                            )
                    ),
                ],

                'options.*.text' => [
                    'required',
                    'string',
                    'min:1',
                ],

                'options.*.argumentation' => [
                    'nullable',
                    'string',
                    'max:1000',
                ],

                'correct_option' => [
                    'required',
                    'integer',
                    Rule::in([
                        0,
                        1,
                        2,
                        3,
                    ]),
                ],

                'grado_dificultad' => [
                    'required',
                    Rule::in(
                        self::DIFFICULTY_LEVELS
                    ),
                ],

                'poder_discriminacion' => [
                    'required',
                    Rule::in(
                        self::DISCRIMINATION_LEVELS
                    ),
                ],

                /*
                |--------------------------------------------------------------------------
                | Medios médicos del enunciado
                |--------------------------------------------------------------------------
                */

                'media_files' => [
                    'nullable',
                    'array',
                    'max:50',
                ],

                'media_files.*' => [
                    'file',
                    'max:' . ((int) config('medical_imaging.max_file_mb', 256) * 1024),
                ],

                'dicom_series_files' => [
                    'nullable',
                    'array',
                    'max:1000',
                ],

                'dicom_series_files.*' => [
                    'file',
                    'max:' . ((int) config('medical_imaging.max_file_mb', 256) * 1024),
                ],

                /* Compatibilidad con el campo images[] usado anteriormente. */
                'images' => [
                    'nullable',
                    'array',
                    'max:50',
                ],

                'images.*' => [
                    'file',
                    'max:' . ((int) config('medical_imaging.max_file_mb', 256) * 1024),
                ],

                'media_modality' => [
                    'nullable',
                    'string',
                    'max:20',
                ],

                'media_alt_text' => [
                    'nullable',
                    'string',
                    'max:500',
                ],

                'media_caption' => [
                    'nullable',
                    'string',
                    'max:2000',
                ],
            ]);

        $storedMedia = [];

        try {
            DB::transaction(
                function () use (
                    $validated,
                    $question,
                    $versioningService,
                    $codeGenerator,
                    $request,
                    $questionImageService,
                    &$storedMedia
                ): void {
                /*
                |--------------------------------------------------------------------------
                | Actualizar código/version timestamp
                |--------------------------------------------------------------------------
                */

                $question = Question::query()->lockForUpdate()->findOrFail($question->id);
                $this->authorize('update', $question);
                if (!hash_equals($question->editVersion(), $validated['edit_version'])) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'edit_version' => 'Otra edición cambió este reactivo. Copia tus cambios y abre la versión actual antes de guardarlos.',
                    ]);
                }
                if (isset($validated['save_failed_as_draft'])) {
                    if ($question->status !== 'error_validacion_ai') {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'stem' => 'El estado cambió. Vuelva a abrir la pregunta antes de guardarla.',
                        ]);
                    }
                }
                // Conservar las observaciones junto con la versión corregida.
                if (isset($validated['save_failed_as_draft']) || $question->status === 'necesita_correccion') {
                    $question->status = 'borrador';
                }
                $correctIndex = (int) $validated['correct_option'];

                $newCode =
                    $codeGenerator
                        ->updateTimestamp(
                            $question->code
                        );

                $question->update([
                    'code' =>
                        $newCode,

                    'stem' =>
                        $validated[
                            'stem'
                        ],

                    'bibliography' =>
                        $validated[
                            'bibliography'
                        ],

                    'career_id' =>
                        $validated[
                            'career_id'
                        ],

                    'tema' =>
                        $validated[
                            'tema'
                        ]
                        ?? null,

                    'grado_dificultad' =>
                        $validated[
                            'grado_dificultad'
                        ],

                    'poder_discriminacion' =>
                        $validated[
                            'poder_discriminacion'
                        ],
                ]);

                /*
                |--------------------------------------------------------------------------
                | Opciones
                |--------------------------------------------------------------------------
                */

                $existingOptionIds = [];

                foreach (
                    $validated['options']
                    as $index => $optionData
                ) {
                    $optionId =
                        $optionData['id']
                        ?? null;

                    if ($optionId !== null) {
                        $option =
                            $question
                                ->options()
                                ->whereKey(
                                    $optionId
                                )
                                ->firstOrFail();

                        $option->update([
                            'option_text' =>
                                $optionData[
                                    'text'
                                ],

                            'is_correct' =>
                                (int) $index === $correctIndex,

                            'argumentation' =>
                                $optionData[
                                    'argumentation'
                                ]
                                ?? null,
                        ]);
                    } else {
                        $option =
                            $question
                                ->options()
                                ->create([
                                    'option_text' =>
                                        $optionData[
                                            'text'
                                        ],

                                    'is_correct' =>
                                        (int) $index === $correctIndex,

                                    'argumentation' =>
                                        $optionData[
                                            'argumentation'
                                        ]
                                        ?? null,
                                ]);
                    }

                    $existingOptionIds[] =
                        $option->id;
                }

                /*
                |--------------------------------------------------------------------------
                | Eliminar opciones que ya no forman parte de la pregunta
                |--------------------------------------------------------------------------
                */

                $question
                    ->options()
                    ->whereNotIn(
                        'id',
                        $existingOptionIds
                    )
                    ->delete();

                /*
                |--------------------------------------------------------------------------
                | Nueva revisión
                |--------------------------------------------------------------------------
                */

                $versioningService
                    ->createRevision(
                        $question->fresh(),
                        $request->user()->role === 'administrador'
                            ? 'Actualización por Administrador'
                            : 'Actualización por Autor'
                    );

                $generalFiles = array_merge(
                    $request->file('media_files', []),
                    $request->file('images', [])
                );

                if ($generalFiles !== []) {
                    $storedMedia = array_merge(
                        $storedMedia,
                        $questionImageService->storeStemMediaBatch(
                            $question,
                            $generalFiles,
                            $validated['media_alt_text'] ?? null,
                            $validated['media_caption'] ?? null,
                            $validated['media_modality'] ?? null,
                            false,
                            null,
                            ['source' => 'question_update_form']
                        )
                    );
                }

                $seriesFiles = $request->file('dicom_series_files', []);

                if ($seriesFiles !== []) {
                    $storedMedia = array_merge(
                        $storedMedia,
                        $questionImageService->storeStemDicomSeries(
                            $question,
                            $seriesFiles,
                            $validated['media_alt_text'] ?? null,
                            $validated['media_caption'] ?? null,
                            $validated['media_modality'] ?? null,
                            null,
                            ['source' => 'question_update_dicom_series']
                        )
                    );
                }
            }
        );
        } catch (\Throwable $e) {
            $questionImageService->cleanupPhysicalFiles($storedMedia);
            throw $e;
        }

        return redirect()
            ->route(
                'questions.index'
            )
            ->with(
                'status',
                (isset($validated['save_failed_as_draft']) || $question->status === 'necesita_correccion')
                    ? 'Pregunta guardada como borrador. Puede enviarla de nuevo a validación IA.'
                    : 'Pregunta actualizada exitosamente. Los nuevos medios adjuntos fueron sanitizados automáticamente.'
            );
    }

    /**
     * Elimina una pregunta.
     */
    public function destroy(
        Question $question,
        QuestionImageService $questionImageService
    ): RedirectResponse {
        $this->authorize(
            'delete',
            $question
        );

        $question->loadMissing('images');

        foreach ($question->images as $image) {
            $questionImageService->delete($image);
        }


        $question->delete($id = $question->id);

        return redirect()
            ->route(
                'questions.index'
            )
            ->with(
                'status',
                'Pregunta eliminada exitosamente.'
            );
    }
}