<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Models\User;
use App\Models\ValidationDisagreement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Muestra el dashboard de la aplicación, adaptado al rol del usuario.
     */
    public function __invoke(Request $request): View
    {
        /** @var User $user */
        $user = Auth::user();
        $viewData = [];

        // Preparamos los datos según el rol del usuario
        switch ($user->role) {
            case 'autor':
                $viewData = $this->getAuthorDashboardData($user);
                break;
            case 'validador':
                // Para el validador, el dashboard principal es la lista de validaciones.
                // Podríamos pasar datos aquí o simplemente dejar que el componente Livewire se encargue.
                $viewData = $this->getDataForValidador($user);
                break;
            case 'administrador':
                // El dashboard de admin no necesita datos precargados complejos,
                // las tarjetas enlazarán a las secciones correspondientes.
                break;
            // (casos para 'jefe_carrera', 'tecnico', etc. irían aquí)
        }
    }


    /**
     * Obtiene los datos para el dashboard del rol "Autor".
     */
    private function getDataForAutor(User $user): array
    {
        return [
            'questions' => $user->questions()->latest()->take(5)->get(),
            'stats' => [
                'total' => $user->questions()->count(),
                'borradores' => $user->questions()->where('status', 'borrador')->count(),
                'en_revision' => $user->questions()->whereIn('status', ['en_validacion_ai', 'revisado_por_ai'])->count(),
                'aprobadas' => $user->questions()->where('status', 'aprobado')->count(),
            ]
        ];
    }

    /**
     * Obtiene los datos para el dashboard del rol "Validador".
     */
    private function getDataForValidador(User $user): array
    {
        return [
            'pending_validation' => Question::where('status', 'revisado_por_ai')->latest()->take(10)->get(),
            'stats' => [
                'total_validations' => $user->validations()->count(),
            ]
        ];
    }
    
    /**
     * Obtiene los datos para el dashboard del rol "Administrador".
     */
    private function getDataForAdministrador(): array
    {
        return [
            'global_stats' => [
                'total_questions' => Question::count(),
                'total_users' => User::where('email', '!=', 'ai@svr.com')->count(),
            ]
        ];
    }




        
    /**
     * Obtiene los datos para el dashboard del rol "Validador".
     */
    private function getDataForValidador1(User $user): array
    {
        return [
            'pending_validation' => Question::where('status', 'revisado_por_ai')->latest()->take(10)->get(),
            'stats' => [
                'total_validations' => $user->validations()->count(),
            ]
        ];
    }
    
    /**
     * Obtiene los datos para el dashboard del rol "Administrador".
     */
    private function getDataForAdministrador1(): array
    {
        return [
            'global_stats' => [
                'total_questions' => Question::count(),
                'total_users' => User::where('email', '!=', 'ai@svr.com')->count(),
            ]
        ];
    }

        //return view('dashboard', $viewData);


    /**
     * Recopila todos los datos y métricas para el panel de rendimiento del autor.
     */
    private function getAuthorDashboardData(User $author): array
    {
        // Resumen de Contenido (KPIs y Gráfico)
        $statusCounts = $author->questions()
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');
        logger('borrador',$statusCounts->toArray());
        $kpis = [
            'total' => $author->questions()->count(),
            'borrador' => $statusCounts->get('borrador', 0),
            'en_revision' => $statusCounts->except(['borrador', 'aprobado', 'necesita_correccion', 'rechazado_permanentemente'])->sum(),
            'aprobadas' => $statusCounts->get('aprobado', 0),
        ];

        // Feedback para la Mejora (Top 5 Criterios con Desacuerdo)
        $topDisagreeingCriteria = ValidationDisagreement::whereHas('question', function ($query) use ($author) {
                $query->where('author_id', $author->id);
            })
            ->select('criterion_id', DB::raw('count(*) as total'))
            ->groupBy('criterion_id')
            ->orderByDesc('total')
            ->with('criterion')
            ->take(5)
            ->get();
            
        // Historial Personal (Preguntas que requieren acción)
        $actionableQuestions = $author->questions()
            ->whereIn('status', ['necesita_correccion', 'rechazado_permanentemente'])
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


}