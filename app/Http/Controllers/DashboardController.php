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
     * Muestra el dashboard de la aplicación, preparando los datos
     * específicos para el rol del usuario autenticado.
     */
    public function __invoke(Request $request)
    {

        /** @var User $user */

        $role = Auth::user()->role;

        if ($role === 'validador') {
            return view('livewire.validator-dashboard');
        }

        if ($role === 'jefe_carrera') {
            // Asumiendo que tienes una ruta con este nombre para el dashboard de Jefe de Carrera
            return redirect()->route('career-dashboard.index');
        }

        // --- INICIO DE LA SOLUCIÓN ---
        // Comentamos la línea original
        switch ($role) {
            case 'autor':
                $viewData = $this->getAuthorDashboardData();
                break;
            case 'administrador':
                $viewData = $this->getAdministradorDashboardData();
                break;
        }

        return view('dashboard', $viewData);
       // return view('dashboard');

        // Redirigimos a la ruta 'questions.index' (/questions)
        // para que la URL sea la que el usuario desea ver.
        //return redirect()->route('questions.index');
        // --- FIN DE LA SOLUCIÓN ---
    }



    public function __invoke1(Request $request): View
    {
        /** @var \App\Models\User|null $user */

        $user = Auth::user();
        logger("Usuario". $user->id ."". $user->name ."");
        $viewData = [];

        
        // --- INICIALIZACIÓN EXPLÍCITA DE VARIABLES ---
        // Inicializamos todas las posibles variables de datos como null.
        // Esto garantiza que siempre existirán cuando se pasen a la vista.
        $userData = [];
        $validadorData = null;
        $adminData = null;

        // --- LÓGICA DE ASIGNACIÓN DE DATOS BASADA EN ROLES ---
        /*switch ($user->role) {

        if (!$user) {
            abort(403, 'Unauthorized.');
        }
        logger()->info('Dashboard User Role: ', ['role' => $user->role]);
        // Preparamos los datos según el rol del usuario
        switch ($user->role) {

            case 'autor':
                $viewData = $this->getAuthorDashboardData();
                break;
            case 'validador':
                // Para el validador, el dashboard principal es la lista de validaciones.
                // Podríamos pasar datos aquí o simplemente dejar que el componente Livewire se encargue.
                $viewData = $this->getDataForValidador($user);
                break;
            case 'administrador':
                $viewData = $this->getAdministradorDashboardData();
                break;
            // (casos para 'jefe_carrera', 'tecnico', etc. irían aquí)
        }*/
        
        // Si el usuario es 'autor' o 'administrador', preparamos los datos del autor.
        if (in_array($user->role, ['autor', 'administrador'])) {
            $userData = $this->getDataForAutor($user);
        }
        logger()->info('Dashboard View Data: ' . $viewData[0]);

        // Si el usuario es 'validador' o 'administrador', preparamos los datos del validador.
        if (in_array($user->role, ['validador', 'administrador'])) {
            $userData = $this->getDataForValidador($user);
        }
        
        // Si el usuario es 'administrador', preparamos los datos globales de administración.
        if ($user->role === 'administrador') {
            $userData = $this->getDataForAdministrador($user);
        }
        if (is_string($userData)) {
            logger('data. '.$userData);   
        }
        if (is_array($userData)) {
            $viewData = $userData;            
            logger('data. '.print_r($userData,true));   
            //logger('data',print_r($userData, true));
        }

        // --- ENVÍO DE DATOS A LA VISTA ---
        // Usamos el método compact() o un array asociativo para pasar
        // todas las variables a la vista. Ahora, aunque una sea null,
        // la variable existirá en el contexto de la vista.
        return view('dashboard', [
            'userData' => $userData,
            'validadorData' => $validadorData,
            'adminData' => $adminData,
        ]);
    }
    /**
     * Obtiene los datos para el dashboard del rol "Autor".
     */

    private function getDataForAutor(User $user): array{
        $datas = [];
    }

    private function getAuthorDashboardData(): array

    {
        /** @var \App\Models\User|null $user */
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
        $statusCounts = $user->questions()
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        // Feedback para la Mejora (Top 5 Criterios con Desacuerdo)
        $topDisagreeingCriteria = ValidationDisagreement::whereHas('question', function ($query) use ($user) {
                $query->where('author_id', $user->id);
            });


        $kpis = [
            'total' => $user->questions()->count(),
            'borrador' => $statusCounts->get('borrador', 0),
            'en_revision' => $statusCounts->except(['borrador', 'aprobado', 'necesita_correccion', 'rechazado_permanentemente'])->sum(),
            'aprobadas' => $statusCounts->get('aprobado', 0),
        ];

        // Feedback para la Mejora (Top 5 Criterios con Desacuerdo)
        $topDisagreeingCriteria = ValidationDisagreement::whereHas('question', function ($query) use ($user) {
            $query->where('author_id', $user->id);
        })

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

        return [
            'kpis' => $kpis,
            'statusDistribution' => $statusCounts,
            'topDisagreeingCriteria' => $topDisagreeingCriteria,
            'actionableQuestions' => $actionableQuestions,
        ];
    }


    /**
     * Recopila todos los datos y métricas para el panel de rendimiento del autor.
     */
    private function getAdministradorDashboardData(): array
    {
        /** @var \App\Models\User|null $user */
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
            'total' => Question::count(),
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
//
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
     * Obtiene los datos para el dashboard del rol "Validador".
     */
    private function getDataForValidador(User $user): array
    {
        $statusCounts= Question::where('status','=', 'revisado_por_ai')->count();
        $topDisagreeingCriteria = '';
        $actionableQuestions = '';
       // dd( Question::where('status','=', 'borrador')->latest()->take(10)->get());
        return [
            'pending_validation' => Question::all()->count(),
            'questions' =>  Question::all()->count(),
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
    
    /**
     * Obtiene los datos para el dashboard del rol "Administrador".
     */
    private function getDataForAdministrador(User $user): array
    {
        $statusCounts= Question::where('status','=', 'revisado_por_ai',true)->get();
        $topDisagreeingCriteria = '';
        $actionableQuestions = '';
        return [
            'pending_validation' => Question::all()->latest()->take(10)->get(),
            'questions' =>  Question::all()->latest()->get(),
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