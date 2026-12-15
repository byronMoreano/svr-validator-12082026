<x-app-layout>

    {{-- ================================================================
         DASHBOARD TÉCNICO

         OBJETIVO
         -------
         Supervisión funcional y técnica del sistema.

         El técnico:
         - diagnostica errores;
         - revisa colas y fallos de procesamiento;
         - identifica fallos de IA;
         - utiliza herramientas de saneamiento;
         - NO aprueba ni rechaza preguntas;
         - NO modifica criterios académicos;
         - NO asigna ni reasigna validadores.

         PALETA DE LAS PANTALLAS CULMINADAS
         ----------------------------------
         Azul dominante:      #1F4269
         Marrón secundario:   #6F4E37
         Blanco:              #FFFFFF
         Verde auxiliar:      #2E7D5A
         Ámbar auxiliar:      #D8922E
         Rojo técnico:        #B84236

         ESTRUCTURA
         ----------
         10% margen izquierdo
         80% contenido
         10% margen derecho
    ================================================================= --}}

    <x-slot name="header">

        <div
            style="
                width:80%;
                margin-left:auto;
                margin-right:auto;
                box-sizing:border-box;
            "
        >

            <div
                class="
                    flex
                    flex-wrap
                    items-center
                    justify-between
                    gap-4
                "
            >

                <div>

                    <h2
                        class="text-xl font-bold leading-tight"
                        style="color:#1F4269;"
                    >
                        Panel Técnico
                    </h2>

                    <p class="mt-1 text-base text-gray-500">
                        Diagnóstico, procesamiento y soporte operativo
                        de la plataforma.
                    </p>

                </div>


                <div class="technical-scope-pill">
                    Soporte técnico
                </div>

            </div>

        </div>

    </x-slot>


    <div
        class="min-h-screen py-6"
        style="background:#F7F8FA;"
    >

        <main id="technical-dashboard-container">

            {{-- ========================================================
                 PRESENTACIÓN
            ======================================================== --}}

            <section class="technical-welcome">

                <div>

                    <h1>
                        Hola, {{ $user->name }}
                    </h1>

                    <p>
                        Tu rol es:
                        <strong>Técnico</strong>.
                        Esta vista presenta exclusivamente información
                        operacional y de diagnóstico.
                    </p>

                </div>


                <div class="technical-boundary">

                    <strong>
                        Alcance
                    </strong>

                    <span>
                        Sin decisiones académicas
                    </span>

                </div>

            </section>


            {{-- ========================================================
                 KPIs + PASTEL AL FRENTE
            ======================================================== --}}

            <div class="technical-main-grid">

                {{-- ====================================================
                     KPIs
                ===================================================== --}}

                <section class="technical-panel">

                    <div class="technical-panel-heading">

                        <div>

                            <h2>
                                Estado Operativo
                            </h2>

                            <p>
                                Resumen de incidencias y procesos
                                técnicos activos.
                            </p>

                        </div>

                    </div>


                    <div class="technical-kpi-grid">

                        <a class="technical-kpi technical-kpi-wide" href="{{ route('dashboard.technical.records', ['filter' => 'technical_incidents']) }}">

                            <strong style="color:#B84236;">
                                {{ $kpis['technical_incidents'] }}
                            </strong>

                            <span>
                                Incidencias técnicas
                            </span>

                        </a>


                        <a class="technical-kpi" href="{{ route('dashboard.technical.records', ['filter' => 'questions_with_errors']) }}">

                            <strong style="color:#B84236;">
                                {{ $kpis['questions_with_errors'] }}
                            </strong>

                            <span>
                                Preguntas con error IA
                            </span>

                        </a>


                        <a class="technical-kpi" href="{{ route('dashboard.technical.records', ['filter' => 'questions_processing_ai']) }}">

                            <strong style="color:#D8922E;">
                                {{ $kpis['questions_processing_ai'] }}
                            </strong>

                            <span>
                                Procesando IA
                            </span>

                        </a>


                        <a class="technical-kpi" href="{{ route('dashboard.technical.records', ['filter' => 'queued_jobs']) }}">

                            <strong style="color:#1F4269;">
                                {{ $kpis['queued_jobs'] }}
                            </strong>

                            <span>
                                Jobs pendientes
                            </span>

                        </a>


                        <a class="technical-kpi" href="{{ route('dashboard.technical.records', ['filter' => 'running_jobs']) }}">

                            <strong style="color:#2E7D5A;">
                                {{ $kpis['running_jobs'] }}
                            </strong>

                            <span>
                                Jobs en ejecución
                            </span>

                        </a>


                        <a class="technical-kpi" href="{{ route('dashboard.technical.records', ['filter' => 'failed_jobs']) }}">

                            <strong style="color:#B84236;">
                                {{ $kpis['failed_jobs'] }}
                            </strong>

                            <span>
                                Jobs fallidos
                            </span>

                        </a>


                        <a class="technical-kpi" href="{{ route('dashboard.technical.records', ['filter' => 'validation_failures']) }}">

                            <strong style="color:#6F4E37;">
                                {{ $kpis['validation_failures'] }}
                            </strong>

                            <span>
                                Fallos registrados
                            </span>

                        </a>

                    </div>

                </section>


                {{-- ====================================================
                     DISTRIBUCIÓN DE INCIDENCIAS
                ===================================================== --}}

                <section class="technical-panel technical-chart-panel">

                    <div class="technical-panel-heading">

                        <div>

                            <h2>
                                Distribución de Incidencias
                            </h2>

                            <p>
                                Errores de IA, validación comparativa y
                                situación de la cola.
                            </p>

                        </div>

                    </div>


                    <div class="technical-chart-area">
                        <canvas id="technicalIncidentsChart"></canvas>
                    </div>

                </section>

            </div>


            {{-- ========================================================
                 HERRAMIENTAS + ACTIVIDAD IA
            ======================================================== --}}

            <div class="technical-two-columns">

                {{-- ====================================================
                     HERRAMIENTAS
                ===================================================== --}}

                <section class="technical-panel">

                    <div class="technical-panel-heading">

                        <div>

                            <h2>
                                Herramientas Técnicas
                            </h2>

                            <p>
                                Utilidades permitidas para corregir
                                problemas operativos del contenido.
                            </p>

                        </div>

                    </div>


                    <article class="tool-card">

                        <div class="tool-icon">

                            <svg
                                class="h-5 w-5"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m12 14a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"
                                />
                            </svg>

                        </div>


                        <div class="tool-content">

                            <h3>
                                Text Sanitizer
                            </h3>

                            <p>
                                Limpia caracteres inválidos, normaliza texto
                                y corrige problemas de formato antes de que
                                afecten el procesamiento.
                            </p>


                            <a
                                href="{{ route('tools.text-sanitizer.create') }}"
                                class="technical-button technical-button-blue"
                            >
                                Abrir Text Sanitizer
                            </a>

                        </div>

                    </article>


                    <div class="technical-rule-box">

                        <strong>
                            Límite funcional del rol
                        </strong>

                        <p>
                            El técnico puede resolver problemas de formato,
                            procesamiento y ejecución, pero no determina si
                            una respuesta, distractor o criterio es
                            académicamente correcto.
                        </p>

                    </div>

                </section>


                {{-- ====================================================
                     ACTIVIDAD DE MOTORES IA
                ===================================================== --}}

                <section class="technical-panel">

                    <div class="technical-panel-heading">

                        <div>

                            <h2>
                                Actividad reciente de IA
                            </h2>

                            <p>
                                Actividad registrada por motor. Este bloque
                                no sustituye un health-check del proveedor.
                            </p>

                        </div>

                    </div>


                    <div class="ai-activity-list">

                        @forelse($aiActivity as $engine)

                            <div class="ai-activity-row">

                                <div>

                                    <strong>
                                        {{
                                            strtoupper(
                                                $engine->ai_engine
                                                ?? 'IA'
                                            )
                                        }}
                                    </strong>

                                    <span>
                                        Última actividad:
                                        {{
                                            $engine->last_activity
                                                ? \Carbon\Carbon::parse(
                                                    $engine->last_activity
                                                )->format('d/m/Y H:i')
                                                : 'Sin datos'
                                        }}
                                    </span>

                                </div>


                                <span class="ai-count-pill">
                                    {{ $engine->total }}
                                    validaciones
                                </span>

                            </div>

                        @empty

                            <div class="empty-state">
                                No existe actividad de motores IA registrada.
                            </div>

                        @endforelse

                    </div>

                </section>

            </div>


            {{-- ========================================================
                 INCIDENCIAS DE PREGUNTAS
            ======================================================== --}}

            <section class="technical-panel">

                <div class="technical-panel-heading">

                    <div>

                        <h2>
                            Reactivos con Incidencias Técnicas
                        </h2>

                        <p>
                            Se muestran únicamente código, estado y fecha.
                            No se expone el contenido académico del reactivo.
                        </p>

                    </div>

                </div>


                <div class="technical-table-wrapper">

                    <table class="technical-table">

                        <thead>

                            <tr>

                                <th>
                                    Código
                                </th>

                                <th>
                                    Estado técnico
                                </th>

                                <th>
                                    Carrera ID
                                </th>

                                <th>
                                    Última actualización
                                </th>

                            </tr>

                        </thead>


                        <tbody>

                            @forelse($recentQuestionIncidents as $question)

                                <tr>

                                    <td>

                                        <span class="technical-code">
                                            {{ $question->code }}
                                        </span>

                                    </td>


                                    <td>

                                        <span class="technical-status-error">
                                            {{
                                                ucfirst(
                                                    str_replace(
                                                        '_',
                                                        ' ',
                                                        $question->status
                                                    )
                                                )
                                            }}
                                        </span>

                                    </td>


                                    <td>
                                        {{ $question->career_id ?? 'N/A' }}
                                    </td>


                                    <td class="technical-date">
                                        {{
                                            $question->updated_at
                                                ? $question
                                                    ->updated_at
                                                    ->format('d/m/Y H:i')
                                                : 'N/A'
                                        }}
                                    </td>

                                </tr>

                            @empty

                                <tr>

                                    <td
                                        colspan="4"
                                        class="empty-table-cell"
                                    >
                                        No existen reactivos con incidencias
                                        técnicas registradas.
                                    </td>

                                </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>

            </section>


            {{-- ========================================================
                 FAILURE REASON
            ======================================================== --}}

            <section class="technical-panel">

                <div class="technical-panel-heading">

                    <div>

                        <h2>
                            Fallos de Validación Registrados
                        </h2>

                        <p>
                            Últimos mensajes almacenados en
                            validations.failure_reason.
                        </p>

                    </div>

                </div>


                <div class="failure-list">

                    @forelse($latestFailureReasons as $failure)

                        <article class="failure-row">

                            <div class="failure-main">

                                <div class="failure-meta">

                                    <span class="technical-code">
                                        {{ $failure->code }}
                                    </span>


                                    <span class="engine-pill">
                                        {{
                                            strtoupper(
                                                $failure->ai_engine
                                                ?? 'IA'
                                            )
                                        }}
                                    </span>

                                </div>


                                <p>
                                    {{ $failure->failure_reason }}
                                </p>

                            </div>


                            <time>
                                {{
                                    $failure->updated_at
                                        ? \Carbon\Carbon::parse(
                                            $failure->updated_at
                                        )->format('d/m/Y H:i')
                                        : 'N/A'
                                }}
                            </time>

                        </article>

                    @empty

                        <div class="empty-state">
                            No existen fallos de validación registrados.
                        </div>

                    @endforelse

                </div>

            </section>


            {{-- ========================================================
                 FAILED JOBS
            ======================================================== --}}

            <section class="technical-panel">

                <div class="technical-panel-heading">

                    <div>

                        <h2>
                            Jobs Fallidos Recientes
                        </h2>

                        <p>
                            Diagnóstico de fallos registrados por la cola
                            de Laravel.
                        </p>

                    </div>

                </div>


                <div class="technical-table-wrapper">

                    <table class="technical-table">

                        <thead>

                            <tr>

                                <th>
                                    ID
                                </th>

                                <th>
                                    Conexión
                                </th>

                                <th>
                                    Cola
                                </th>

                                <th>
                                    Error
                                </th>

                                <th>
                                    Fecha
                                </th>

                            </tr>

                        </thead>


                        <tbody>

                            @forelse($recentFailedJobs as $job)

                                <tr>

                                    <td>
                                        {{ $job->id }}
                                    </td>


                                    <td>
                                        {{ $job->connection }}
                                    </td>


                                    <td>
                                        {{ $job->queue }}
                                    </td>


                                    <td class="job-error-cell">
                                        {{ $job->short_error }}
                                    </td>


                                    <td class="technical-date">
                                        {{
                                            $job->failed_at
                                                ? \Carbon\Carbon::parse(
                                                    $job->failed_at
                                                )->format('d/m/Y H:i')
                                                : 'N/A'
                                        }}
                                    </td>

                                </tr>

                            @empty

                                <tr>

                                    <td
                                        colspan="5"
                                        class="empty-table-cell"
                                    >
                                        No existen jobs fallidos registrados.
                                    </td>

                                </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>

            </section>

        </main>

    </div>


    {{-- ================================================================
         ESTILOS
    ================================================================= --}}

    <style>

        #technical-dashboard-container {
            width: 80%;
            margin-right: auto;
            margin-left: auto;
            box-sizing: border-box;
        }


        /*
        |--------------------------------------------------------------------------
        | BIENVENIDA
        |--------------------------------------------------------------------------
        */

        .technical-welcome {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            margin-bottom: 18px;
            padding: 17px 20px;
            border: 1px solid #D8E0E8;
            border-radius: 12px;
            background: #FFFFFF;
            box-shadow: 0 1px 3px rgba(31, 66, 105, .05);
        }

        .technical-welcome h1 {
            color: #1F4269;
            font-size: 1.5rem;
            font-weight: 700;
        }

        .technical-welcome p {
            margin-top: 4px;
            color: #66717E;
            font-size: 1rem;
        }

        .technical-scope-pill {
            display: inline-flex;
            padding: 5px 10px;
            border: 1px solid #CBD9E7;
            border-radius: 999px;
            background: #EEF4FA;
            color: #1F4269;
            font-size: 1rem;
            font-weight: 700;
        }

        .technical-boundary {
            display: flex;
            flex: 0 0 auto;
            flex-direction: column;
            align-items: flex-end;
        }

        .technical-boundary strong {
            color: #6F4E37;
            font-size: 1rem;
        }

        .technical-boundary span {
            margin-top: 2px;
            color: #566470;
            font-size: 0.875rem;
        }


        /*
        |--------------------------------------------------------------------------
        | PANELES
        |--------------------------------------------------------------------------
        */

        .technical-panel {
            min-width: 0;
            padding: 18px;
            border: 1px solid #D8E0E8;
            border-radius: 12px;
            background: #FFFFFF;
            box-shadow: 0 1px 3px rgba(31, 66, 105, .06);
        }

        .technical-panel-heading {
            margin-bottom: 13px;
        }

        .technical-panel-heading h2 {
            color: #1F4269;
            font-size: 1.25rem;
            font-weight: 700;
        }

        .technical-panel-heading p {
            margin-top: 3px;
            color: #566470;
            font-size: 1rem;
            line-height: 1.4;
        }


        /*
        |--------------------------------------------------------------------------
        | GRID PRINCIPAL
        |--------------------------------------------------------------------------
        */

        .technical-main-grid {
            display: grid;
            grid-template-columns:
                minmax(310px, .86fr)
                minmax(430px, 1.14fr);
            gap: 22px;
            margin-bottom: 18px;
            align-items: stretch;
        }

        .technical-two-columns {
            display: grid;
            grid-template-columns:
                repeat(2, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 18px;
        }


        /*
        |--------------------------------------------------------------------------
        | KPI
        |--------------------------------------------------------------------------
        */

        .technical-kpi-grid {
            display: grid;
            grid-template-columns:
                repeat(2, minmax(0, 1fr));
            gap: 9px;
        }

        .technical-kpi {
            display: flex;
            min-height: 72px;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 9px;
            border: 1px solid #E0E6EC;
            border-radius: 9px;
            background: #FAFBFC;
        }

        .technical-kpi:hover, .technical-kpi:focus-visible { outline: 2px solid #1F4269; outline-offset: 1px; }

        .technical-kpi-wide {
            grid-column: 1 / -1;
            background: #FFF7F6;
            border-color: #EABDB8;
        }

        .technical-kpi strong {
            color: #1F4269;
            font-size: 2rem;
            line-height: 1;
        }

        .technical-kpi span {
            margin-top: 6px;
            color: #68737F;
            font-size: 1rem;
            font-weight: 600;
            text-align: center;
        }


        /*
        |--------------------------------------------------------------------------
        | GRÁFICO
        |--------------------------------------------------------------------------
        */

        .technical-chart-panel {
            display: flex;
            min-height: 380px;
            flex-direction: column;
        }

        .technical-chart-area {
            position: relative;
            min-height: 300px;
            flex: 1;
        }


        /*
        |--------------------------------------------------------------------------
        | HERRAMIENTAS
        |--------------------------------------------------------------------------
        */

        .tool-card {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 14px;
            border: 1px solid #CBD9E7;
            border-radius: 10px;
            background: #F5F8FB;
        }

        .tool-icon {
            display: flex;
            width: 36px;
            height: 36px;
            flex: 0 0 36px;
            align-items: center;
            justify-content: center;
            border-radius: 9px;
            background: #E6EEF6;
            color: #1F4269;
        }

        .tool-content {
            min-width: 0;
        }

        .tool-content h3 {
            color: #1F4269;
            font-size: 1.0625rem;
            font-weight: 700;
        }

        .tool-content p {
            margin-top: 4px;
            color: #66717E;
            font-size: 1rem;
            line-height: 1.5;
        }

        .technical-button {
            display: inline-flex;
            min-height: 30px;
            margin-top: 10px;
            align-items: center;
            justify-content: center;
            padding: 5px 11px;
            border-radius: 7px;
            font-size: 1rem;
            font-weight: 700;
        }

        .technical-button-blue {
            background: #1F4269;
            color: #FFFFFF;
        }

        .technical-rule-box {
            margin-top: 12px;
            padding: 11px 12px;
            border-left: 3px solid #6F4E37;
            background: #FBF8F5;
        }

        .technical-rule-box strong {
            color: #6F4E37;
            font-size: 1rem;
        }

        .technical-rule-box p {
            margin-top: 3px;
            color: #6E7781;
            font-size: 0.875rem;
            line-height: 1.45;
        }


        /*
        |--------------------------------------------------------------------------
        | IA
        |--------------------------------------------------------------------------
        */

        .ai-activity-list {
            display: flex;
            flex-direction: column;
        }

        .ai-activity-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 11px 2px;
            border-bottom: 1px solid #EDF1F4;
        }

        .ai-activity-row:last-child {
            border-bottom: 0;
        }

        .ai-activity-row strong {
            display: block;
            color: #1F4269;
            font-size: 1rem;
        }

        .ai-activity-row span:not(.ai-count-pill) {
            display: block;
            margin-top: 3px;
            color: #566470;
            font-size: 0.875rem;
        }

        .ai-count-pill {
            display: inline-flex;
            flex: 0 0 auto;
            padding: 4px 7px;
            border: 1px solid #BDDACB;
            border-radius: 999px;
            background: #EEF8F2;
            color: #2E7D5A;
            font-size: 0.875rem;
            font-weight: 700;
        }


        /*
        |--------------------------------------------------------------------------
        | TABLAS
        |--------------------------------------------------------------------------
        */

        .technical-panel + .technical-panel {
            margin-top: 18px;
        }

        .technical-table-wrapper {
            overflow-x: auto;
            border: 1px solid #E1E7EC;
            border-radius: 9px;
        }

        .technical-table {
            width: 100%;
            border-collapse: collapse;
        }

        .technical-table th {
            padding: 9px 10px;
            border-right: 1px solid rgba(31, 66, 105, .06);
            background: #F4F7FA;
            color: #1F4269;
            font-size: 0.875rem;
            font-weight: 800;
            text-align: center;
            text-transform: uppercase;
            letter-spacing: .04em;
            white-space: nowrap;
        }

        .technical-table td {
            padding: 9px 10px;
            border-top: 1px solid #EDF1F4;
            border-right: 1px solid rgba(31, 66, 105, .05);
            color: #5B6672;
            font-size: 1rem;
            vertical-align: middle;
            text-align: center;
        }

        .technical-table th:last-child,
        .technical-table td:last-child {
            border-right: 0;
        }

        .technical-code {
            color: #1F4269;
            font-family:
                ui-monospace,
                SFMono-Regular,
                Menlo,
                Monaco,
                Consolas,
                monospace;
            font-size: 0.875rem;
            font-weight: 700;
            white-space: nowrap;
        }

        .technical-status-error {
            display: inline-flex;
            padding: 4px 7px;
            border: 1px solid #EABDB8;
            border-radius: 999px;
            background: #FFF0EF;
            color: #B84236;
            font-size: 0.875rem;
            font-weight: 700;
            white-space: nowrap;
        }

        .technical-date {
            font-size: 0.875rem !important;
            white-space: nowrap;
        }

        .job-error-cell {
            max-width: 470px;
            overflow-wrap: anywhere;
            color: #7A4D49 !important;
            font-family:
                ui-monospace,
                SFMono-Regular,
                Menlo,
                Monaco,
                Consolas,
                monospace;
            font-size: 0.875rem !important;
            line-height: 1.35;
            text-align: left !important;
        }


        /*
        |--------------------------------------------------------------------------
        | FAILURE REASON
        |--------------------------------------------------------------------------
        */

        .failure-list {
            display: flex;
            flex-direction: column;
        }

        .failure-row {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            padding: 10px 2px;
            border-bottom: 1px solid #EDF1F4;
        }

        .failure-row:last-child {
            border-bottom: 0;
        }

        .failure-main {
            min-width: 0;
            flex: 1;
        }

        .failure-meta {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .engine-pill {
            display: inline-flex;
            padding: 3px 6px;
            border-radius: 5px;
            background: #E6EEF6;
            color: #1F4269;
            font-size: 0.875rem;
            font-weight: 800;
        }

        .failure-main p {
            margin-top: 5px;
            color: #6C5A58;
            font-size: 0.875rem;
            line-height: 1.4;
        }

        .failure-row time {
            flex: 0 0 auto;
            color: #566470;
            font-size: 0.875rem;
            white-space: nowrap;
        }


        /*
        |--------------------------------------------------------------------------
        | VACÍOS
        |--------------------------------------------------------------------------
        */

        .empty-state {
            padding: 21px 10px;
            color: #566470;
            font-size: 1rem;
            font-style: italic;
            text-align: center;
        }

        .empty-table-cell {
            padding: 24px !important;
            color: #566470 !important;
            font-style: italic;
        }


        /*
        |--------------------------------------------------------------------------
        | RESPONSIVE
        |--------------------------------------------------------------------------
        */

        @media (max-width: 1180px) {

            .technical-main-grid,
            .technical-two-columns {
                grid-template-columns: 1fr;
            }

        }


        @media (max-width: 700px) {

            #technical-dashboard-container {
                width: 94%;
            }

            .technical-welcome {
                align-items: flex-start;
                flex-direction: column;
            }

            .technical-boundary {
                align-items: flex-start;
            }

            .technical-kpi-grid {
                grid-template-columns: 1fr;
            }

            .technical-kpi-wide {
                grid-column: auto;
            }

        }

    </style>


    {{-- ================================================================
         GRÁFICO
    ================================================================= --}}

    @push('scripts')

        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>


        <script>

            document.addEventListener(
                'DOMContentLoaded',
                function () {

                    const incidentData =
                        @json($incidentDistribution);

                    const canvas =
                        document.getElementById(
                            'technicalIncidentsChart'
                        );


                    if (!canvas) {
                        return;
                    }


                    new Chart(
                        canvas,
                        {
                            type: 'doughnut',

                            data: {
                                labels:
                                    Object.keys(incidentData),

                                datasets: [
                                    {
                                        data:
                                            Object.values(incidentData),

                                        backgroundColor: [
                                            '#B84236',
                                            '#6F4E37',
                                            '#D8922E',
                                            '#1F4269',
                                        ],

                                        borderColor:
                                            '#FFFFFF',

                                        borderWidth:
                                            2,
                                    },
                                ],
                            },

                            options: {
                                responsive: true,

                                maintainAspectRatio: false,

                                cutout: '60%',

                                plugins: {
                                    legend: {
                                        position: 'bottom',

                                        labels: {
                                            usePointStyle: true,

                                            boxWidth: 7,

                                            padding: 12,

                                            font: {
                                                size: 14,
                                            },
                                        },
                                    },
                                },
                            },
                        }
                    );

                }
            );

        </script>

    @endpush

</x-app-layout>