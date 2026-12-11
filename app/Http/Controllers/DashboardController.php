<?php

namespace App\Http\Controllers;

use App\Models\Prompt;
use App\Models\Question;
use App\Models\User;
use App\Models\ValidationDisagreement;
use App\Services\TechnicalIndicators;
use App\Services\ValidatorDashboardFilters;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function technicalRecords(string $filter): View
    {
        abort_unless(isset(TechnicalIndicators::LABELS[$filter]), 404);

        $records = DB::query()->fromSub(TechnicalIndicators::records($filter), 'records')
            ->orderByDesc('id')->orderBy('tipo')->paginate(25);

        return view('technical-dashboard.records', [
            'title' => TechnicalIndicators::LABELS[$filter],
            'filter' => $filter,
            'records' => $records,
        ]);
    }

    /**
     * Muestra el dashboard de la aplicación, preparando los datos
     * específicos para el rol del usuario autenticado.
     */
    public function __invoke(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();
        $role = $user->role;

        logger('usuarios con el rol:' . print_r($role, true));

        if ($role === 'jefe_carrera') {
            return redirect()->route('career-dashboard.index');
        }

        /*
        |--------------------------------------------------------------------------
        | Dashboard técnico
        |--------------------------------------------------------------------------
        |
        | Se mantiene separado del dashboard académico para evitar mezclar
        | soporte operativo con decisiones académicas.
        |
        */
        if ($role === 'tecnico') {
            return view('technical-dashboard.index', [
                'user' => $user,
                ...$this->getTechnicalDashboardData(),
            ]);
        }

        $viewData = [];

        switch ($role) {
            case 'autor':
                $viewData = $this->getAuthorDashboardData();
                break;

            case 'administrador':
                /*
                 * IMPORTANTE:
                 * Se conserva el comportamiento del administrador.
                 */
                $viewData = $this->getAdministradorDashboardData();
                break;

            case 'validador':
                $viewData = $this->getDataForValidador($user);
                break;
        }

        return view('dashboard', compact('viewData', 'user'));
    }

    /**
     * Obtiene los datos para el dashboard del rol "Autor".
     */
    private function getAuthorDashboardData(): array
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (!$user) {
            return [
                'kpis' => [
                    'total' => 0,
                    'borradores' => 0,
                    'en_revision' => 0,
                    'aprobadas' => 0,
                ],
                'statusDistribution' => collect(),
                'topDisagreeingCriteria' => collect(),
                'actionableQuestions' => collect(),
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | Distribución por estado del autor
        |--------------------------------------------------------------------------
        */
        $statusCounts = $user->questions()
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        /*
        |--------------------------------------------------------------------------
        | KPIs del autor
        |--------------------------------------------------------------------------
        |
        | Cada KPI representa exactamente el conjunto que se abrirá al pulsarlo.
        | "En Revisión" corresponde a en_revision_humana.
        |
        */
        $kpis = [
            'total' => (int) $statusCounts->sum(),
            'borradores' => (int) $statusCounts->get('borrador', 0),
            'en_revision' => (int) $statusCounts->get('en_revision_humana', 0),
            'aprobadas' => (int) $statusCounts->get('aprobado', 0),
        ];

        /*
        |--------------------------------------------------------------------------
        | Mis 5 criterios a mejorar
        |--------------------------------------------------------------------------
        |
        | Cuenta como oportunidad de mejora cada respuesta de validación cuyo
        | resultado sea "no" o "adecuar" sobre preguntas creadas por el autor.
        |
        */
        $topDisagreeingCriteria = DB::table('validation_responses as vr')
            ->join('validations as v', 'v.id', '=', 'vr.validation_id')
            ->join('questions as q', 'q.id', '=', 'v.question_id')
            ->join('criteria as c', 'c.id', '=', 'vr.criterion_id')
            ->where('q.author_id', $user->id)
            ->whereIn('vr.response', ['no', 'adecuar'])
            ->select(
                'c.id as criterion_id',
                'c.text',
                'c.category',
                DB::raw('count(*) as total')
            )
            ->groupBy('c.id', 'c.text', 'c.category')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Preguntas que requieren atención del autor
        |--------------------------------------------------------------------------
        */
        $actionableQuestions = $user->questions()
            ->where(function ($query) {
                $query
                    ->whereIn('status', [
                        'necesita_correccion',
                        'error_validacion_ai',
                        'fallo_comparativo',
                        'rechazado_permanentemente',
                    ])
                    ->orWhere(function ($feedbackQuery) {
                        $feedbackQuery
                            ->whereNotNull('revision_feedback')
                            ->where('revision_feedback', '<>', '');
                    });
            })
            ->latest('updated_at')
            ->take(5)
            ->get();

        return [
            'kpis' => $kpis,
            'statusDistribution' => $statusCounts,
            'topDisagreeingCriteria' => $topDisagreeingCriteria,
            'actionableQuestions' => $actionableQuestions,
        ];
    }

    /**
     * Recopila todos los datos y métricas para el panel del administrador.
     *
     * IMPORTANTE:
     * Esta lógica se conserva tal como estaba en el archivo recibido.
     */
    private function getAdministradorDashboardData(): array
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (!$user) {
            // Si no hay usuario autenticado devolvemos estructuras vacías para evitar errores.
            return [
                'kpis' => [
                    'total' => 0,
                    'borrador' => 0,
                    'en_revision' => 0,
                    'aprobadas' => 0,
                ],
                'statusDistribution' => collect(),
                'topDisagreeingCriteria' => collect(),
                'actionableQuestions' => collect(),
            ];
        }

        // Resumen de Contenido (KPIs y Gráfico)
        $statusCounts = Question::select(['status', DB::raw('count(*) as total')])
            ->groupBy('status')
            ->pluck('total', 'status');

        $kpis = [
            'total' => Question::count('id'),
            'borrador' => $statusCounts->get('borrador', 0),
            'en_revision' => $statusCounts->except(['borrador', 'aprobado', 'necesita_correccion', 'rechazado_permanentemente'])->sum(),
            'aprobadas' => $statusCounts->get('aprobado', 0),
        ];

        // Feedback para la Mejora (Top 5 Criterios con Desacuerdo)
        $topDisagreeingCriteria = ValidationDisagreement::whereHas('question')
            ->select('criterion_id', DB::raw('count(*) as total'))
            ->groupBy('criterion_id')
            ->orderByDesc('total')
            ->with('criterion')
            ->take(5)
            ->get();

        // Historial Personal (Preguntas que requieren acción)
        $actionableQuestions = $user->questions()
            ->whereIn('status', ['necesita_correccion', 'rechazado_permanentemente'])
            ->latest('updated_at')
            ->take(5)
            ->get();
        $kpis['total'] = Question::all()->count() ?? 0;
        $kpis['borradores'] = Question::all()->where('status', 'borrador')->count() ?? 0;
        $kpis['en_revision'] = Question::all()->whereIn('status', ['en_validacion_ai', 'revisado_por_ai'])->count() ?? 0;
        $kpis['aprobadas'] = Question::all()->where('status', 'aprobado')->count() ?? 0;

        return [
            'questions' => $user->questions()->latest()->take(5)->get(),
            'kpis' => [
                'total' => $user->questions()->count(),
                'borradores' => $user->questions()->where('status', 'borrador')->count(),
                'en_revision' => $user->questions()->whereIn('status', ['en_validacion_ai', 'revisado_por_ai'])->count(),
                'aprobadas' => $user->questions()->where('status', 'aprobado')->count(),
            ],
            'statusDistribution' => $statusCounts,
            'topDisagreeingCriteria' => $topDisagreeingCriteria,
            'actionableQuestions' => $actionableQuestions,
            'user' => $user,
        ];
    }

    /**
     * Muestra los reactivos que componen el indicador seleccionado.
     */
    public function validatorQuestions(Request $request, string $filter): View
    {
        $questions = ValidatorDashboardFilters::questions($request->user(), $filter)
            ->orderByDesc('updated_at')->orderByDesc('id')->paginate(20);

        return view('validations.filtered-questions', [
            'questions' => $questions,
            'title' => ValidatorDashboardFilters::QUESTIONS[$filter],
        ]);
    }

    private function getDataForValidador(User $user): array
    {
        $questionStats = [];
        foreach (ValidatorDashboardFilters::QUESTIONS as $filter => $label) {
            $questionStats[$filter] = ValidatorDashboardFilters::questions($user, $filter)->count();
        }
        $promptStats = [];
        foreach (ValidatorDashboardFilters::PROMPTS as $filter => $label) {
            $promptStats[$filter] = ValidatorDashboardFilters::prompts($user, $filter)->count();
        }

        return [
            /*
             * Se conservan las claves anteriores para no romper cualquier
             * referencia existente.
             */
            'pending_validation' => $questionStats['pending_to_validate'],

            'questions' => Question::query()->count(),

            'kpis' => [
                'total' => Question::query()->count(),
                'borradores' => Question::query()->where('status', 'borrador')->count(),
                'en_revision' => Question::query()
                    ->whereIn('status', ['en_validacion_ai', 'revisado_por_ai'])
                    ->count(),
                'aprobadas' => Question::query()->where('status', 'aprobado')->count(),
            ],

            /*
             * Nuevos datos específicos del dashboard del validador.
             */
            /*
             * pending_to_validate se utiliza también como una categoría
             * independiente del pastel del dashboard del validador.
             */
            'validatorQuestionStats' => $questionStats,
            'validatorPromptStats' => $promptStats,

            'statusDistribution' => collect(),
            'topDisagreeingCriteria' => collect(),
            'actionableQuestions' => collect(),
            'user' => $user,
        ];
    }


    /**
     * Obtiene los datos para el dashboard del rol "Técnico".
     *
     * El rol técnico supervisa operación, colas, fallos de IA, problemas
     * de procesamiento y herramientas de saneamiento. No toma decisiones
     * académicas ni modifica criterios de validación.
     */
    private function getTechnicalDashboardData(): array
    {
        /*
        |--------------------------------------------------------------------------
        | Incidencias de preguntas / IA
        |--------------------------------------------------------------------------
        */
        $errorQuestions = TechnicalIndicators::records('questions_with_errors');
        $questionIncidentCounts = (clone $errorQuestions)
            ->select('status', DB::raw('COUNT(*) AS total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $questionsWithTechnicalErrors = (int) $questionIncidentCounts->sum();
        $questionsInAiProcess = TechnicalIndicators::records('questions_processing_ai')->count();
        $queuedJobs = TechnicalIndicators::records('queued_jobs')->count();
        $runningJobs = TechnicalIndicators::records('running_jobs')->count();
        $failedJobs = TechnicalIndicators::records('failed_jobs')->count();
        $validationFailures = TechnicalIndicators::records('validation_failures')->count();

        /*
        |--------------------------------------------------------------------------
        | Incidencias recientes
        |--------------------------------------------------------------------------
        |
        | Solo se exponen metadatos técnicos. No se muestran stem, opciones,
        | bibliografía ni decisiones académicas.
        |
        */
        $recentQuestionIncidents = Question::query()
            ->whereIn('status', TechnicalIndicators::ERROR_STATUSES)
            ->latest('updated_at')
            ->limit(8)
            ->get(['id', 'code', 'career_id', 'status', 'updated_at']);

        $latestFailureReasons = collect();

        if (
            Schema::hasTable('validations')
            && Schema::hasColumn('validations', 'failure_reason')
        ) {
            $latestFailureReasons = DB::table('validations as v')
                ->join('questions as q', 'q.id', '=', 'v.question_id')
                ->whereNotNull('v.failure_reason')
                ->where('v.failure_reason', '<>', '')
                ->select(
                    'v.id',
                    'q.code',
                    'v.ai_engine',
                    'v.failure_reason',
                    'v.updated_at'
                )
                ->orderByDesc('v.updated_at')
                ->limit(8)
                ->get();
        }

        /*
        |--------------------------------------------------------------------------
        | Fallos recientes de jobs
        |--------------------------------------------------------------------------
        */
        $recentFailedJobs = collect();

        if (Schema::hasTable('failed_jobs')) {
            $recentFailedJobs = DB::table('failed_jobs')
                ->select(
                    'id',
                    'uuid',
                    'connection',
                    'queue',
                    'exception',
                    'failed_at'
                )
                ->orderByDesc('failed_at')
                ->limit(8)
                ->get()
                ->map(function ($job) {
                    $message = trim((string) $job->exception);

                    /*
                     * Solo se muestra la primera línea del error para no llenar
                     * el dashboard con el stack trace completo.
                     */
                    $firstLine = preg_split('/\R/', $message)[0] ?? $message;

                    $job->short_error = mb_strimwidth(
                        $firstLine,
                        0,
                        180,
                        '…'
                    );

                    return $job;
                });
        }

        /*
        |--------------------------------------------------------------------------
        | Actividad reciente por motor de IA
        |--------------------------------------------------------------------------
        |
        | No se presenta como "salud" o disponibilidad del proveedor porque
        | estas métricas no ejecutan una llamada de health-check. Indican
        | únicamente actividad registrada en validations.
        |
        */
        $aiActivity = collect();

        if (
            Schema::hasTable('validations')
            && Schema::hasColumn('validations', 'ai_engine')
        ) {
            $aiActivity = DB::table('validations')
                ->whereNotNull('ai_engine')
                ->select(
                    'ai_engine',
                    DB::raw('COUNT(*) AS total'),
                    DB::raw('MAX(updated_at) AS last_activity')
                )
                ->groupBy('ai_engine')
                ->orderBy('ai_engine')
                ->get();
        }

        /*
        |--------------------------------------------------------------------------
        | Distribución técnica para gráfico
        |--------------------------------------------------------------------------
        */
        $incidentDistribution = collect([
            'Errores IA' => (int) $questionIncidentCounts
                ->get('error_validacion_ai', 0),

            'Fallos comparativos' => (int) $questionIncidentCounts
                ->get('fallo_comparativo', 0),

            'Jobs pendientes' => (int) $queuedJobs,

            'Jobs fallidos' => (int) $failedJobs,
        ]);

        return [
            'kpis' => [
                'technical_incidents' =>
                    $questionsWithTechnicalErrors + $failedJobs,

                'questions_with_errors' =>
                    $questionsWithTechnicalErrors,

                'questions_processing_ai' =>
                    $questionsInAiProcess,

                'queued_jobs' =>
                    $queuedJobs,

                'running_jobs' =>
                    $runningJobs,

                'failed_jobs' =>
                    $failedJobs,

                'validation_failures' =>
                    $validationFailures,
            ],

            'incidentDistribution' =>
                $incidentDistribution,

            'recentQuestionIncidents' =>
                $recentQuestionIncidents,

            'latestFailureReasons' =>
                $latestFailureReasons,

            'recentFailedJobs' =>
                $recentFailedJobs,

            'aiActivity' =>
                $aiActivity,
        ];
    }

    /**
     * Obtiene los datos para el dashboard del rol "Administrador".
     */
    private function getDataForAdministrador(User $user): array
    {
        $statusCounts = Question::where('status', '=', 'revisado_por_ai', true)->get();
        $topDisagreeingCriteria = '';
        $actionableQuestions = '';

        return [
            'pending_validation' => Question::all()->latest()->take(10)->get(),
            'questions' => Question::all()->latest()->get(),
            'kpis' => [
                'total' => Question::all()->count(),
                'borradores' => Question::all()->where('status', 'borrador')->count(),
                'en_revision' => Question::all()->whereIn('status', ['en_validacion_ai', 'revisado_por_ai'])->count(),
                'aprobadas' => Question::all()->where('status', 'aprobado')->count(),
            ],
            'statusDistribution' => $statusCounts,
            'topDisagreeingCriteria' => $topDisagreeingCriteria,
            'actionableQuestions' => $actionableQuestions,
            'user' => $user,
        ];
    }
}
