<x-app-layout>

    {{-- ================================================================
         DASHBOARD JEFE DE CARRERA

         Paleta ya utilizada en las pantallas culminadas:

         Azul dominante:      #1F4269
         Marrón secundario:   #6F4E37
         Blanco:              #FFFFFF
         Verde auxiliar:      #2E7D5A
         Ámbar auxiliar:      #D8922E
         Rojo de alerta:      #B84236

         Estructura:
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
                        Panel de Calidad de Carrera
                    </h2>

                    <p class="mt-1 text-base text-gray-500">
                        Supervisión académica y seguimiento del proceso
                        de validación de reactivos.
                    </p>

                </div>


                <div class="career-badge">

                    <span class="career-badge-label">
                        Carrera
                    </span>

                    <strong>
                        {{ $career->name }}
                    </strong>

                </div>

            </div>

        </div>

    </x-slot>


    <div
        class="min-h-screen py-6"
        style="background:#F7F8FA;"
    >

        <main id="career-dashboard-container">

            {{-- ========================================================
                 PRESENTACIÓN
            ======================================================== --}}

            <section class="career-welcome">

                <div>

                    <h1>
                        Hola, {{ $user->name }}
                    </h1>

                    <p>
                        Tu rol es:
                        <strong>Jefe de Carrera</strong>.
                        Esta vista resume exclusivamente la información
                        académica de <strong>{{ $career->name }}</strong>.
                    </p>

                </div>


                <div class="career-scope-pill">
                    Supervisión académica
                </div>

            </section>


            {{-- ========================================================
                 BLOQUE PRINCIPAL:
                 KPIs A LA IZQUIERDA + PASTEL AL FRENTE
            ======================================================== --}}

            <div class="career-main-grid">

                {{-- ====================================================
                     KPIs
                ===================================================== --}}

                <section class="career-kpi-panel">

                    <div class="career-panel-heading">

                        <div>

                            <h2>
                                Estado de los Reactivos
                            </h2>

                            <p>
                                Situación actual de las preguntas
                                pertenecientes a {{ $career->name }}.
                            </p>

                        </div>

                    </div>


                    <div class="career-kpi-grid">

                        <div class="career-kpi career-kpi-wide">

                            <strong>
                                {{ $kpis['total'] }}
                            </strong>

                            <span>
                                Total de preguntas
                            </span>

                        </div>


                        <div class="career-kpi">

                            <strong style="color:#6F4E37;">
                                {{ $kpis['drafts'] }}
                            </strong>

                            <span>
                                Borradores
                            </span>

                        </div>


                        <div class="career-kpi">

                            <strong style="color:#D8922E;">
                                {{ $kpis['in_ai'] }}
                            </strong>

                            <span>
                                En IA
                            </span>

                        </div>


                        <div class="career-kpi">

                            <strong style="color:#1F4269;">
                                {{ $kpis['in_human_review'] }}
                            </strong>

                            <span>
                                Revisión humana
                            </span>

                        </div>


                        <div class="career-kpi">

                            <strong style="color:#2E7D5A;">
                                {{ $kpis['approved'] }}
                            </strong>

                            <span>
                                Aprobadas
                            </span>

                        </div>

                    </div>

                </section>


                {{-- ====================================================
                     PASTEL DISTRIBUCIÓN
                ===================================================== --}}

                <section class="career-panel career-status-panel">

                    <div class="career-panel-heading">

                        <div>

                            <h2>
                                Distribución por Estado
                            </h2>

                            <p>
                                Total de preguntas en cada etapa
                                del flujo de validación.
                            </p>

                        </div>

                    </div>


                    <div class="career-chart-area">
                        <canvas id="careerStatusChart"></canvas>
                    </div>

                </section>

            </div>


            {{-- ========================================================
                 INDICADORES EJECUTIVOS
            ======================================================== --}}

            <section class="executive-grid">

                <article class="executive-card">

                    <div class="executive-icon executive-green">
                        %
                    </div>

                    <div>

                        <span>
                            Tasa de aprobación
                        </span>

                        <strong style="color:#2E7D5A;">
                            {{ number_format($kpis['approval_rate'], 1) }}%
                        </strong>

                        <small>
                            Sobre reactivos con decisión humana.
                        </small>

                    </div>

                </article>


                <article class="executive-card">

                    <div class="executive-icon executive-blue">
                        h
                    </div>

                    <div>

                        <span>
                            Tiempo medio del ciclo
                        </span>

                        <strong style="color:#1F4269;">
                            {{ number_format($kpis['average_cycle_hours'], 1) }} h
                        </strong>

                        <small>
                            Creación → última decisión registrada.
                        </small>

                    </div>

                </article>


                <article class="executive-card">

                    <div class="executive-icon executive-brown">
                        V
                    </div>

                    <div>

                        <span>
                            Validadores activos
                        </span>

                        <strong style="color:#6F4E37;">
                            {{ $validatorWorkload->count() }}
                        </strong>

                        <small>
                            Validadores humanos de la carrera.
                        </small>

                    </div>

                </article>


                <article class="executive-card">

                    <div class="executive-icon executive-amber">
                        !
                    </div>

                    <div>

                        <span>
                            Carga pendiente
                        </span>

                        <strong style="color:#D8922E;">
                            {{ $validatorWorkload->sum('pending') }}
                        </strong>

                        <small>
                            Preguntas en revisión humana asignadas.
                        </small>

                    </div>

                </article>

            </section>


            {{-- ========================================================
                 ANÁLISIS DE CALIDAD
            ======================================================== --}}

            <div class="career-analysis-grid">

                {{-- ====================================================
                     AUTORES CON MÁS OBSERVACIONES
                ===================================================== --}}

                <section class="career-panel">

                    <div class="career-panel-heading">

                        <div>

                            <h2>
                                Autores con más preguntas observadas
                            </h2>

                            <p>
                                Cinco autores con mayor número de reactivos
                                que requieren atención.
                            </p>

                        </div>

                    </div>


                    <div class="ranking-list">

                        @forelse($topObservedAuthors as $index => $author)

                            <div class="ranking-row">

                                <span class="ranking-position">
                                    {{ $index + 1 }}
                                </span>


                                <div class="ranking-content">

                                    <strong>
                                        {{ $author->name }}
                                    </strong>

                                    <span>
                                        Preguntas observadas
                                    </span>

                                </div>


                                <span class="ranking-count ranking-count-brown">
                                    {{ $author->total }}
                                </span>

                            </div>

                        @empty

                            <div class="empty-state">
                                No existen autores con preguntas observadas.
                            </div>

                        @endforelse

                    </div>

                </section>


                {{-- ====================================================
                     CRITERIOS QUE FALLAN MÁS
                ===================================================== --}}

                <section class="career-panel">

                    <div class="career-panel-heading">

                        <div>

                            <h2>
                                Criterios con mayor frecuencia de fallo
                            </h2>

                            <p>
                                Respuestas «No» o «Adecuar» registradas
                                durante las validaciones.
                            </p>

                        </div>

                    </div>


                    <div class="ranking-list">

                        @forelse($topCriteria as $index => $criterion)

                            <div class="criterion-ranking-row">

                                <div class="criterion-ranking-main">

                                    <span class="criterion-category">
                                        {{
                                            $criterion->category
                                            ?: 'Criterio'
                                        }}
                                    </span>

                                    <p>
                                        {{ $criterion->text }}
                                    </p>

                                </div>


                                <span class="ranking-count ranking-count-green">
                                    {{ $criterion->total }}
                                </span>

                            </div>

                        @empty

                            <div class="empty-state">
                                No existen criterios de mejora registrados.
                            </div>

                        @endforelse

                    </div>

                </section>

            </div>


            {{-- ========================================================
                 VALIDADORES + TEMAS
            ======================================================== --}}

            <div class="career-analysis-grid">

                {{-- ====================================================
                     CARGA DE VALIDADORES
                ===================================================== --}}

                <section class="career-panel">

                    <div class="career-panel-heading">

                        <div>

                            <h2>
                                Carga pendiente de validadores
                            </h2>

                            <p>
                                Preguntas asignadas que todavía están
                                en revisión humana.
                            </p>

                        </div>

                    </div>


                    <div class="validator-load-list">

                        @forelse($validatorWorkload as $validator)

                            @php
                                $loadClass = match(true) {
                                    $validator->pending >= 10 =>
                                        'load-high',

                                    $validator->pending >= 5 =>
                                        'load-medium',

                                    default =>
                                        'load-low',
                                };
                            @endphp


                            <div class="validator-load-row">

                                <div class="validator-identification">

                                    <div class="validator-avatar">
                                        {{
                                            mb_strtoupper(
                                                mb_substr(
                                                    $validator->name,
                                                    0,
                                                    1
                                                )
                                            )
                                        }}
                                    </div>


                                    <div>

                                        <strong>
                                            {{ $validator->name }}
                                        </strong>

                                        <span>
                                            {{ $validator->email }}
                                        </span>

                                    </div>

                                </div>


                                <div class="validator-load-value">

                                    <strong class="{{ $loadClass }}">
                                        {{ $validator->pending }}
                                    </strong>

                                    <span>
                                        pendientes
                                    </span>

                                </div>

                            </div>

                        @empty

                            <div class="empty-state">
                                No existen validadores humanos activos
                                asociados a esta carrera.
                            </div>

                        @endforelse

                    </div>

                </section>


                {{-- ====================================================
                     TEMAS CON MÁS PROBLEMAS
                ===================================================== --}}

                <section class="career-panel">

                    <div class="career-panel-heading">

                        <div>

                            <h2>
                                Áreas / temas con más problemas
                            </h2>

                            <p>
                                Temas que concentran más reactivos
                                con observaciones o correcciones.
                            </p>

                        </div>

                    </div>


                    <div class="topic-chart-area">
                        <canvas id="problemTopicsChart"></canvas>
                    </div>

                </section>

            </div>


            {{-- ========================================================
                 ÚLTIMAS PREGUNTAS OBSERVADAS
            ======================================================== --}}

            <section class="career-panel">

                <div class="career-panel-heading">

                    <div>

                        <h2>
                            Últimas preguntas con observaciones
                        </h2>

                        <p>
                            Reactivos que requieren seguimiento académico.
                        </p>

                    </div>

                </div>


                <div class="career-table-wrapper">

                    <table class="career-table">

                        <thead>

                            <tr>

                                <th>
                                    Código
                                </th>

                                <th>
                                    Autor
                                </th>

                                <th>
                                    Tema
                                </th>

                                <th>
                                    Estado
                                </th>

                                <th>
                                    Observación
                                </th>

                                <th>
                                    Actualización
                                </th>

                            </tr>

                        </thead>


                        <tbody>

                            @forelse($recentObservedQuestions as $question)

                                <tr>

                                    <td>

                                        <span class="question-code">
                                            {{ $question->code }}
                                        </span>

                                    </td>


                                    <td>
                                        {{
                                            $question->author?->name
                                            ?? 'No disponible'
                                        }}
                                    </td>


                                    <td>
                                        {{
                                            $question->tema
                                            ?: 'No especificado'
                                        }}
                                    </td>


                                    <td>

                                        <span class="table-status-pill">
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

                                        <span class="observation-text">
                                            {{
                                                $question->revision_feedback
                                                ?: match($question->status) {
                                                    'error_validacion_ai' =>
                                                        'Error durante la validación IA.',

                                                    'fallo_comparativo' =>
                                                        'La validación comparativa requiere atención.',

                                                    'rechazado_permanentemente' =>
                                                        'Reactivo rechazado permanentemente.',

                                                    default =>
                                                        'Reactivo pendiente de mejora.',
                                                }
                                            }}
                                        </span>

                                    </td>


                                    <td class="date-cell">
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
                                        colspan="6"
                                        class="empty-table-cell"
                                    >
                                        No existen preguntas observadas
                                        para esta carrera.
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

        #career-dashboard-container {
            width: 80%;
            margin-left: auto;
            margin-right: auto;
            box-sizing: border-box;
        }


        /*
        |--------------------------------------------------------------------------
        | CABECERA DE CARRERA
        |--------------------------------------------------------------------------
        */

        .career-badge {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 7px 12px;
            border: 1px solid #CBD9E7;
            border-radius: 9px;
            background: #EEF4FA;
            color: #1F4269;
            font-size: 1rem;
        }

        .career-badge-label {
            color: #74808C;
            font-size: 1rem;
            text-transform: uppercase;
            letter-spacing: .04em;
        }


        /*
        |--------------------------------------------------------------------------
        | BIENVENIDA
        |--------------------------------------------------------------------------
        */

        .career-welcome {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            margin-bottom: 18px;
            padding: 18px 20px;
            border: 1px solid #D8E0E8;
            border-radius: 12px;
            background: #FFFFFF;
            box-shadow: 0 1px 3px rgba(31, 66, 105, .05);
        }

        .career-welcome h1 {
            color: #1F4269;
            font-size: 1.5rem;
            font-weight: 700;
        }

        .career-welcome p {
            margin-top: 4px;
            color: #66717E;
            font-size: 1rem;
        }

        .career-scope-pill {
            flex: 0 0 auto;
            padding: 5px 10px;
            border: 1px solid #BDDACB;
            border-radius: 999px;
            background: #EEF8F2;
            color: #2E7D5A;
            font-size: 1rem;
            font-weight: 700;
        }


        /*
        |--------------------------------------------------------------------------
        | PRINCIPAL
        |--------------------------------------------------------------------------
        */

        .career-main-grid {
            display: grid;
            grid-template-columns:
                minmax(300px, .83fr)
                minmax(440px, 1.17fr);
            gap: 22px;
            align-items: stretch;
            margin-bottom: 18px;
        }

        .career-kpi-panel,
        .career-panel {
            padding: 18px;
            border: 1px solid #D8E0E8;
            border-radius: 12px;
            background: #FFFFFF;
            box-shadow: 0 1px 3px rgba(31, 66, 105, .06);
        }

        .career-panel-heading {
            margin-bottom: 13px;
        }

        .career-panel-heading h2 {
            color: #1F4269;
            font-size: 1.25rem;
            font-weight: 700;
        }

        .career-panel-heading p {
            margin-top: 3px;
            color: #566470;
            font-size: 1rem;
            line-height: 1.4;
        }


        /*
        |--------------------------------------------------------------------------
        | KPI
        |--------------------------------------------------------------------------
        */

        .career-kpi-grid {
            display: grid;
            grid-template-columns:
                repeat(2, minmax(0, 1fr));
            gap: 9px;
        }

        .career-kpi {
            display: flex;
            min-height: 74px;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 9px;
            border: 1px solid #E0E6EC;
            border-radius: 9px;
            background: #FAFBFC;
        }

        .career-kpi-wide {
            grid-column: 1 / -1;
            background: #F5F8FB;
        }

        .career-kpi strong {
            color: #1F4269;
            font-size: 2rem;
            line-height: 1;
        }

        .career-kpi span {
            margin-top: 6px;
            color: #68737F;
            font-size: 1rem;
            font-weight: 600;
        }


        /*
        |--------------------------------------------------------------------------
        | GRÁFICO ESTADO
        |--------------------------------------------------------------------------
        */

        .career-status-panel {
            display: flex;
            min-height: 380px;
            flex-direction: column;
        }

        .career-chart-area {
            position: relative;
            min-height: 295px;
            flex: 1;
        }


        /*
        |--------------------------------------------------------------------------
        | INDICADORES EJECUTIVOS
        |--------------------------------------------------------------------------
        */

        .executive-grid {
            display: grid;
            grid-template-columns:
                repeat(4, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 18px;
        }

        .executive-card {
            display: flex;
            min-width: 0;
            align-items: center;
            gap: 11px;
            padding: 13px;
            border: 1px solid #DDE4EA;
            border-radius: 10px;
            background: #FFFFFF;
        }

        .executive-icon {
            display: flex;
            width: 34px;
            height: 34px;
            flex: 0 0 34px;
            align-items: center;
            justify-content: center;
            border-radius: 9px;
            font-size: 1rem;
            font-weight: 800;
        }

        .executive-green {
            background: #E3F0E8;
            color: #2E7D5A;
        }

        .executive-blue {
            background: #E6EEF6;
            color: #1F4269;
        }

        .executive-brown {
            background: #F2ECE8;
            color: #6F4E37;
        }

        .executive-amber {
            background: #FFF7E8;
            color: #D8922E;
        }

        .executive-card > div:last-child {
            display: flex;
            min-width: 0;
            flex-direction: column;
        }

        .executive-card span {
            color: #737E89;
            font-size: 1rem;
        }

        .executive-card strong {
            margin-top: 2px;
            font-size: 1.375rem;
            line-height: 1.1;
        }

        .executive-card small {
            margin-top: 3px;
            overflow: hidden;
            color: #929AA2;
            font-size: 0.875rem;
            line-height: 1.25;
            text-overflow: ellipsis;
        }


        /*
        |--------------------------------------------------------------------------
        | GRIDS DE ANÁLISIS
        |--------------------------------------------------------------------------
        */

        .career-analysis-grid {
            display: grid;
            grid-template-columns:
                repeat(2, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 18px;
        }


        /*
        |--------------------------------------------------------------------------
        | RANKINGS
        |--------------------------------------------------------------------------
        */

        .ranking-list,
        .validator-load-list {
            display: flex;
            flex-direction: column;
        }

        .ranking-row,
        .criterion-ranking-row,
        .validator-load-row {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 2px;
            border-bottom: 1px solid #EDF1F4;
        }

        .ranking-row:last-child,
        .criterion-ranking-row:last-child,
        .validator-load-row:last-child {
            border-bottom: 0;
        }

        .ranking-position {
            display: inline-flex;
            width: 24px;
            height: 24px;
            flex: 0 0 24px;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #E6EEF6;
            color: #1F4269;
            font-size: 0.875rem;
            font-weight: 800;
        }

        .ranking-content,
        .criterion-ranking-main {
            min-width: 0;
            flex: 1;
        }

        .ranking-content strong {
            display: block;
            color: #24384E;
            font-size: 1rem;
        }

        .ranking-content span {
            display: block;
            margin-top: 2px;
            color: #566470;
            font-size: 0.875rem;
        }

        .ranking-count {
            display: inline-flex;
            min-width: 35px;
            align-items: center;
            justify-content: center;
            padding: 4px 7px;
            border-radius: 999px;
            font-size: 1rem;
            font-weight: 800;
        }

        .ranking-count-brown {
            background: #F2ECE8;
            color: #6F4E37;
        }

        .ranking-count-green {
            background: #EEF8F2;
            color: #2E7D5A;
        }

        .criterion-ranking-row {
            align-items: flex-start;
        }

        .criterion-category {
            display: inline-flex;
            padding: 3px 6px;
            border-radius: 5px;
            background: #E3F0E8;
            color: #2E7D5A;
            font-size: 0.875rem;
            font-weight: 800;
            text-transform: uppercase;
        }

        .criterion-ranking-main p {
            margin-top: 4px;
            color: #4E5B68;
            font-size: 1rem;
            font-weight: 600;
            line-height: 1.4;
        }


        /*
        |--------------------------------------------------------------------------
        | CARGA VALIDADORES
        |--------------------------------------------------------------------------
        */

        .validator-load-row {
            justify-content: space-between;
        }

        .validator-identification {
            display: flex;
            min-width: 0;
            align-items: center;
            gap: 9px;
        }

        .validator-avatar {
            display: flex;
            width: 30px;
            height: 30px;
            flex: 0 0 30px;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #E6EEF6;
            color: #1F4269;
            font-size: 1rem;
            font-weight: 800;
        }

        .validator-identification strong {
            display: block;
            color: #24384E;
            font-size: 1rem;
        }

        .validator-identification span {
            display: block;
            margin-top: 2px;
            color: #566470;
            font-size: 0.875rem;
        }

        .validator-load-value {
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .validator-load-value strong {
            font-size: 1.25rem;
        }

        .validator-load-value span {
            color: #566470;
            font-size: 0.875rem;
        }

        .load-low {
            color: #2E7D5A;
        }

        .load-medium {
            color: #D8922E;
        }

        .load-high {
            color: #B84236;
        }


        /*
        |--------------------------------------------------------------------------
        | TEMAS
        |--------------------------------------------------------------------------
        */

        .topic-chart-area {
            position: relative;
            min-height: 255px;
        }


        /*
        |--------------------------------------------------------------------------
        | TABLA
        |--------------------------------------------------------------------------
        */

        .career-table-wrapper {
            overflow-x: auto;
            border: 1px solid #E1E7EC;
            border-radius: 9px;
        }

        .career-table {
            width: 100%;
            border-collapse: collapse;
        }

        .career-table th {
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

        .career-table td {
            padding: 9px 10px;
            border-top: 1px solid #EDF1F4;
            border-right: 1px solid rgba(31, 66, 105, .05);
            color: #5B6672;
            font-size: 1rem;
            vertical-align: middle;
            text-align: center;
        }

        .career-table th:last-child,
        .career-table td:last-child {
            border-right: 0;
        }

        .question-code {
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

        .table-status-pill {
            display: inline-flex;
            padding: 4px 7px;
            border: 1px solid #D8C9BE;
            border-radius: 999px;
            background: #F5EFEA;
            color: #6F4E37;
            font-size: 0.875rem;
            font-weight: 700;
            white-space: nowrap;
        }

        .observation-text {
            display: inline-block;
            max-width: 280px;
            color: #727C86;
            font-size: 0.875rem;
            line-height: 1.35;
            text-align: left;
        }

        .date-cell {
            white-space: nowrap;
            font-size: 0.875rem !important;
        }


        /*
        |--------------------------------------------------------------------------
        | VACÍOS
        |--------------------------------------------------------------------------
        */

        .empty-state {
            padding: 22px 10px;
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

            .career-main-grid,
            .career-analysis-grid {
                grid-template-columns: 1fr;
            }

            .executive-grid {
                grid-template-columns:
                    repeat(2, minmax(0, 1fr));
            }

        }


        @media (max-width: 700px) {

            #career-dashboard-container {
                width: 94%;
            }

            .career-welcome {
                align-items: flex-start;
                flex-direction: column;
            }

            .executive-grid {
                grid-template-columns: 1fr;
            }

            .career-kpi-grid {
                grid-template-columns: 1fr;
            }

            .career-kpi-wide {
                grid-column: auto;
            }

        }

    </style>


    {{-- ================================================================
         GRÁFICOS
    ================================================================= --}}

    @push('scripts')

        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>


        <script>

            document.addEventListener(
                'DOMContentLoaded',
                function () {

                    /*
                    |--------------------------------------------------------------------------
                    | DISTRIBUCIÓN POR ESTADO
                    |--------------------------------------------------------------------------
                    */

                    const statusData =
                        @json($statusDistribution);

                    const statusCanvas =
                        document.getElementById(
                            'careerStatusChart'
                        );


                    if (statusCanvas) {

                        const statusLabels =
                            Object.keys(statusData).map(
                                status =>
                                    status
                                        .replace(/_/g, ' ')
                                        .replace(
                                            /\b\w/g,
                                            letter =>
                                                letter.toUpperCase()
                                        )
                            );


                        const statusValues =
                            Object.values(statusData);


                        new Chart(
                            statusCanvas,
                            {
                                type: 'doughnut',

                                data: {
                                    labels: statusLabels,

                                    datasets: [
                                        {
                                            data: statusValues,

                                            backgroundColor: [
                                                '#1F4269',
                                                '#6F4E37',
                                                '#2E7D5A',
                                                '#D8922E',
                                                '#8FA9C1',
                                                '#A88C79',
                                                '#5F9B7E',
                                                '#E1B768',
                                                '#587A9D',
                                                '#B84236',
                                                '#7895B1',
                                                '#9B7660',
                                            ],

                                            borderColor: '#FFFFFF',

                                            borderWidth: 2,
                                        },
                                    ],
                                },

                                options: {
                                    responsive: true,

                                    maintainAspectRatio: false,

                                    cutout: '60%',

                                    plugins: {
                                        legend: {
                                            position: 'right',

                                            labels: {
                                                usePointStyle: true,
                                                boxWidth: 7,
                                                padding: 10,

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


                    /*
                    |--------------------------------------------------------------------------
                    | TEMAS CON MÁS PROBLEMAS
                    |--------------------------------------------------------------------------
                    */

                    const topicRows =
                        @json($problemTopics);

                    const topicCanvas =
                        document.getElementById(
                            'problemTopicsChart'
                        );


                    if (topicCanvas) {

                        new Chart(
                            topicCanvas,
                            {
                                type: 'bar',

                                data: {
                                    labels:
                                        topicRows.map(
                                            item => item.topic
                                        ),

                                    datasets: [
                                        {
                                            label:
                                                'Preguntas observadas',

                                            data:
                                                topicRows.map(
                                                    item => item.total
                                                ),

                                            backgroundColor:
                                                '#6F4E37',

                                            borderRadius: 5,
                                        },
                                    ],
                                },

                                options: {
                                    indexAxis: 'y',

                                    responsive: true,

                                    maintainAspectRatio: false,

                                    plugins: {
                                        legend: {
                                            display: false,
                                        },
                                    },

                                    scales: {
                                        x: {
                                            beginAtZero: true,

                                            ticks: {
                                                precision: 0,

                                                font: {
                                                    size: 14,
                                                },
                                            },

                                            grid: {
                                                color:
                                                    'rgba(31,66,105,.06)',
                                            },
                                        },

                                        y: {
                                            ticks: {
                                                font: {
                                                    size: 14,
                                                },
                                            },

                                            grid: {
                                                display: false,
                                            },
                                        },
                                    },
                                },
                            }
                        );

                    }

                }
            );

        </script>

    @endpush

</x-app-layout>