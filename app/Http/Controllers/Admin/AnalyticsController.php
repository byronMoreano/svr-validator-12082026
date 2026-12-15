<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\ValidationDisagreement;
use Illuminate\Support\Facades\DB;
use App\Models\User; // Asegúrate de importar User si lo necesitas (aunque no se usa en este método)

class AnalyticsController extends Controller
{
    /**
     * Muestra el panel de analíticas.
     */
    public function index()
    {
        // Definir todos los estados posibles
        $statuses = [
            'borrador', 'en_validacion_ai', 'en_validacion_comparativa', 
            'revisado_por_ai', 'revisado_comparativo', 'error_validacion_ai', 'fallo_comparativo',
            'pendiente_de_revision', 'en_revision_humana', 'necesita_correccion',
            'aprobado', 'activo', 'rechazado', 'rechazado_permanentemente',
        ];

        // 1. Obtener conteos de la BD
        $statusCounts = Question::query()
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->get()
            ->pluck('count', 'status')
            ->toArray();
logger()->info('Status Counts Raw: ', $statusCounts);
        // Rellenar con ceros (tipo INT, no STRING)
        foreach ($statuses as $status) {
            if (!isset($statusCounts[$status])) {
                $statusCounts[$status] = 0; 
            }
        }

        // Preparar datos para el gráfico de pastel "Estado General"
        $statusChartData = [
            'labels' => array_map('ucfirst', str_replace('_', ' ', $statuses)),
            'data' => array_map(fn($status) => $statusCounts[$status] ?? 0, $statuses),
        ];
logger()->info('Status Chart Data: ', $statusChartData);
        // Preparar datos para el gráfico de "Actividad de Validación"
        // (Asegura que las claves existan para evitar errores)
        $validationActivityData = [
            'labels' => ['En Validación (IA)', 'Pendientes y en revisión', 'Aprobadas y activas'],
            'data' => [
                ($statusCounts['en_validacion_ai'] ?? 0) + ($statusCounts['en_validacion_comparativa'] ?? 0),
                $statusCounts['pendiente_de_revision'] + $statusCounts['en_revision_humana'],
                $statusCounts['aprobado'] + $statusCounts['activo'],
            ],
        ];

        // Conteo total
        $totalQuestions = array_sum($statusCounts);
        
//dd($totalQuestions);

        $topDisagreeingCriteria = ValidationDisagreement::query()
            ->select('criterion_id', DB::raw('count(*) as total'))
            ->groupBy('criterion_id')
            ->orderByDesc('total')
            ->orderBy('criterion_id')
            ->with('criterion:id,text')
            ->limit(5)
            ->get();

        $disagreementsByUser = ValidationDisagreement::query()
            ->select('human_validator_id', DB::raw('count(*) as total'))
            ->groupBy('human_validator_id')
            ->orderByDesc('total')
            ->orderBy('human_validator_id')
            ->with('humanValidator:id,name,email')
            ->get();

        $disagreementsByEngine = ValidationDisagreement::query()
            ->select('ai_engine', DB::raw('count(*) as total'))
            ->groupBy('ai_engine')
            ->orderBy('ai_engine')
            ->pluck('total', 'ai_engine');

        // Pasar los datos a la vista
        return view('admin.analytics.index', compact(
            'statusCounts',
            'totalQuestions',
            'statusChartData',
            'validationActivityData',
            'topDisagreeingCriteria',
            'disagreementsByUser',
            'disagreementsByEngine'
        ));
    }
}