<x-app-layout>

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Panel de Control User:
        </h2>
    </x-slot>

    <div class="py-8">

        <div
            class="mx-auto"
            style="
                width:80%;
                max-width:none;
            "
        >

            {{-- ============================================================
                 NOTIFICACIONES FLASH
            ============================================================= --}}

            @if(session('status'))
                <div
                    class="mb-6 border-l-4 p-4 rounded-md shadow-sm"
                    style="
                        background:#EEF8F2;
                        border-color:#2E7D5A;
                        color:#2E7D5A;
                    "
                    role="alert"
                >
                    <p class="font-bold">Éxito</p>
                    <p>{{ session('status') }}</p>
                </div>
            @endif

            @if(session('error'))
                <div
                    class="mb-6 border-l-4 p-4 rounded-md shadow-sm"
                    style="
                        background:#FFF0EF;
                        border-color:#B84236;
                        color:#B84236;
                    "
                    role="alert"
                >
                    <p class="font-bold">Error</p>
                    <p>{{ session('error') }}</p>
                </div>
            @endif


            {{-- ==========================================================
                 VISTA PARA EL ROL AUTOR
            ========================================================== --}}

            @if(auth()->user()->role === 'autor')

                <div class="space-y-6">

                    {{-- ==================================================
                         FILA PRINCIPAL AUTOR
                         KPIs A LA IZQUIERDA / PASTEL A LA DERECHA
                    =================================================== --}}

                    <div class="author-dashboard-grid">

                        @php
                            $authorLabels = \App\Http\Controllers\QuestionController::QUESTION_STATUSES;
                            $authorCounts = collect($viewData['statusDistribution'] ?? []);
                            $authorColors = [
                                    'borrador' => '#1F4269', 'error_validacion_ai' => '#B42332',
                                    'aprobado' => '#2E7D5A', 'en_revision_humana' => '#D8922E',
                                    'en_validacion_ai' => '#397CB2', 'revisado_por_ai' => '#247C80',
                                    'necesita_correccion' => '#A45522', 'fallo_comparativo' => '#833E67',
                                    'en_validacion_comparativa' => '#6956A2', 'revisado_comparativo' => '#57755A',
                                    'rechazado' => '#71372E', 'rechazado_permanentemente' => '#492834',
                                    'activo' => '#126858', 'pendiente_de_revision' => '#5C6B82',
                                ];
                        @endphp
                        <nav class="author-kpi-stack" aria-label="Mis preguntas por estado">
                            <a class="dashboard-kpi-card author-kpi-card author-total" href="{{ route('questions.index') }}">
                                <span class="dashboard-kpi-number">{{ (int) $authorCounts->sum() }}</span>
                                <span class="dashboard-kpi-label">Total creadas</span>
                            </a>
                            @foreach($authorLabels as $status => $label)
                                <a class="dashboard-kpi-card author-kpi-card"
                                   href="{{ route('questions.index', ['filter_status' => $status]) }}"
                                   style="--status-color: {{ $authorColors[$status] ?? '#607589' }}">
                                    <span class="dashboard-kpi-number">{{ (int) $authorCounts->get($status, 0) }}</span>
                                    <span class="dashboard-kpi-label">{{ $label }}</span>
                                </a>
                            @endforeach
                        </nav>

                        {{-- PASTEL ESTADOS --}}

                        <section class="dashboard-panel author-chart-panel">

                            <div class="dashboard-panel-header">

                                <div>
                                    <h3 class="dashboard-panel-title">
                                        Distribución por Estado
                                    </h3>

                                    <p class="dashboard-panel-subtitle">
                                        Selecciona un segmento o un estado para ver tus preguntas.
                                    </p>
                                </div>

                            </div>

                            @if(count($viewData['statusDistribution'] ?? []))
                                <div class="author-chart-wrapper">
                                    <canvas id="authorStatusPieChart" aria-hidden="true"></canvas>
                                </div>
                                <nav class="author-status-links" aria-label="Leyenda del gráfico">
                                    @foreach($viewData['statusDistribution'] as $status => $total)
                                        <a href="{{ route('questions.index', ['filter_status' => $status]) }}"
                                           data-label="{{ $authorLabels[$status] ?? ucfirst(str_replace('_', ' ', $status)) }}"
                                           data-total="{{ (int) $total }}"
                                           style="--status-color: {{ $authorColors[$status] ?? '#607589' }}">
                                            {{ $authorLabels[$status] ?? ucfirst(str_replace('_', ' ', $status)) }}
                                            <strong>{{ (int) $total }}</strong>
                                        </a>
                                    @endforeach
                                </nav>
                            @else
                                <p>Aún no has creado preguntas.</p>
                            @endif

                        </section>

                    </div>


                    {{-- ==================================================
                         MIS 5 CRITERIOS A MEJORAR
                    =================================================== --}}

                    <section class="dashboard-panel">

                        <div class="dashboard-panel-header">

                            <div>
                                <h3 class="dashboard-panel-title">
                                    Mis 5 Criterios a Mejorar
                                </h3>

                                <p class="dashboard-panel-subtitle">
                                    Criterios con mayor frecuencia de respuestas
                                    «No» o «Adecuar».
                                </p>
                            </div>

                        </div>


                        <div class="divide-y divide-gray-100">

                            @forelse($viewData['topDisagreeingCriteria'] ?? [] as $item)

                                <div class="py-3 flex justify-between gap-4 items-start">

                                    <div class="min-w-0">

                                        <span
                                            class="inline-flex rounded-md px-2 py-0.5 text-sm font-bold uppercase"
                                            style="
                                                background:#EEF8F2;
                                                color:#2E7D5A;
                                            "
                                        >
                                            {{ $item->category ?? 'Criterio' }}
                                        </span>

                                        <p class="mt-1 text-base text-gray-700 leading-5">
                                            {{ $item->text }}
                                        </p>

                                    </div>


                                    <span
                                        class="shrink-0 rounded-full px-3 py-1 text-sm font-bold"
                                        style="
                                            background:#EEF4FA;
                                            color:#1F4269;
                                        "
                                    >
                                        {{ $item->total }} veces
                                    </span>

                                </div>

                            @empty

                                <p class="py-4 text-gray-500 italic">
                                    No hay criterios de mejora registrados todavía.
                                </p>

                            @endforelse

                        </div>

                    </section>


                    {{-- ==================================================
                         PREGUNTAS QUE REQUIEREN TU ATENCIÓN
                    =================================================== --}}

                    <section class="dashboard-panel">

                        <div class="dashboard-panel-header">

                            <div>
                                <h3 class="dashboard-panel-title">
                                    Preguntas que Requieren tu Atención
                                </h3>

                                <p class="dashboard-panel-subtitle">
                                    Reactivos con observaciones, errores o correcciones pendientes.
                                </p>
                            </div>

                        </div>


                        <div class="divide-y divide-gray-100">

                            @forelse($viewData['actionableQuestions'] ?? [] as $question)

                                <div
                                    class="
                                        py-3
                                        flex
                                        flex-col
                                        sm:flex-row
                                        sm:justify-between
                                        sm:items-center
                                        gap-3
                                    "
                                >

                                    <div class="min-w-0">

                                        <p
                                            class="
                                                font-mono
                                                text-sm
                                                font-bold
                                                whitespace-nowrap
                                            "
                                            style="color:#1F4269;"
                                        >
                                            {{ $question->code }}
                                        </p>

                                        <p class="mt-1 text-sm text-gray-500 leading-5">
                                            {{
                                                $question->revision_feedback
                                                ?: match($question->status) {
                                                    'error_validacion_ai' =>
                                                        'La validación de IA presentó un error.',
                                                    'fallo_comparativo' =>
                                                        'La validación comparativa requiere revisión.',
                                                    'rechazado_permanentemente' =>
                                                        'La pregunta fue rechazada permanentemente.',
                                                    default =>
                                                        'La pregunta requiere correcciones.'
                                                }
                                            }}
                                        </p>

                                    </div>


                                    <div class="shrink-0">

                                        @can('update', $question)

                                            <a
                                                href="{{ route('questions.edit', $question) }}"
                                                class="dashboard-action-button dashboard-action-brown"
                                            >
                                                Corregir
                                            </a>

                                        @else

                                            <a
                                                href="{{ route('questions.show', $question) }}"
                                                class="dashboard-action-button dashboard-action-blue"
                                            >
                                                Ver detalle
                                            </a>

                                        @endcan

                                    </div>

                                </div>

                            @empty

                                <p class="py-4 text-gray-500 italic">
                                    No tienes preguntas pendientes de corrección.
                                </p>

                            @endforelse

                        </div>

                    </section>

                </div>


            {{-- ==========================================================
                 VISTA PARA EL ROL VALIDADOR
            ========================================================== --}}

            @elseif(auth()->user()->role === 'validador')

                <div
                    class="
                        bg-white
                        overflow-hidden
                        shadow-sm
                        rounded-xl
                        p-6
                        md:p-8
                    "
                >

                    <div class="mb-7">

                        <h1
                            class="text-2xl font-medium"
                            style="color:#1F4269;"
                        >
                            Hola, {{ Auth::user()->name }}
                        </h1>

                        <p class="mt-2 text-gray-600">
                            Tu rol es:
                            <span class="font-bold">
                                Validador
                            </span>.
                            Selecciona una acción:
                        </p>

                    </div>


                    {{-- =================================================
                         BLOQUE 1: PREGUNTAS
                         KPIs A LA IZQUIERDA / PASTEL AL FRENTE
                    ================================================== --}}

                    <div class="validator-dashboard-row">

                        <section class="validator-kpi-panel">

                            <div class="validator-kpi-heading">

                                <div>
                                    <h2
                                        class="validator-section-label"
                                        style="color:#1F4269;"
                                    >
                                        Gestión de Contenido
                                    </h2>

                                    <h3 class="validator-action-title">
                                        Revisión de Preguntas
                                    </h3>

                                    <p class="validator-action-description">
                                        Accede a la cola de preguntas para la revisión humana final.
                                    </p>
                                </div>

                                <a
                                    href="{{ route('validations.index') }}"
                                    class="validator-action-link"
                                >
                                    Ver Preguntas a Validar →
                                </a>

                            </div>


                            <div class="validator-kpi-grid">

                                <a href="{{ route('dashboard.validator.questions', 'pending_to_validate') }}" class="validator-mini-kpi validator-mini-kpi-wide validator-mini-kpi-pending"
                                    title="Abrir preguntas pendientes de validación"
                                >
                                    <strong style="color:#D8922E;">
                                        {{
                                            $viewData['validatorQuestionStats']['pending_to_validate']
                                            ?? 0
                                        }}
                                    </strong>
                                    <span>Preguntas a validar</span>
                                </a>

                                <a href="{{ route('dashboard.validator.questions', 'total_reviewed') }}" class="validator-mini-kpi">
                                    <strong>
                                        {{
                                            $viewData['validatorQuestionStats']['total_reviewed']
                                            ?? 0
                                        }}
                                    </strong>
                                    <span>Revisadas</span>
                                </a>

                                <a href="{{ route('dashboard.validator.questions', 'approved') }}" class="validator-mini-kpi">
                                    <strong style="color:#2E7D5A;">
                                        {{
                                            $viewData['validatorQuestionStats']['approved']
                                            ?? 0
                                        }}
                                    </strong>
                                    <span>Aprobadas</span>
                                </a>

                                <a href="{{ route('dashboard.validator.questions', 'rejected') }}" class="validator-mini-kpi">
                                    <strong style="color:#B84236;">
                                        {{
                                            $viewData['validatorQuestionStats']['rejected']
                                            ?? 0
                                        }}
                                    </strong>
                                    <span>Rechazadas</span>
                                </a>

                                <a href="{{ route('dashboard.validator.questions', 'to_improve') }}" class="validator-mini-kpi">
                                    <strong style="color:#6F4E37;">
                                        {{
                                            $viewData['validatorQuestionStats']['to_improve']
                                            ?? 0
                                        }}
                                    </strong>
                                    <span>A mejorar</span>
                                </a>

                            </div>

                        </section>


                        <section class="validator-chart-card validator-chart-facing">

                            <div class="validator-chart-header">

                                <div>
                                    <h3 class="validator-chart-title">
                                        Distribución de Preguntas Revisadas
                                    </h3>

                                    <p class="validator-chart-subtitle">
                                        Resultado de los reactivos que has revisado.
                                    </p>
                                </div>

                            </div>


                            <div class="validator-chart-layout">

                                <div class="validator-chart-canvas">
                                    <canvas id="validatorQuestionsChart"></canvas>
                                </div>


                                <div class="validator-chart-legend">

                                    <a href="{{ route('dashboard.validator.questions', 'pending_to_validate') }}" class="validator-stat-line">
                                        <span class="legend-dot legend-amber"></span>
                                        <span>Preguntas a validar</span>
                                        <strong>
                                            {{
                                                $viewData['validatorQuestionStats']['pending_to_validate']
                                                ?? 0
                                            }}
                                        </strong>
                                    </a>

                                    <a href="{{ route('dashboard.validator.questions', 'approved') }}" class="validator-stat-line">
                                        <span class="legend-dot legend-green"></span>
                                        <span>Aprobadas</span>
                                        <strong>
                                            {{
                                                $viewData['validatorQuestionStats']['approved']
                                                ?? 0
                                            }}
                                        </strong>
                                    </a>

                                    <a href="{{ route('dashboard.validator.questions', 'rejected') }}" class="validator-stat-line">
                                        <span class="legend-dot legend-red"></span>
                                        <span>Rechazadas</span>
                                        <strong>
                                            {{
                                                $viewData['validatorQuestionStats']['rejected']
                                                ?? 0
                                            }}
                                        </strong>
                                    </a>

                                    <a href="{{ route('dashboard.validator.questions', 'to_improve') }}" class="validator-stat-line">
                                        <span class="legend-dot legend-brown"></span>
                                        <span>A mejorar</span>
                                        <strong>
                                            {{
                                                $viewData['validatorQuestionStats']['to_improve']
                                                ?? 0
                                            }}
                                        </strong>
                                    </a>

                                    <a href="{{ route('dashboard.validator.questions', 'other_reviewed') }}" class="validator-stat-line">
                                        <span class="legend-dot legend-blue"></span>
                                        <span>Otras revisadas</span>
                                        <strong>
                                            {{
                                                $viewData['validatorQuestionStats']['other_reviewed']
                                                ?? 0
                                            }}
                                        </strong>
                                    </a>

                                </div>

                            </div>

                        </section>

                    </div>


                    {{-- =================================================
                         BLOQUE 2: PROMPTS
                         KPIs A LA IZQUIERDA / PASTEL AL FRENTE
                    ================================================== --}}

                    <div class="validator-dashboard-row mt-8">

                        <section class="validator-kpi-panel">

                            <div class="validator-kpi-heading">

                                <div>
                                    <h2
                                        class="validator-section-label"
                                        style="color:#6F4E37;"
                                    >
                                        Ingeniería de Prompts
                                    </h2>

                                    <h3 class="validator-action-title">
                                        Proponer Prompts
                                    </h3>

                                    <p class="validator-action-description">
                                        Crea y solicita la revisión de nuevos prompts para el sistema.
                                    </p>
                                </div>

                                <div class="text-right">
                                    <a
                                        href="{{ route('prompts.propose') }}"
                                        class="validator-action-link block"
                                        style="color:#6F4E37;"
                                    >
                                        Proponer un Prompt →
                                    </a>

                                    <a
                                        href="{{ route('prompts.mine.index') }}"
                                        class="validator-action-link block mt-2"
                                        style="color:#6F4E37;"
                                    >
                                        Gestionar mis Prompts →
                                    </a>
                                </div>

                            </div>


                            <div class="validator-kpi-grid">

                                <a href="{{ route('prompts.mine.index', ['filter' => 'total_submitted']) }}" class="validator-mini-kpi">
                                    <strong>
                                        {{
                                            $viewData['validatorPromptStats']['total_submitted']
                                            ?? 0
                                        }}
                                    </strong>
                                    <span>Entregados</span>
                                </a>

                                <a href="{{ route('prompts.mine.index', ['filter' => 'approved']) }}" class="validator-mini-kpi">
                                    <strong style="color:#2E7D5A;">
                                        {{
                                            $viewData['validatorPromptStats']['approved']
                                            ?? 0
                                        }}
                                    </strong>
                                    <span>Aprobados</span>
                                </a>

                                <a href="{{ route('prompts.mine.index', ['filter' => 'rejected']) }}" class="validator-mini-kpi">
                                    <strong style="color:#B84236;">
                                        {{
                                            $viewData['validatorPromptStats']['rejected']
                                            ?? 0
                                        }}
                                    </strong>
                                    <span>Rechazados</span>
                                </a>

                                <a href="{{ route('prompts.mine.index', ['filter' => 'to_improve']) }}" class="validator-mini-kpi">
                                    <strong style="color:#6F4E37;">
                                        {{
                                            $viewData['validatorPromptStats']['to_improve']
                                            ?? 0
                                        }}
                                    </strong>
                                    <span>A mejorar</span>
                                </a>

                            </div>

                        </section>


                        <section class="validator-chart-card validator-chart-facing">

                            <div class="validator-chart-header">

                                <div>
                                    <h3 class="validator-chart-title">
                                        Distribución de Prompts
                                    </h3>

                                    <p class="validator-chart-subtitle">
                                        Estado de tus propuestas de prompts.
                                    </p>
                                </div>

                            </div>


                            <div class="validator-chart-layout">

                                <div class="validator-chart-canvas">
                                    <canvas id="validatorPromptsChart"></canvas>
                                </div>


                                <div class="validator-chart-legend">

                                    <a href="{{ route('prompts.mine.index', ['filter' => 'approved']) }}" class="validator-stat-line">
                                        <span class="legend-dot legend-green"></span>
                                        <span>Aprobados</span>
                                        <strong>
                                            {{
                                                $viewData['validatorPromptStats']['approved']
                                                ?? 0
                                            }}
                                        </strong>
                                    </a>

                                    <a href="{{ route('prompts.mine.index', ['filter' => 'rejected']) }}" class="validator-stat-line">
                                        <span class="legend-dot legend-red"></span>
                                        <span>Rechazados</span>
                                        <strong>
                                            {{
                                                $viewData['validatorPromptStats']['rejected']
                                                ?? 0
                                            }}
                                        </strong>
                                    </a>

                                    <a href="{{ route('prompts.mine.index', ['filter' => 'to_improve']) }}" class="validator-stat-line">
                                        <span class="legend-dot legend-brown"></span>
                                        <span>A mejorar</span>
                                        <strong>
                                            {{
                                                $viewData['validatorPromptStats']['to_improve']
                                                ?? 0
                                            }}
                                        </strong>
                                    </a>

                                    <a href="{{ route('prompts.mine.index', ['filter' => 'pending']) }}" class="validator-stat-line">
                                        <span class="legend-dot legend-blue"></span>
                                        <span>En revisión</span>
                                        <strong>
                                            {{
                                                $viewData['validatorPromptStats']['pending']
                                                ?? 0
                                            }}
                                        </strong>
                                    </a>

                                    <a href="{{ route('prompts.mine.index', ['filter' => 'failed']) }}" class="validator-stat-line">
                                        <span class="legend-dot legend-gray"></span>
                                        <span>Fallo técnico</span>
                                        <strong>
                                            {{
                                                $viewData['validatorPromptStats']['failed']
                                                ?? 0
                                            }}
                                        </strong>
                                    </a>

                                </div>

                            </div>

                        </section>

                    </div>

                </div>


            @else

                <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-6 md:p-8">

                    <h1 class="text-2xl font-medium text-gray-900">
                        Hola, {{ Auth::user()->name }}
                    </h1>

                    <p class="mt-2 text-gray-600">
                        Tu rol es:
                        <span class="font-bold">
                            {{ ucfirst(auth()->user()->role) }}
                        </span>.
                        Selecciona una acción:
                    </p>


                    <div class="space-y-10 mt-8">

                        <!-- SECCIÓN: GESTIÓN DE CONTENIDO -->
                        <section class="bg-blue-50 p-6 rounded-lg shadow-inner">

                            <h2 class="text-sm font-bold uppercase text-blue-500 tracking-wider mb-4">
                                Gestión de Contenido
                            </h2>

                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">

                                @if(in_array(auth()->user()->role, ['autor', 'administrador']))

                                    <div class="bg-white p-4 rounded-lg border border-blue-200 shadow hover:shadow-md transition-shadow duration-300">

                                        <h3 class="font-bold text-lg text-blue-900">
                                            Gestionar Preguntas
                                        </h3>

                                        <p class="text-base text-blue-800 mt-1">
                                            Crea, edita y envía tus reactivos a validación.
                                        </p>

                                        <div class="mt-4 pt-3 border-t border-blue-100">

                                            <a
                                                href="{{ route('questions.index') }}"
                                                class="font-semibold text-blue-600 hover:text-blue-800 text-base"
                                            >
                                                Ir a Mis Preguntas &rarr;
                                            </a>

                                        </div>

                                    </div>

                                @endif


                                @if(in_array(auth()->user()->role, ['validador', 'administrador']))

                                    <div class="bg-white p-4 rounded-lg border border-blue-200 shadow hover:shadow-md transition-shadow duration-300">

                                        <h3 class="font-bold text-lg text-blue-900">
                                            Revisión de Preguntas
                                        </h3>

                                        <p class="text-base text-blue-800 mt-1">
                                            Accede a la cola de preguntas para la revisión humana final.
                                        </p>

                                        <div class="mt-4 pt-3 border-t border-blue-100">

                                            <a
                                                href="{{ route('validations.index') }}"
                                                class="font-semibold text-blue-600 hover:text-blue-800 text-base"
                                            >
                                                Ver Preguntas a Validar &rarr;
                                            </a>

                                        </div>

                                    </div>

                                @endif


                                @if(in_array(auth()->user()->role, ['autor', 'administrador']))

                                    <div class="bg-white p-4 rounded-lg border border-blue-200 shadow hover:shadow-md transition-shadow duration-300">

                                        <h3 class="font-bold text-lg text-blue-900">
                                            Carga Masiva de Preguntas
                                        </h3>

                                        <p class="text-base text-blue-800 mt-1">
                                            Sube un conjunto de reactivos desde un archivo CSV.
                                        </p>

                                        <div class="mt-4 pt-3 border-t border-blue-100">

                                            <a
                                                href="{{ route('questions-upload.create') }}"
                                                class="font-semibold text-blue-600 hover:text-blue-800 text-base"
                                            >
                                                Cargar Preguntas &rarr;
                                            </a>

                                        </div>

                                    </div>

                                @endif

                            </div>

                        </section>


                        <!-- SECCIÓN: INGENIERÍA DE PROMPTS -->
                        <section class="bg-teal-50 p-6 rounded-lg shadow-inner">

                            <h2 class="text-sm font-bold uppercase text-teal-500 tracking-wider mb-4">
                                Ingeniería de Prompts
                            </h2>

                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">

                                <div class="bg-white p-4 rounded-lg border border-teal-200 shadow hover:shadow-md transition-shadow duration-300">

                                    <h3 class="font-bold text-lg text-teal-900">
                                        Proponer Prompts
                                    </h3>

                                    <p class="text-base text-teal-800 mt-1">
                                        Crea y solicita la revisión de nuevos prompts para el sistema.
                                    </p>

                                    <div class="mt-4 pt-3 border-t border-teal-100">

                                        <a
                                            href="{{ route('prompts.propose') }}"
                                            class="font-semibold text-teal-600 hover:text-teal-800 text-base"
                                        >
                                            Proponer un Prompt &rarr;
                                        </a>

                                    </div>

                                </div>


                                @if(auth()->user()->role === 'administrador')

                                    <div class="bg-white p-4 rounded-lg border border-teal-200 shadow hover:shadow-md transition-shadow duration-300">

                                        <h3 class="font-bold text-lg text-teal-900">
                                            Administrar Prompts
                                        </h3>

                                        <p class="text-base text-teal-800 mt-1">
                                            Revisa, aprueba y gestiona los prompts del sistema.
                                        </p>

                                        <div class="mt-4 pt-3 border-t border-teal-100">

                                            <a
                                                href="{{ route('admin.prompts.index') }}"
                                                class="font-semibold text-teal-600 hover:text-teal-800 text-base"
                                            >
                                                Administrar Prompts &rarr;
                                            </a>

                                        </div>

                                    </div>

                                @endif

                            </div>

                        </section>


                        <!-- SECCIÓN: ADMINISTRACIÓN DEL SISTEMA -->
                        @if(auth()->user()->role === 'administrador')

                            <section class="bg-gray-100 p-6 rounded-lg shadow-inner">

                                <h2 class="text-sm font-bold uppercase text-gray-500 tracking-wider mb-4">
                                    Administración del Sistema
                                </h2>

                                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">

                                    <div class="bg-white p-4 rounded-lg border border-gray-200 shadow hover:shadow-md transition-shadow duration-300">

                                        <h3 class="font-bold text-lg text-gray-900">
                                            Gestionar Usuarios
                                        </h3>

                                        <p class="text-base text-gray-700 mt-1">
                                            Gestiona los roles y permisos de las cuentas.
                                        </p>

                                        <div class="mt-4 pt-3 border-t border-gray-200">

                                            <a
                                                href="{{ route('admin.users.index') }}"
                                                class="font-semibold text-gray-600 hover:text-gray-800 text-base"
                                            >
                                                Gestionar Usuarios &rarr;
                                            </a>

                                        </div>

                                    </div>


                                    <div class="bg-white p-4 rounded-lg border border-gray-200 shadow hover:shadow-md transition-shadow duration-300">

                                        <h3 class="font-bold text-lg text-gray-900">
                                            Gestionar Carreras
                                        </h3>

                                        <p class="text-base text-gray-700 mt-1">
                                            Define y administra los programas académicos.
                                        </p>

                                        <div class="mt-4 pt-3 border-t border-gray-200">

                                            <a
                                                href="{{ route('admin.careers.index') }}"
                                                class="font-semibold text-gray-600 hover:text-gray-800 text-base"
                                            >
                                                Gestionar Carreras &rarr;
                                            </a>

                                        </div>

                                    </div>


                                    <div class="bg-white p-4 rounded-lg border border-gray-200 shadow hover:shadow-md transition-shadow duration-300">

                                        <h3 class="font-bold text-lg text-gray-900">
                                            Cargar Criterios
                                        </h3>

                                        <p class="text-base text-gray-700 mt-1">
                                            Añade o actualiza en masa los criterios de validación.
                                        </p>

                                        <div class="mt-4 pt-3 border-t border-gray-200">

                                            <a
                                                href="{{ route('admin.criteria-upload.create') }}"
                                                class="font-semibold text-gray-600 hover:text-gray-800 text-base"
                                            >
                                                Cargar Criterios &rarr;
                                            </a>

                                        </div>

                                    </div>


                                    <div class="bg-white p-4 rounded-lg border border-gray-200 shadow hover:shadow-md transition-shadow duration-300">

                                        <h3 class="font-bold text-lg text-gray-900">
                                            Analíticas
                                        </h3>

                                        <p class="text-base text-gray-700 mt-1">
                                            Visualiza reportes y métricas de rendimiento.
                                        </p>

                                        <div class="mt-4 pt-3 border-t border-gray-200">

                                            <a
                                                href="{{ route('admin.analytics.index') }}"
                                                class="font-semibold text-gray-600 hover:text-gray-800 text-base"
                                            >
                                                Ver Analíticas &rarr;
                                            </a>

                                        </div>

                                    </div>

                                </div>

                            </section>

                        @endif

                    </div>

                </div>

            @endif

        </div>

    </div>


    {{-- ================================================================
         ESTILOS
    ================================================================= --}}

    <style>

        /*
        |--------------------------------------------------------------------------
        | PALETA
        |--------------------------------------------------------------------------
        |
        | Azul:    #1F4269
        | Marrón:  #6F4E37
        | Verde:   #2E7D5A
        | Ámbar:   #D8922E
        |
        */

        .dashboard-kpi-card {
            display: flex;
            min-height: 118px;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 18px;
            border: 1px solid #DEE5EC;
            border-radius: 12px;
            background: #FFFFFF;
            box-shadow: 0 1px 3px rgba(31, 66, 105, 0.08);
            transition:
                transform 0.15s ease,
                box-shadow 0.15s ease,
                border-color 0.15s ease;
        }

        .dashboard-kpi-card:hover {
            transform: translateY(-2px);
            border-color: #AFC2D5;
            box-shadow: 0 5px 14px rgba(31, 66, 105, 0.12);
        }

        .dashboard-kpi-number {
            color: #1F4269;
            font-size: 2rem;
            font-weight: 700;
            line-height: 1;
        }

        .dashboard-kpi-label {
            margin-top: 9px;
            color: #66717E;
            font-size: 1.0625rem;
            font-weight: 500;
        }

        .dashboard-panel {
            padding: 20px;
            border: 1px solid #DEE5EC;
            border-radius: 12px;
            background: #FFFFFF;
            box-shadow: 0 1px 3px rgba(31, 66, 105, 0.08);
        }

        .dashboard-panel-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 15px;
        }

        .dashboard-panel-title {
            color: #1F4269;
            font-size: 1.25rem;
            font-weight: 700;
        }

        .dashboard-panel-subtitle {
            margin-top: 3px;
            color: #566470;
            font-size: 1rem;
        }

        .chart-wrapper {
            position: relative;
            height: 245px;
        }

        .dashboard-action-button {
            display: inline-flex;
            min-height: 31px;
            align-items: center;
            justify-content: center;
            padding: 6px 12px;
            border-radius: 7px;
            font-size: 1rem;
            font-weight: 700;
        }

        .dashboard-action-blue {
            background: #1F4269;
            color: #FFFFFF;
        }

        .dashboard-action-brown {
            background: #6F4E37;
            color: #FFFFFF;
        }


        /*
        |--------------------------------------------------------------------------
        | DASHBOARD VALIDADOR
        |--------------------------------------------------------------------------
        */

        .validator-dashboard-grid {
            display: grid;
            grid-template-columns:
                minmax(280px, 0.85fr)
                minmax(420px, 1.15fr);
            gap: 24px 42px;
            align-items: stretch;
        }

        .validator-action-section {
            display: flex;
            min-width: 0;
            flex-direction: column;
            justify-content: flex-start;
        }

        .validator-section-label {
            margin-bottom: 12px;
            font-size: 1rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.055em;
        }

        .validator-action-card {
            display: flex;
            min-height: 180px;
            flex: 1;
            flex-direction: column;
            justify-content: center;
            padding: 20px;
            border: 1px solid #D8E0E8;
            border-radius: 11px;
            background: #FFFFFF;
            box-shadow: 0 2px 6px rgba(31, 66, 105, 0.08);
        }

        .validator-action-title {
            color: #142B44;
            font-size: 1.375rem;
            font-weight: 700;
        }

        .validator-action-description {
            margin-top: 8px;
            color: #4F5D6B;
            font-size: 1.0625rem;
            line-height: 1.5;
        }

        .validator-action-footer {
            margin-top: 18px;
            padding-top: 11px;
            border-top: 1px solid #E5E9ED;
        }

        .validator-action-link {
            color: #1F4269;
            font-size: 1.0625rem;
            font-weight: 700;
        }

        .validator-chart-card {
            min-width: 0;
            padding: 18px 20px;
            border: 1px solid #D8E0E8;
            border-radius: 11px;
            background: #FFFFFF;
            box-shadow: 0 2px 6px rgba(31, 66, 105, 0.08);
        }

        .validator-chart-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 10px;
        }

        .validator-chart-title {
            color: #1F4269;
            font-size: 1.25rem;
            font-weight: 700;
        }

        .validator-chart-subtitle {
            margin-top: 3px;
            color: #566470;
            font-size: 1rem;
        }

        .validator-total-pill {
            display: inline-flex;
            flex: 0 0 auto;
            align-items: center;
            justify-content: center;
            padding: 4px 9px;
            border: 1px solid #CBD9E7;
            border-radius: 999px;
            background: #EEF4FA;
            color: #1F4269;
            font-size: 1rem;
            font-weight: 700;
            white-space: nowrap;
        }

        .validator-chart-layout {
            display: grid;
            grid-template-columns: 190px minmax(170px, 1fr);
            gap: 16px;
            align-items: center;
        }

        .validator-chart-canvas {
            position: relative;
            height: 180px;
        }

        .validator-chart-legend {
            display: flex;
            flex-direction: column;
            gap: 9px;
        }

        .validator-stat-line {
            display: grid;
            grid-template-columns: 10px 1fr auto;
            gap: 8px;
            align-items: center;
            color: #58636F;
            font-size: 1rem;
        }

        .validator-stat-line strong {
            color: #1F4269;
            font-size: 1rem;
        }

        .legend-dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
        }

        .legend-amber {
            background: #D8922E;
        }

        .legend-green {
            background: #2E7D5A;
        }

        .legend-red {
            background: #B84236;
        }

        .legend-brown {
            background: #6F4E37;
        }

        .legend-blue {
            background: #1F4269;
        }

        .legend-gray {
            background: #6B7280;
        }


        /*
        |--------------------------------------------------------------------------
        | ESTRUCTURA AUTOR
        |--------------------------------------------------------------------------
        */

        .author-dashboard-grid {
            display: grid;
            grid-template-columns:
                minmax(0, 1.25fr)
                minmax(0, 1fr);
            gap: 22px;
            align-items: stretch;
        }

        .author-kpi-stack {
            display: grid;
            /* 60 % del ancho anterior, descontando los dos espacios de 12 px. */
            grid-template-columns: repeat(3, calc(20% - 4.8px));
            justify-content: space-between;
            align-content: space-between;
            row-gap: 37.5px;
        }

        .author-kpi-card {
            min-height: 81.6px;
            box-sizing: border-box;
            padding: 5px 6px;
            text-align: center;
            border-top: 3px solid var(--status-color, #1F4269);
        }

        .author-kpi-card .dashboard-kpi-number { font-size: 1.625rem; color: var(--status-color, #1F4269); }
        .author-kpi-card .dashboard-kpi-label {
            margin-top: 3px;
            font-size: 1rem;
            line-height: 1.18;
            color: #425468;
            overflow-wrap: anywhere;
        }

        .author-total { background: #1F4269; }
        .author-total .dashboard-kpi-number, .author-total .dashboard-kpi-label { color: white; }

        @media (max-width: 700px) {
            .author-kpi-stack {
                grid-template-columns: repeat(2, calc(30% - 2.4px));
                row-gap: 31.3143px;
            }
            .author-total { grid-column: 1 / -1; width: 60%; justify-self: center; }
        }

        .author-chart-panel {
            min-width: 0;
            min-height: 426px;
            display: flex;
            flex-direction: column;
        }

        .author-status-links {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 4px 16px;
            margin-top: 12px;
        }

        .author-status-links a {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            min-height: 40px;
            color: #1F4269;
        }

        .author-status-links a::before {
            content: "";
            width: 13px;
            height: 13px;
            border-radius: 50%;
            background: var(--status-color);
        }

        .author-status-links a:hover { text-decoration: underline; }
        .author-status-links a:focus-visible, .author-kpi-card:focus-visible {
            outline: 3px solid #397CB2;
            outline-offset: 2px;
        }

        .author-chart-wrapper {
            position: relative;
            flex: 1;
            min-width: 0;
            min-height: 290px;
        }


        /*
        |--------------------------------------------------------------------------
        | ESTRUCTURA VALIDADOR
        |--------------------------------------------------------------------------
        */

        .validator-dashboard-row {
            display: grid;
            grid-template-columns:
                minmax(330px, 0.95fr)
                minmax(420px, 1.05fr);
            gap: 38px;
            align-items: stretch;
        }

        .validator-kpi-panel {
            padding: 20px;
            border: 1px solid #D8E0E8;
            border-radius: 11px;
            background: #FFFFFF;
            box-shadow: 0 2px 6px rgba(31, 66, 105, 0.08);
        }

        .validator-kpi-heading {
            display: flex;
            min-height: 118px;
            flex-direction: column;
            justify-content: space-between;
        }

        .validator-kpi-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
            margin-top: 18px;
        }

        .validator-mini-kpi-wide {
            grid-column: 1 / -1;
        }

        .validator-mini-kpi-pending {
            border-color: #E8C78D;
            background: #FFF9EF;
            text-decoration: none;
        }

        .validator-mini-kpi-pending:hover {
            border-color: #D8922E;
            background: #FFF5E2;
        }

        a.validator-mini-kpi:hover, a.validator-stat-line:hover { text-decoration: underline; }
        a.validator-mini-kpi:focus-visible, a.validator-stat-line:focus-visible { outline: 2px solid #345570; outline-offset: 2px; }

        .validator-mini-kpi {
            display: flex;
            min-height: 74px;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 10px;
            border: 1px solid #E2E8EE;
            border-radius: 9px;
            background: #FAFBFC;
        }

        .validator-mini-kpi strong {
            color: #1F4269;
            font-size: 2rem;
            line-height: 1;
        }

        .validator-mini-kpi span {
            margin-top: 6px;
            color: #697480;
            font-size: 1rem;
            font-weight: 600;
        }

        .validator-chart-facing {
            min-height: 320px;
        }


        @media (max-width: 1100px) {

            .author-dashboard-grid,
            .validator-dashboard-row {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .author-chart-panel {
                min-height: 360px;
            }

            .validator-chart-layout {
                grid-template-columns: minmax(160px, 220px) 1fr;
            }
        }

        @media (max-width: 640px) {
            .validator-chart-layout {
                grid-template-columns: 1fr;
            }

            .validator-chart-canvas {
                height: 210px;
            }
        }

    </style>


    {{-- ================================================================
         CHART.JS
    ================================================================= --}}

    @push('scripts')

        @if(in_array(auth()->user()->role, ['autor', 'validador'], true))

            <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

        @endif


        {{-- ============================================================
             GRÁFICO AUTOR
        ============================================================= --}}

        @if(auth()->user()->role === 'autor')

            <script>

                document.addEventListener(
                    'DOMContentLoaded',
                    function () {

                        const canvas = document.getElementById('authorStatusPieChart');
                        if (!canvas || typeof Chart === 'undefined') return;

                        // La leyenda funciona sin JavaScript y conserva el orden de los segmentos.
                        const links = Array.from(document.querySelectorAll('.author-status-links a'));
                        new Chart(canvas, {
                            type: 'doughnut',
                            data: {
                                labels: links.map(link => link.dataset.label),
                                datasets: [{
                                    data: links.map(link => Number(link.dataset.total)),
                                    backgroundColor: links.map(link => link.style.getPropertyValue('--status-color').trim()),
                                    borderColor: '#FFFFFF',
                                    borderWidth: 2,
                                }],
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                cutout: '58%',
                                plugins: { legend: { display: false } },
                                interaction: { mode: 'nearest', intersect: true },
                                onHover(event, hits) {
                                    canvas.style.cursor = hits.length ? 'pointer' : 'default';
                                },
                                onClick(event, hits) {
                                    if (hits.length) links[hits[0].index].click();
                                },
                            },
                        });
                    }
                );

            </script>

        @endif


        {{-- ============================================================
             GRÁFICOS VALIDADOR
        ============================================================= --}}

        @if(auth()->user()->role === 'validador')

            <script>

                document.addEventListener(
                    'DOMContentLoaded',
                    function () {

                        const questionStats =
                            @json(
                                $viewData['validatorQuestionStats']
                                ?? []
                            );


                        const promptStats =
                            @json(
                                $viewData['validatorPromptStats']
                                ?? []
                            );


                        const commonOptions = {
                            responsive: true,

                            maintainAspectRatio: false,

                            cutout: '62%',

                            plugins: {
                                legend: {
                                    display: false,
                                },

                                tooltip: {
                                    callbacks: {
                                        label: function(context) {
                                            return (
                                                ' '
                                                + context.label
                                                + ': '
                                                + context.raw
                                            );
                                        },
                                    },
                                },
                            },
                        };


                        /*
                        |--------------------------------------------------------------------------
                        | PREGUNTAS
                        |--------------------------------------------------------------------------
                        */

                        const questionsCanvas =
                            document.getElementById(
                                'validatorQuestionsChart'
                            );


                        if (questionsCanvas) {

                            const questionValues = [
                                questionStats.pending_to_validate ?? 0,
                                questionStats.approved ?? 0,
                                questionStats.rejected ?? 0,
                                questionStats.to_improve ?? 0,
                                questionStats.other_reviewed ?? 0,
                            ];


                            new Chart(
                                questionsCanvas,
                                {
                                    type: 'doughnut',

                                    data: {
                                        labels: [
                                            'Preguntas a validar',
                                            'Aprobadas',
                                            'Rechazadas',
                                            'A mejorar',
                                            'Otras revisadas',
                                        ],

                                        datasets: [
                                            {
                                                data: questionValues,

                                                backgroundColor: [
                                                    '#D8922E',
                                                    '#2E7D5A',
                                                    '#B84236',
                                                    '#6F4E37',
                                                    '#1F4269',
                                                ],

                                                borderColor: '#FFFFFF',

                                                borderWidth: 2,
                                            },
                                        ],
                                    },

                                    options: commonOptions,
                                }
                            );

                        }


                        /*
                        |--------------------------------------------------------------------------
                        | PROMPTS
                        |--------------------------------------------------------------------------
                        */

                        const promptsCanvas =
                            document.getElementById(
                                'validatorPromptsChart'
                            );


                        if (promptsCanvas) {

                            const promptValues = [
                                promptStats.approved ?? 0,
                                promptStats.rejected ?? 0,
                                promptStats.to_improve ?? 0,
                                promptStats.pending ?? 0,
                                promptStats.failed ?? 0,
                            ];


                            new Chart(
                                promptsCanvas,
                                {
                                    type: 'doughnut',

                                    data: {
                                        labels: [
                                            'Aprobados',
                                            'Rechazados',
                                            'A mejorar',
                                            'En revisión',
                                            'Fallo técnico',
                                        ],

                                        datasets: [
                                            {
                                                data: promptValues,

                                                backgroundColor: [
                                                    '#2E7D5A',
                                                    '#B84236',
                                                    '#6F4E37',
                                                    '#1F4269',
                                                    '#6B7280',
                                                ],

                                                borderColor: '#FFFFFF',

                                                borderWidth: 2,
                                            },
                                        ],
                                    },

                                    options: commonOptions,
                                }
                            );

                        }

                    }
                );

            </script>

        @endif

    @endpush

</x-app-layout>
