<?php

namespace App\Http\Controllers;

use App\Models\Career;
use App\Models\Question;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CareerDashboardController extends Controller
{
    /**
     * Dashboard académico del Jefe de Carrera.
     *
     * El dashboard es de supervisión:
     * - no modifica preguntas;
     * - no aprueba ni rechaza reactivos;
     * - no reasigna validadores;
     * - limita los indicadores a la carrera correspondiente.
     *
     * La ruta existente permite también al administrador. Para ese caso,
     * si se proporciona ?career_id=ID se utiliza esa carrera; si no,
     * se usa la carrera asociada al usuario cuando exista.
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = Auth::user();

        $careerId = $this->resolveCareerId($request, $user);

        if ($careerId === null) {
            return view('career-dashboard.no-career', [
                'user' => $user,
            ]);
        }

        $career = Career::query()
            ->whereKey($careerId)
            ->where('is_active', true)
            ->first();

        if (!$career) {
            return view('career-dashboard.no-career', [
                'user' => $user,
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Consulta base: siempre limitada a la carrera
        |--------------------------------------------------------------------------
        */
        $questions = Question::query()
            ->where('career_id', $career->id);

        /*
        |--------------------------------------------------------------------------
        | Distribución por estado
        |--------------------------------------------------------------------------
        */
        $statusDistribution = (clone $questions)
            ->select('status', DB::raw('COUNT(*) AS total'))
            ->groupBy('status')
            ->orderBy('status')
            ->pluck('total', 'status');

        $totalQuestions = (int) $statusDistribution->sum();

        $drafts = (int) $statusDistribution->get('borrador', 0);

        $inAi = (int) (
            $statusDistribution->get('en_validacion_ai', 0)
            + $statusDistribution->get('en_validacion_comparativa', 0)
        );

        $inHumanReview = (int) $statusDistribution->get(
            'en_revision_humana',
            0
        );

        $approved = (int) $statusDistribution->get('aprobado', 0);

        /*
        |--------------------------------------------------------------------------
        | Porcentaje de aprobación
        |--------------------------------------------------------------------------
        |
        | Se calcula sobre preguntas que ya recibieron una decisión humana:
        | aprobado + necesita_correccion + rechazado_permanentemente.
        |
        */
        $humanDecisionTotal =
            $approved
            + (int) $statusDistribution->get('necesita_correccion', 0)
            + (int) $statusDistribution->get('rechazado_permanentemente', 0);

        $approvalRate = $humanDecisionTotal > 0
            ? round(($approved / $humanDecisionTotal) * 100, 1)
            : 0.0;

        /*
        |--------------------------------------------------------------------------
        | Tiempo medio del ciclo
        |--------------------------------------------------------------------------
        |
        | Con el esquema actual no existe una columna específica
        | "human_decision_at". Por ello se utiliza el intervalo entre
        | created_at y updated_at únicamente en preguntas con decisión humana
        | final o devolución al autor.
        |
        */
        $averageCycleHours = (float) (
            (clone $questions)
                ->whereIn('status', [
                    'aprobado',
                    'necesita_correccion',
                    'rechazado_permanentemente',
                ])
                ->selectRaw(
                    'AVG(EXTRACT(EPOCH FROM (updated_at - created_at)) / 3600.0) AS avg_hours'
                )
                ->value('avg_hours')
            ?? 0
        );

        /*
        |--------------------------------------------------------------------------
        | Autores con más preguntas observadas
        |--------------------------------------------------------------------------
        |
        | "Observada" = necesita corrección / error / fallo / rechazo o
        | revision_feedback registrado.
        |
        */
        $topObservedAuthors = DB::table('questions as q')
            ->join('users as u', 'u.id', '=', 'q.author_id')
            ->where('q.career_id', $career->id)
            ->where(function ($query) {
                $query
                    ->whereIn('q.status', [
                        'necesita_correccion',
                        'error_validacion_ai',
                        'fallo_comparativo',
                        'rechazado_permanentemente',
                    ])
                    ->orWhere(function ($feedbackQuery) {
                        $feedbackQuery
                            ->whereNotNull('q.revision_feedback')
                            ->where('q.revision_feedback', '<>', '');
                    });
            })
            ->select(
                'u.id',
                'u.name',
                DB::raw('COUNT(q.id) AS total')
            )
            ->groupBy('u.id', 'u.name')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Criterios con mayor frecuencia de fallo
        |--------------------------------------------------------------------------
        |
        | Se consideran oportunidades de mejora las respuestas "no" y "adecuar".
        |
        */
        $topCriteria = DB::table('validation_responses as vr')
            ->join('validations as v', 'v.id', '=', 'vr.validation_id')
            ->join('questions as q', 'q.id', '=', 'v.question_id')
            ->join('criteria as c', 'c.id', '=', 'vr.criterion_id')
            ->where('q.career_id', $career->id)
            ->whereIn('vr.response', ['no', 'adecuar'])
            ->select(
                'c.id',
                'c.category',
                'c.text',
                DB::raw('COUNT(*) AS total')
            )
            ->groupBy('c.id', 'c.category', 'c.text')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Carga pendiente de validadores
        |--------------------------------------------------------------------------
        |
        | Solo validadores humanos activos de la carrera.
        |
        */
        $validatorWorkload = DB::table('users as u')
            ->leftJoin('questions as q', function ($join) use ($career) {
                $join
                    ->on('q.assigned_validator_id', '=', 'u.id')
                    ->where('q.career_id', '=', $career->id)
                    ->where('q.status', '=', 'en_revision_humana');
            })
            ->where('u.role', 'validador')
            ->where('u.activo', true)
            ->where('u.career_id', $career->id)
            ->select(
                'u.id',
                'u.name',
                'u.email',
                DB::raw('COUNT(q.id) AS pending')
            )
            ->groupBy('u.id', 'u.name', 'u.email')
            ->orderByDesc('pending')
            ->orderBy('u.name')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Temas / áreas con más problemas
        |--------------------------------------------------------------------------
        */
        $problemTopics = (clone $questions)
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
            ->selectRaw(
                "COALESCE(NULLIF(TRIM(tema), ''), 'No especificado') AS topic, COUNT(*) AS total"
            )
            ->groupByRaw(
                "COALESCE(NULLIF(TRIM(tema), ''), 'No especificado')"
            )
            ->orderByDesc('total')
            ->limit(7)
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Últimas preguntas con observaciones
        |--------------------------------------------------------------------------
        */
        $recentObservedQuestions = (clone $questions)
            ->with(['author:id,name'])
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
            ->limit(5)
            ->get([
                'id',
                'code',
                'author_id',
                'tema',
                'status',
                'revision_feedback',
                'updated_at',
            ]);

        return view('career-dashboard.index', [
            'user' => $user,
            'career' => $career,

            'kpis' => [
                'total' => $totalQuestions,
                'drafts' => $drafts,
                'in_ai' => $inAi,
                'in_human_review' => $inHumanReview,
                'approved' => $approved,
                'approval_rate' => $approvalRate,
                'average_cycle_hours' => round($averageCycleHours, 1),
            ],

            'statusDistribution' => $statusDistribution,
            'topObservedAuthors' => $topObservedAuthors,
            'topCriteria' => $topCriteria,
            'validatorWorkload' => $validatorWorkload,
            'problemTopics' => $problemTopics,
            'recentObservedQuestions' => $recentObservedQuestions,
        ]);
    }

    /**
     * Resuelve la carrera que puede supervisar el usuario.
     */
    private function resolveCareerId(Request $request, User $user): ?int
    {
        /*
         * El Jefe de Carrera queda estrictamente limitado a users.career_id.
         */
        if ($user->role === 'jefe_carrera') {
            return $user->career_id !== null
                ? (int) $user->career_id
                : null;
        }

        /*
         * Se conserva el acceso de administrador definido en la ruta.
         * El parámetro es opcional y no altera su dashboard principal.
         */
        if ($user->role === 'administrador') {
            $requestedCareerId = $request->integer('career_id');

            if ($requestedCareerId > 0) {
                return $requestedCareerId;
            }

            return $user->career_id !== null
                ? (int) $user->career_id
                : null;
        }

        return null;
    }
}