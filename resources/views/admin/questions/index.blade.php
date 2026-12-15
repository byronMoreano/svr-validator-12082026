<x-app-layout>

    {{-- ================================================================
         PALETA VISUAL

         Azul dominante:      #1F4269
         Marrón secundario:   #6F4E37
         Blanco:              #FFFFFF
         Verde auxiliar:      #2E7D5A
         Ámbar auxiliar:      #D8922E
    ================================================================= --}}

    <x-slot name="header">

        <div
            class="
                flex
                flex-col
                items-center
                justify-center
                gap-3
                text-center
            "
            style="
                width:80%;
                margin-left:auto;
                margin-right:auto;
            "
        >

            <h2
                class="
                    text-xl
                    font-bold
                    leading-tight
                "
                style="color:#1F4269;"
            >
                {{
                    auth()->user()->role === 'administrador'
                        ? 'Gestión Global de Preguntas'
                        : 'Las Preguntas'
                }}
            </h2>


            @if(in_array(auth()->user()->role, ['autor', 'administrador'], true))
                <div class="flex flex-wrap items-center justify-center gap-3">
                @can('create', App\Models\Question::class)

                    <a
                        href="{{ route('questions.create') }}"
                        class="
                            inline-flex
                            items-center
                            justify-center
                            gap-2
                            rounded-lg
                            px-5
                            py-2.5
                            text-xs
                            font-semibold
                            uppercase
                            tracking-wider
                            text-white
                            shadow-sm
                            transition
                            hover:opacity-90
                        "
                        style="background:#1F4269;"
                    >

                        <svg
                            class="h-4 w-4"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M12 4v16m8-8H4"
                            />
                        </svg>

                        Crear nueva pregunta

                    </a>

                @endcan

                    <a href="{{ route('questions-upload.create') }}"
                       class="inline-flex items-center justify-center gap-2 rounded-lg border px-5 py-2.5 text-xs font-semibold uppercase tracking-wider shadow-sm transition hover:opacity-90"
                       style="background:#EEF3F8;color:#1F4269;border-color:#CBD9E7;">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 16V3m-5 5 5-5 5 5M4 16v4a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-4"/>
                        </svg>
                        Carga masiva de preguntas
                    </a>
                </div>
            @endif

        </div>

    </x-slot>


    {{-- ================================================================
         FONDO GENERAL
    ================================================================= --}}

    <div
        class="min-h-screen py-7"
        style="background:#F7F8FA;"
    >

        {{-- ============================================================
             CONTENEDOR

             10 % izquierda
             80 % contenido
             10 % derecha
        ============================================================= --}}

        <div
            id="questions-main-container"
            style="
                width:80%;
                margin-left:auto;
                margin-right:auto;
                box-sizing:border-box;
            "
        >

            <section
                class="
                    overflow-hidden
                    rounded-2xl
                    border
                    bg-white
                    shadow-sm
                "
                style="border-color:#D8E0E8;"
            >

                {{-- ====================================================
                     MENSAJES
                ===================================================== --}}

                @if(session('status'))

                    <div
                        class="
                            mx-5
                            mt-5
                            rounded-xl
                            border
                            px-5
                            py-3
                            text-sm
                        "
                        style="
                            border-color:#BFDCCE;
                            background:#F1F8F4;
                            color:#2E7D5A;
                        "
                    >
                        {{ session('status') }}
                    </div>

                @endif


                @if(session('error'))

                    <div
                        class="
                            mx-5
                            mt-5
                            rounded-xl
                            border
                            px-5
                            py-3
                            text-sm
                        "
                        style="
                            border-color:#EABDB8;
                            background:#FFF0EF;
                            color:#B84236;
                        "
                    >
                        {{ session('error') }}
                    </div>

                @endif


                {{-- ====================================================
                     FILTROS
                ===================================================== --}}

                <div class="p-5">

                    <div
                        class="
                            rounded-2xl
                            border
                            p-4
                        "
                        style="
                            border-color:#D7E0E9;
                            background:#F8FAFC;
                        "
                    >

                        <form
                            method="GET"
                            action="{{ route('questions.index') }}"
                        >

                            <div
                                class="
                                    flex
                                    flex-wrap
                                    items-end
                                    justify-center
                                    gap-3
                                "
                            >

                                {{-- =====================================
                                     AUTOR
                                ====================================== --}}

                                @if(auth()->user()->role === 'administrador')

                                    <div class="w-48">

                                        <label
                                            for="filter_author"
                                            class="
                                                mb-1.5
                                                block
                                                text-center
                                                text-xs
                                                font-semibold
                                            "
                                            style="color:#1F4269;"
                                        >
                                            Autor
                                        </label>

                                        <select
                                            name="filter_author"
                                            id="filter_author"
                                            class="
                                                h-10
                                                w-full
                                                rounded-lg
                                                border-gray-300
                                                text-sm
                                                shadow-sm
                                            "
                                        >

                                            <option value="">
                                                Todos
                                            </option>

                                            @foreach($authors ?? [] as $id => $name)

                                                <option
                                                    value="{{ $id }}"
                                                    @selected(
                                                        (string) request('filter_author')
                                                        === (string) $id
                                                    )
                                                >
                                                    {{ $name }}
                                                </option>

                                            @endforeach

                                        </select>

                                    </div>

                                @endif


                                {{-- =====================================
                                     CARRERA
                                ====================================== --}}

                                <div class="w-48">

                                    <label
                                        for="filter_career"
                                        class="
                                            mb-1.5
                                            block
                                            text-center
                                            text-xs
                                            font-semibold
                                        "
                                        style="color:#1F4269;"
                                    >
                                        Carrera
                                    </label>

                                    <select
                                        name="filter_career"
                                        id="filter_career"
                                        class="
                                            h-10
                                            w-full
                                            rounded-lg
                                            border-gray-300
                                            text-sm
                                            shadow-sm
                                        "
                                    >

                                        <option value="">
                                            Todas
                                        </option>

                                        @foreach($careers as $id => $name)

                                            <option
                                                value="{{ $id }}"
                                                @selected(
                                                    (string) request('filter_career')
                                                    === (string) $id
                                                )
                                            >
                                                {{ $name }}
                                            </option>

                                        @endforeach

                                    </select>

                                </div>


                                {{-- =====================================
                                     ESTADO
                                ====================================== --}}

                                <div class="w-52">

                                    <label
                                        for="filter_status"
                                        class="
                                            mb-1.5
                                            block
                                            text-center
                                            text-xs
                                            font-semibold
                                        "
                                        style="color:#1F4269;"
                                    >
                                        Estado
                                    </label>

                                    <select
                                        name="filter_status"
                                        id="filter_status"
                                        class="
                                            h-10
                                            w-full
                                            rounded-lg
                                            border-gray-300
                                            text-sm
                                            shadow-sm
                                        "
                                    >

                                        <option value="">
                                            Todos
                                        </option>

                                        @foreach($statuses as $value => $label)

                                            <option
                                                value="{{ $value }}"
                                                @selected(
                                                    request('filter_status')
                                                    === $value
                                                )
                                            >
                                                {{ $label }}
                                            </option>

                                        @endforeach

                                    </select>

                                </div>


                                {{-- =====================================
                                     DESDE
                                ====================================== --}}

                                <div class="w-40">

                                    <label
                                        for="filter_date_from"
                                        class="
                                            mb-1.5
                                            block
                                            text-center
                                            text-xs
                                            font-semibold
                                        "
                                        style="color:#1F4269;"
                                    >
                                        Desde
                                    </label>

                                    <input
                                        type="date"
                                        name="filter_date_from"
                                        id="filter_date_from"
                                        value="{{ request('filter_date_from') }}"
                                        class="
                                            h-10
                                            w-full
                                            rounded-lg
                                            border-gray-300
                                            text-sm
                                            shadow-sm
                                        "
                                    >

                                </div>


                                {{-- =====================================
                                     HASTA
                                ====================================== --}}

                                <div class="w-40">

                                    <label
                                        for="filter_date_to"
                                        class="
                                            mb-1.5
                                            block
                                            text-center
                                            text-xs
                                            font-semibold
                                        "
                                        style="color:#1F4269;"
                                    >
                                        Hasta
                                    </label>

                                    <input
                                        type="date"
                                        name="filter_date_to"
                                        id="filter_date_to"
                                        value="{{ request('filter_date_to') }}"
                                        class="
                                            h-10
                                            w-full
                                            rounded-lg
                                            border-gray-300
                                            text-sm
                                            shadow-sm
                                        "
                                    >

                                </div>


                                {{-- =====================================
                                     ACCIÓN

                                     Filtrar y Limpiar integrados
                                ====================================== --}}

                                <div class="filter-action-column">

                                    <label
                                        class="
                                            mb-1.5
                                            block
                                            text-center
                                            text-xs
                                            font-semibold
                                        "
                                        style="color:#6F4E37;"
                                    >
                                        Acción
                                    </label>


                                    <div class="filter-action-group">

                                        <button
                                            type="submit"
                                            class="
                                                filter-action-button
                                                filter-action-primary
                                            "
                                        >
                                            Filtrar
                                        </button>


                                        <a
                                            href="{{ route('questions.index') }}"
                                            class="
                                                filter-action-button
                                                filter-action-secondary
                                            "
                                        >
                                            Limpiar
                                        </a>

                                    </div>

                                </div>

                            </div>

                        </form>

                    </div>

                </div>


                {{-- ====================================================
                     TABLA
                ===================================================== --}}

                <div class="px-5 pb-5">

                    <div
                        class="
                            overflow-x-auto
                            rounded-xl
                            border
                        "
                        style="border-color:#DCE3EA;"
                    >

                        <table
                            class="
                                w-full
                                divide-y
                                divide-gray-200
                            "
                            id="questions-table"
                        >

                            {{-- =========================================
                                 ENCABEZADO NIVEL 1
                            ========================================== --}}

                            <thead style="background:#F4F7FA;">

                                <tr>

                                    <th
                                        rowspan="2"
                                        class="
                                            question-table-header
                                            question-col-code
                                        "
                                    >
                                        Código
                                    </th>


                                    <th
                                        rowspan="2"
                                        class="
                                            question-table-header
                                            question-col-career
                                        "
                                    >
                                        Carrera
                                    </th>


                                    @if(auth()->user()->role === 'administrador')

                                        <th
                                            rowspan="2"
                                            class="
                                                question-table-header
                                                question-col-author
                                            "
                                        >
                                            Autor
                                        </th>

                                    @endif


                                    <th
                                        rowspan="2"
                                        class="
                                            question-table-header
                                            question-col-date
                                        "
                                    >
                                        Fecha Creación
                                    </th>


                                    <th
                                        rowspan="2"
                                        class="
                                            question-table-header
                                            question-col-status
                                        "
                                    >
                                        Estado
                                    </th>


                                    <th
                                        colspan="4"
                                        class="
                                            question-table-header
                                            validation-main-header
                                        "
                                    >
                                        Acciones de Validación
                                    </th>


                                    <th
                                        rowspan="2"
                                        class="
                                            question-table-header
                                            question-col-management
                                        "
                                    >
                                        Gestión
                                    </th>

                                </tr>


                                {{-- =====================================
                                     SUBCOLUMNAS
                                ====================================== --}}

                                <tr class="validation-subheader-row">

                                    <th
                                        class="
                                            validation-subheader
                                            validation-model-col
                                        "
                                    >
                                        Modelo
                                    </th>


                                    <th
                                        class="
                                            validation-subheader
                                            validation-prompt-col
                                        "
                                    >
                                        Prompt
                                    </th>


                                    <th
                                        class="
                                            validation-subheader
                                            validation-run-col
                                        "
                                    >
                                        Validar
                                    </th>


                                    <th
                                        class="
                                            validation-subheader
                                            validation-compare-col
                                        "
                                    >
                                        Comparativa
                                    </th>

                                </tr>

                            </thead>


                            {{-- =========================================
                                 CUERPO
                            ========================================== --}}

                            <tbody
                                class="
                                    divide-y
                                    divide-gray-100
                                    bg-white
                                "
                            >

                                @forelse($questions as $question)

                                    <tr
                                        class="
                                            question-data-row
                                            transition
                                            hover:bg-gray-50
                                        "
                                    >

                                        {{-- =================================
                                             CÓDIGO
                                        ================================== --}}

                                        <td
                                            class="
                                                question-table-cell
                                                question-code-cell
                                            "
                                        >

                                            <div class="question-cell-content">

                                                <span
                                                    class="question-code"
                                                    title="{{ $question->code }}"
                                                >
                                                    {{ $question->code }}
                                                </span>

                                            </div>

                                        </td>


                                        {{-- =================================
                                             CARRERA
                                        ================================== --}}

                                        <td class="question-table-cell">

                                            <div class="question-cell-content">

                                                <span
                                                    class="
                                                        whitespace-nowrap
                                                        text-sm
                                                        font-medium
                                                    "
                                                    style="color:#1F4269;"
                                                >
                                                    {{
                                                        $question->career?->name
                                                        ?? 'N/A'
                                                    }}
                                                </span>

                                            </div>

                                        </td>


                                        {{-- =================================
                                             AUTOR
                                        ================================== --}}

                                        @if(auth()->user()->role === 'administrador')

                                            <td class="question-table-cell">

                                                <div class="question-cell-content">

                                                    <span
                                                        class="
                                                            text-sm
                                                            text-gray-700
                                                        "
                                                    >
                                                        {{
                                                            $question->author?->name
                                                            ?? 'N/A'
                                                        }}
                                                    </span>

                                                </div>

                                            </td>

                                        @endif


                                        {{-- =================================
                                             FECHA
                                        ================================== --}}

                                        <td class="question-table-cell">

                                            <div class="question-cell-content">

                                                <span class="question-date">
                                                    {{
                                                        $question->created_at
                                                            ? $question
                                                                ->created_at
                                                                ->format('d/m/Y H:i')
                                                            : 'N/A'
                                                    }}
                                                </span>

                                            </div>

                                        </td>


                                        {{-- =================================
                                             ESTADO
                                        ================================== --}}

                                        <td
                                            class="
                                                question-table-cell
                                                question-status-cell
                                            "
                                        >

                                            <div class="question-cell-content">

                                                @php

                                                    $statusStyle =
                                                        match($question->status) {

                                                            'aprobado'
                                                                => [
                                                                    'icon' => 'M5 12l4 4L19 6',
                                                                    'background' => '#EEF8F2',
                                                                    'color' => '#2E7D5A',
                                                                    'border' => '#BDDACB',
                                                                ],

                                                            'revisado_por_ai',
                                                            'revisado_comparativo'
                                                                => [
                                                                    'icon' => 'M3 4h12v15H3z M6 9h5 M14 14l2 2 5-6',
                                                                    'background' => '#EEF4FA',
                                                                    'color' => '#1F4269',
                                                                    'border' => '#CBD9E7',
                                                                ],

                                                            'borrador'
                                                                => [
                                                                    'icon' => 'M4 20l4-1L20 7l-3-3L5 16z M14 7l3 3',
                                                                    'background' => '#F1F3F5',
                                                                    'color' => '#5E6670',
                                                                    'border' => '#D7DCE1',
                                                                ],

                                                            'necesita_correccion'
                                                                => [
                                                                    'icon' => 'M12 3L2 20h20z M12 9v4 M12 16v1',
                                                                    'background' => '#FFF7E8',
                                                                    'color' => '#A7650C',
                                                                    'border' => '#E8C78D',
                                                                ],

                                                            'fallo_comparativo',
                                                            'rechazado',
                                                            'rechazado_permanentemente',
                                                            'error_validacion_ai'
                                                                => [
                                                                    'icon' => 'M5 5l14 14 M19 5L5 19',
                                                                    'background' => '#FFF0EF',
                                                                    'color' => '#B84236',
                                                                    'border' => '#EABDB8',
                                                                ],

                                                            'en_revision_humana'
                                                                => [
                                                                    'icon' => 'M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0z',
                                                                    'background' => '#F5EFEA',
                                                                    'color' => '#6F4E37',
                                                                    'border' => '#D8C9BE',
                                                                ],

                                                            'en_validacion_ai',
                                                            'en_validacion_comparativa'
                                                                => [
                                                                    'icon' => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18z M12 7v5l3 2',
                                                                    'background' => '#FFF7E8',
                                                                    'color' => '#A7650C',
                                                                    'border' => '#E8C78D',
                                                                ],

                                                            default
                                                                => [
                                                                    'icon' => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18z M12 11v5 M12 8v1',
                                                                    'background' => '#F3F4F6',
                                                                    'color' => '#4B5563',
                                                                    'border' => '#D1D5DB',
                                                                ],
                                                        };

                                                @endphp


                                                <span
                                                    class="question-status-pill"
                                                    style="
                                                        background:
                                                        {{ $statusStyle['background'] }};

                                                        color:
                                                        {{ $statusStyle['color'] }};

                                                        border-color:
                                                        {{ $statusStyle['border'] }};
                                                    "
                                                >
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none"
                                                         stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                                         stroke-linejoin="round" aria-hidden="true" focusable="false">
                                                        <path d="{{ $statusStyle['icon'] }}" />
                                                    </svg>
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
                                                @if($question->status === 'fallo_comparativo')
                                                    <small class="block text-xs">{{ $question->revision_feedback ?: 'La comparación no pudo completarse.' }}</small>
                                                @endif
                                                @if(auth()->user()->role === 'autor' && (int) $question->author_id === (int) auth()->id()
                                                    && in_array($question->status, ['rechazado', 'rechazado_permanentemente', 'necesita_correccion'], true))
                                                    <a href="{{ route('questions.show', $question) }}#dictamen-humano"
                                                       style="display:block;margin-top:6px;font-size:13px;font-weight:600;color:#1F4269;text-decoration:underline;">
                                                        {{ $question->status === 'necesita_correccion' ? 'Ver correcciones' : 'Ver motivo del rechazo' }}
                                                    </a>
                                                @endif

                                            </div>

                                        </td>


                                        {{-- =================================================
                                             EN REVISIÓN HUMANA

                                             NUEVA PRESENTACIÓN SOLICITADA

                                             - Icono Validar deshabilitado.
                                             - Nombre del validador asignado.
                                        ================================================== --}}

                                        @if(auth()->user()->role === 'administrador' && in_array($question->status, ['aprobado', 'rechazado'], true))
                                            <td colspan="4" class="question-table-cell">
                                                @if($question->status === 'aprobado')
                                                    <form method="POST" action="{{ route('admin.questions.activate', $question) }}">
                                                        @csrf @method('PATCH')
                                                        <button type="submit" class="rounded-lg border px-3 py-2 font-semibold text-green-800">Activar reactivo</button>
                                                    </form>
                                                @else
                                                    <details>
                                                        <summary class="cursor-pointer font-semibold text-red-800">Confirmar rechazo permanente</summary>
                                                        <form method="POST" action="{{ route('admin.questions.reject_permanently', $question) }}" class="mt-2 space-y-2">
                                                            @csrf @method('PATCH')
                                                            <textarea class="w-full rounded-lg" name="motivo" aria-label="Motivo del rechazo permanente" placeholder="Motivo para el autor" rows="2" required maxlength="2000"></textarea>
                                                            <label class="block"><input type="checkbox" name="confirmar" value="1" required> Confirmo el cierre definitivo de {{ $question->code }}</label>
                                                            <button class="rounded-lg border px-3 py-2 font-semibold text-red-800" type="submit">Cerrar definitivamente</button>
                                                        </form>
                                                    </details>
                                                @endif
                                            </td>
                                        @elseif($question->status === 'en_revision_humana')

                                            <td
                                                colspan="4"
                                                class="
                                                    question-table-cell
                                                    validation-empty-cell
                                                "
                                            >

                                                <div
                                                    class="
                                                        assigned-validator-notice
                                                    "
                                                >

                                                    {{-- =================
                                                         ICONO VALIDAR
                                                         DESHABILITADO
                                                    ================== --}}

                                                    <button
                                                        type="button"
                                                        disabled
                                                        aria-disabled="true"
                                                        title="Validación humana en proceso"
                                                        class="
                                                            disabled-validation-button
                                                        "
                                                    >

                                                        <svg
                                                            class="h-4 w-4"
                                                            fill="none"
                                                            stroke="currentColor"
                                                            viewBox="0 0 24 24"
                                                        >
                                                            <path
                                                                stroke-linecap="round"
                                                                stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                                                            />
                                                        </svg>

                                                    </button>


                                                    {{-- =================
                                                         TEXTO
                                                    ================== --}}

                                                    <span
                                                        class="
                                                            assigned-validator-label
                                                        "
                                                    >
                                                        A ser validado por
                                                    </span>


                                                    <strong
                                                        class="
                                                            assigned-validator-name
                                                        "
                                                    >
                                                        “{{
                                                            $question
                                                                ->assignedValidator
                                                                ?->name
                                                            ?? 'Validador no asignado'
                                                        }}”
                                                    </strong>

                                                </div>

                                            </td>


                                        {{-- =================================================
                                             AUTOR:
                                             VALIDACIÓN IA
                                        ================================================== --}}

                                        @elseif(
                                            auth()->user()->role === 'autor'
                                            &&
                                            in_array(
                                                $question->status,
                                                [
                                                    'borrador',
                                                    'necesita_correccion',
                                                    'fallo_comparativo',
                                                    'error_validacion_ai',
                                                ],
                                                true
                                            )
                                        )

                                            @can(
                                                'submitForValidation',
                                                $question
                                            )

                                                @php
                                                    $hasAiError = $question->status === 'error_validacion_ai';
                                                    $selectedEngine = $hasAiError ? $question->failedAiEngine() : 'chatgpt';
                                                    $validationFormId =
                                                        'validate-question-'
                                                        . $question->id;
                                                @endphp


                                                {{-- =====================
                                                     MODELO
                                                ====================== --}}

                                                <td
                                                    class="
                                                        question-table-cell
                                                        validation-cell
                                                        validation-model-cell
                                                    "
                                                >

                                                    <form
                                                        id="{{ $validationFormId }}"
                                                        action="{{
                                                            route(
                                                                'questions.submit',
                                                                $question
                                                            )
                                                        }}"
                                                        method="POST"
                                                    >
                                                        @csrf
                                                    </form>


                                                    <div class="question-cell-content">

                                                        <select
                                                            form="{{ $validationFormId }}"
                                                            name="ai_engine"
                                                            autocomplete="off"
                                                            aria-label="Modelo para {{ $question->code }}"
                                                            class="
                                                                validation-select
                                                                validation-model-select
                                                            "
                                                            title="Seleccionar motor de IA"
                                                            required
                                                        >

                                                            @if($hasAiError && $selectedEngine === null)
                                                                <option value="" selected disabled>Sin identificar</option>
                                                            @endif

                                                            <option value="chatgpt" @selected($selectedEngine === 'chatgpt')>
                                                                ChatGPT
                                                            </option>

                                                            <option value="gemini" @selected($selectedEngine === 'gemini')>
                                                                Gemini
                                                            </option>

                                                        </select>

                                                    </div>

                                                </td>


                                                {{-- =====================
                                                     PROMPT
                                                ====================== --}}

                                                <td
                                                    class="
                                                        question-table-cell
                                                        validation-cell
                                                        validation-prompt-cell
                                                    "
                                                >

                                                    <div class="question-cell-content">

                                                        <select
                                                            form="{{ $validationFormId }}"
                                                            name="prompt_id"
                                                            class="
                                                                validation-select
                                                                validation-prompt-select
                                                            "
                                                            title="Seleccionar prompt"
                                                        >

                                                            <option value="">
                                                                -- Prompt por Defecto --
                                                            </option>


                                                            @foreach(
                                                                $prompts ?? []
                                                                as $prompt
                                                            )

                                                                <option
                                                                    value="{{ $prompt->id }}"
                                                                >
                                                                    {{ $prompt->name }}
                                                                </option>

                                                            @endforeach

                                                        </select>

                                                    </div>

                                                </td>


                                                {{-- =====================
                                                     VALIDAR
                                                ====================== --}}

                                                <td
                                                    class="
                                                        question-table-cell
                                                        validation-cell
                                                        validation-run-cell
                                                    "
                                                >

                                                    <div class="question-cell-content">

                                                        <button
                                                            form="{{ $validationFormId }}"
                                                            type="submit"
                                                            title="Validar con motor seleccionado"
                                                            class="
                                                                validation-icon-button
                                                                inline-flex
                                                                items-center
                                                                justify-center
                                                                rounded-full
                                                                transition
                                                                hover:opacity-80
                                                            "
                                                            style="
                                                                background:#E6EEF6;
                                                                color:#1F4269;
                                                            "
                                                        >

                                                            <svg
                                                                class="h-4 w-4"
                                                                fill="currentColor"
                                                                viewBox="0 0 20 20"
                                                            >
                                                                <path
                                                                    fill-rule="evenodd"
                                                                    clip-rule="evenodd"
                                                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zM9.555 7.168A1 1 0 008 8v4a1 1 0 001.555.832l3-2a1 1 0 000-1.664l-3-2z"
                                                                />
                                                            </svg>

                                                        </button>

                                                    </div>

                                                </td>


                                                {{-- =====================
                                                     COMPARATIVA
                                                ====================== --}}

                                                <td
                                                    class="
                                                        question-table-cell
                                                        validation-cell
                                                        validation-compare-cell
                                                    "
                                                >

                                                    <div class="question-cell-content">

                                                        <form
                                                            action="{{
                                                                route(
                                                                    'questions.compare.submit',
                                                                    $question
                                                                )
                                                            }}"
                                                            method="POST"
                                                        >
                                                            @csrf


                                                            <button
                                                                type="submit"
                                                                title="Validación Comparativa"
                                                                class="
                                                                    validation-icon-button
                                                                    inline-flex
                                                                    items-center
                                                                    justify-center
                                                                    rounded-full
                                                                    transition
                                                                    hover:opacity-80
                                                                "
                                                                style="
                                                                    background:#F2ECE8;
                                                                    color:#6F4E37;
                                                                "
                                                            >

                                                                <svg
                                                                    class="h-4 w-4"
                                                                    fill="none"
                                                                    stroke="currentColor"
                                                                    viewBox="0 0 24 24"
                                                                >
                                                                    <path
                                                                        stroke-linecap="round"
                                                                        stroke-linejoin="round"
                                                                        stroke-width="2"
                                                                        d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"
                                                                    />
                                                                </svg>

                                                            </button>

                                                        </form>

                                                    </div>

                                                </td>

                                            @else

                                                <td
                                                    colspan="4"
                                                    class="
                                                        question-table-cell
                                                        validation-empty-cell
                                                    "
                                                >
                                                    <span
                                                        class="
                                                            text-xs
                                                            italic
                                                            text-gray-400
                                                        "
                                                    >
                                                        No autorizado
                                                    </span>
                                                </td>

                                            @endcan


                                        {{-- =========================================
                                             PROCESANDO IA
                                        ========================================== --}}

                                        @elseif(
                                            in_array(
                                                $question->status,
                                                [
                                                    'en_validacion_ai',
                                                    'en_validacion_comparativa',
                                                ],
                                                true
                                            )
                                        )

                                            <td
                                                colspan="4"
                                                class="
                                                    question-table-cell
                                                    validation-empty-cell
                                                "
                                            >

                                                <div class="question-cell-content">

                                                    <span
                                                        class="
                                                            inline-flex
                                                            items-center
                                                            gap-2
                                                            rounded-full
                                                            border
                                                            px-3
                                                            py-1.5
                                                            text-xs
                                                            font-semibold
                                                        "
                                                        style="
                                                            background:#FFF7E8;
                                                            color:#A7650C;
                                                            border-color:#E8C78D;
                                                        "
                                                    >

                                                        <svg
                                                            class="
                                                                h-4
                                                                w-4
                                                                animate-spin
                                                            "
                                                            fill="none"
                                                            viewBox="0 0 24 24"
                                                        >

                                                            <circle
                                                                class="opacity-25"
                                                                cx="12"
                                                                cy="12"
                                                                r="10"
                                                                stroke="currentColor"
                                                                stroke-width="4"
                                                            />

                                                            <path
                                                                class="opacity-75"
                                                                fill="currentColor"
                                                                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"
                                                            />

                                                        </svg>

                                                        Procesando

                                                    </span>

                                                </div>

                                            </td>


                                        {{-- =========================================
                                             ADMINISTRADOR
                                        ========================================== --}}

                                        @elseif(
                                            auth()->user()->role
                                                === 'administrador'
                                            &&
                                            in_array(
                                                $question->status,
                                                [
                                                    'revisado_por_ai',
                                                    'revisado_comparativo',
                                                    'pendiente_de_revision',
                                                ],
                                                true
                                            )
                                        )

                                            <td
                                                colspan="4"
                                                class="
                                                    question-table-cell
                                                    validation-empty-cell
                                                "
                                            >

                                                <div
                                                    class="
                                                        question-cell-content
                                                        gap-3
                                                    "
                                                >

                                                    @can('assignValidator', $question)
                                                        <div class="flex flex-wrap items-center justify-center gap-2">
                                                            <form method="POST" action="{{ route('admin.questions.assign_validator', $question) }}">
                                                                @csrf @method('PATCH')
                                                                <select required name="validator_id" aria-label="Validador de {{ $question->code }}" class="rounded-lg text-sm">
                                                                    <option value="">Seleccionar validador</option>
                                                                    @foreach(($reviewers ?? []) as $reviewer)
                                                                        @if(in_array((int) $reviewer->career_id, [(int) $question->career_id, 999999], true))
                                                                            <option value="{{ $reviewer->id }}">{{ $reviewer->name }}</option>
                                                                        @endif
                                                                    @endforeach
                                                                </select>
                                                                <button class="rounded-lg border p-2 text-sm" type="submit">{{ $question->assigned_validator_id ? 'Reasignar' : 'Asignar' }}</button>
                                                            </form>
                                                            @if($question->status !== 'pendiente_de_revision')
                                                                <form method="POST" action="{{ route('admin.questions.send_to_review', $question) }}">
                                                                    @csrf @method('PATCH')
                                                                    <button type="submit" class="rounded-lg border p-2 text-sm">Enviar a revisión</button>
                                                                </form>
                                                            @endif
                                                        </div>
                                                    @endcan

                                                    @can('review', $question)

                                                        <a
                                                            href="{{
                                                                route(
                                                                    'validations.review',
                                                                    $question
                                                                )
                                                            }}"
                                                            class="
                                                                inline-flex
                                                                items-center
                                                                justify-center
                                                                rounded-lg
                                                                px-3
                                                                py-1.5
                                                                text-xs
                                                                font-semibold
                                                                text-white
                                                                transition
                                                                hover:opacity-90
                                                            "
                                                            style="
                                                                background:#1F4269;
                                                            "
                                                        >
                                                            Validar
                                                        </a>

                                                    @endcan

                                                </div>

                                            </td>


                                        {{-- =========================================
                                             VALIDADOR
                                        ========================================== --}}

                                        @elseif(
                                            auth()->user()->role
                                                === 'validador'
                                            &&
                                            in_array(
                                                $question->status,
                                                [
                                                    'revisado_por_ai',
                                                    'revisado_comparativo',
                                                    'pendiente_de_revision',
                                                ],
                                                true
                                            )
                                        )

                                            <td
                                                colspan="4"
                                                class="
                                                    question-table-cell
                                                    validation-empty-cell
                                                "
                                            >

                                                <div class="question-cell-content">

                                                    @can('review', $question)

                                                        <a
                                                            href="{{
                                                                route(
                                                                    'validations.review',
                                                                    $question
                                                                )
                                                            }}"
                                                            class="
                                                                inline-flex
                                                                items-center
                                                                justify-center
                                                                rounded-lg
                                                                px-3
                                                                py-1.5
                                                                text-xs
                                                                font-semibold
                                                                text-white
                                                                transition
                                                                hover:opacity-90
                                                            "
                                                            style="
                                                                background:#1F4269;
                                                            "
                                                        >
                                                            Validar
                                                        </a>

                                                    @else

                                                        <span
                                                            class="
                                                                text-xs
                                                                italic
                                                                text-gray-400
                                                            "
                                                        >
                                                            No asignada
                                                        </span>

                                                    @endcan

                                                </div>

                                            </td>


                                        @else

                                            <td
                                                colspan="4"
                                                class="
                                                    question-table-cell
                                                    validation-empty-cell
                                                "
                                            >

                                                <span
                                                    class="
                                                        text-xs
                                                        italic
                                                        text-gray-400
                                                    "
                                                >
                                                    No hay acciones disponibles
                                                </span>

                                            </td>

                                        @endif


                                        {{-- =================================================
                                             GESTIÓN
                                        ================================================== --}}

                                        <td
                                            class="
                                                question-table-cell
                                                question-management-cell
                                            "
                                        >

                                            <div
                                                class="
                                                    question-cell-content
                                                    gap-2
                                                "
                                            >

                                                {{-- VER DETALLES --}}

                                                @can('view', $question)

                                                    <a
                                                        href="{{
                                                            route(
                                                                'questions.show',
                                                                $question
                                                            )
                                                        }}"
                                                        class="
                                                            management-icon
                                                            inline-flex
                                                            items-center
                                                            justify-center
                                                            rounded-full
                                                            transition
                                                            hover:bg-gray-100
                                                        "
                                                        style="color:#1F4269;"
                                                        title="Ver detalles"
                                                    >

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
                                                                d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                                                            />

                                                            <path
                                                                stroke-linecap="round"
                                                                stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
                                                            />
                                                        </svg>

                                                    </a>

                                                @endcan


                                                {{-- EDITAR --}}

                                                @can('update', $question)

                                                    <a
                                                        href="{{
                                                            route(
                                                                'questions.edit',
                                                                $question
                                                            )
                                                        }}"
                                                        class="
                                                            management-icon
                                                            inline-flex
                                                            items-center
                                                            justify-center
                                                            rounded-full
                                                            transition
                                                            hover:bg-gray-100
                                                        "
                                                        style="color:#6F4E37;"
                                                        title="Editar"
                                                    >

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
                                                                d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"
                                                            />
                                                        </svg>

                                                    </a>

                                                @endcan


                                                {{-- ELIMINAR --}}

                                                @can('delete', $question)

                                                    <button
                                                        type="button"
                                                        onclick="deleteQuestion(
                                                            {{ $question->id }}
                                                        )"
                                                        class="
                                                            management-icon
                                                            inline-flex
                                                            items-center
                                                            justify-center
                                                            rounded-full
                                                            text-red-600
                                                            transition
                                                            hover:bg-red-50
                                                        "
                                                        title="Eliminar"
                                                    >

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
                                                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"
                                                            />
                                                        </svg>

                                                    </button>

                                                @endcan

                                            </div>

                                        </td>

                                    </tr>


                                @empty

                                    <tr>

                                        <td
                                            colspan="{{
                                                auth()->user()->role
                                                    === 'administrador'
                                                        ? 10
                                                        : 9
                                            }}"
                                            class="
                                                px-6
                                                py-8
                                                text-center
                                                text-sm
                                                italic
                                                text-gray-500
                                            "
                                        >
                                            No se encontraron preguntas
                                            que coincidan con los filtros aplicados.
                                        </td>

                                    </tr>

                                @endforelse

                            </tbody>

                        </table>

                    </div>


                    {{-- =================================================
                         PAGINACIÓN
                    ================================================== --}}

                    <div class="mt-5">

                        {{
                            $questions
                                ->appends(request()->query())
                                ->links()
                        }}

                    </div>

                </div>

            </section>

        </div>

    </div>


    {{-- ================================================================
         ESTILOS
    ================================================================= --}}

    <style>

        /*
        |--------------------------------------------------------------------------
        | CONTENEDOR
        |--------------------------------------------------------------------------
        */

        #questions-main-container {
            width: 80% !important;
            margin-left: auto !important;
            margin-right: auto !important;
            box-sizing: border-box;
        }


        /*
        |--------------------------------------------------------------------------
        | ACCIÓN DE FILTROS
        |--------------------------------------------------------------------------
        |
        | Misma altura que los controles de fecha:
        |
        | 40px
        |
        */

        .filter-action-column {
            min-width: 225px;
        }


        .filter-action-group {
            display: flex;

            align-items: center;
            justify-content: center;

            gap: 10px;

            width: 100%;
            height: 40px;

            min-height: 40px;
            max-height: 40px;

            padding: 3px 8px;

            border:
                1px solid rgba(111, 78, 55, 0.14);

            border-radius: 10px;

            box-sizing: border-box;

            background-color: #F4EFEA;
        }


        .filter-action-button {
            display: inline-flex;

            align-items: center;
            justify-content: center;

            height: 28px;

            min-height: 28px;
            max-height: 28px;

            padding-left: 22px;
            padding-right: 22px;

            border-radius: 8px;

            font-size: 13px;
            font-weight: 600;

            line-height: 1;

            transition:
                opacity 0.15s ease,
                background-color 0.15s ease;

            box-sizing: border-box;
        }


        .filter-action-primary {
            border: 1px solid #1F4269;

            background-color: #1F4269;

            color: #FFFFFF;

            box-shadow:
                0 1px 2px rgba(31, 66, 105, 0.12);
        }


        .filter-action-primary:hover {
            opacity: 0.90;
        }


        .filter-action-secondary {
            border: 1px solid #BFCAD5;

            background-color: #FFFFFF;

            color: #1F4269;
        }


        .filter-action-secondary:hover {
            background-color: #F8FAFC;
        }


        /*
        |--------------------------------------------------------------------------
        | TABLA
        |--------------------------------------------------------------------------
        */

        #questions-table {
            width: 100%;

            border-collapse: collapse;

            table-layout: auto;
        }


        /*
        |--------------------------------------------------------------------------
        | LÍNEAS DE COLUMNAS
        |--------------------------------------------------------------------------
        */

        #questions-table th,
        #questions-table td {
            border-right:
                1px solid rgba(31, 66, 105, 0.07);
        }


        #questions-table th:last-child,
        #questions-table td:last-child {
            border-right: 0;
        }


        /*
        |--------------------------------------------------------------------------
        | CABECERAS
        |--------------------------------------------------------------------------
        */

        .question-table-header {
            padding: 9px 10px;

            text-align: center !important;
            vertical-align: middle;

            font-size: 11px;
            font-weight: 700;

            text-transform: uppercase;
            letter-spacing: 0.055em;

            white-space: nowrap;

            color: #1F4269;

            border-bottom:
                1px solid rgba(31, 66, 105, 0.09);
        }


        .validation-main-header {
            background-color: #EEF3F7;

            border-left:
                1px solid rgba(31, 66, 105, 0.12) !important;

            border-right:
                1px solid rgba(31, 66, 105, 0.12) !important;
        }


        .validation-subheader-row {
            background-color: #F8FAFC;
        }


        .validation-subheader {
            padding: 6px 8px;

            text-align: center;
            vertical-align: middle;

            font-size: 10px;
            font-weight: 700;

            text-transform: uppercase;
            letter-spacing: 0.04em;

            white-space: nowrap;

            color: #6B7280;

            border-bottom:
                1px solid rgba(31, 66, 105, 0.08);
        }


        /*
        |--------------------------------------------------------------------------
        | CELDAS
        |--------------------------------------------------------------------------
        */

        .question-table-cell {
            padding: 8px 9px;

            text-align: center !important;

            vertical-align: middle;
        }


        .question-data-row {
            min-height: 50px;
        }


        .question-cell-content {
            display: flex;

            width: 100%;

            align-items: center;
            justify-content: center;

            margin-left: auto;
            margin-right: auto;

            text-align: center;
        }


        /*
        |--------------------------------------------------------------------------
        | CÓDIGO
        |--------------------------------------------------------------------------
        */

        .question-code-cell {
            min-width: 205px;
        }


        .question-code {
            display: inline-block;

            font-family:
                ui-monospace,
                SFMono-Regular,
                Menlo,
                Monaco,
                Consolas,
                "Liberation Mono",
                "Courier New",
                monospace;

            font-size: 11px;

            font-weight: 700;

            line-height: 1.2;

            color: #1F4269;

            white-space: nowrap !important;

            word-break: normal !important;

            overflow-wrap: normal !important;
        }


        /*
        |--------------------------------------------------------------------------
        | FECHA
        |--------------------------------------------------------------------------
        */

        .question-date {
            font-size: 12px;

            line-height: 1.2;

            white-space: nowrap;

            color: #5F6873;
        }


        /*
        |--------------------------------------------------------------------------
        | ESTADO
        |--------------------------------------------------------------------------
        */

        .question-status-cell {
            min-width: 125px;

            padding-left: 14px;

            padding-right: 14px;
        }


        .question-status-pill svg { flex-shrink: 0; }

        .question-status-pill {
            gap: 5px;
            display: inline-flex;

            align-items: center;

            justify-content: center;

            min-width: 82px;

            padding: 5px 10px;

            border: 1px solid;

            border-radius: 9999px;

            font-size: 11px;

            font-weight: 600;

            line-height: 1.15;

            white-space: normal;

            text-align: center;
        }


        /*
        |--------------------------------------------------------------------------
        | EN REVISIÓN HUMANA
        |--------------------------------------------------------------------------
        */

        .assigned-validator-notice {
            display: inline-flex;

            align-items: center;

            justify-content: center;

            gap: 8px;

            min-height: 34px;

            padding: 4px 12px;

            border:
                1px solid rgba(111, 78, 55, 0.15);

            border-radius: 10px;

            background-color: #F8F5F2;
        }


        .disabled-validation-button {
            display: inline-flex;

            align-items: center;

            justify-content: center;

            width: 29px;

            height: 29px;

            flex: 0 0 29px;

            border:
                1px solid #D7DCE1;

            border-radius: 50%;

            background-color: #EEF0F2;

            color: #9CA3AF;

            cursor: not-allowed;

            opacity: 0.85;
        }


        .assigned-validator-label {
            font-size: 11px;

            font-weight: 500;

            white-space: nowrap;

            color: #6B7280;
        }


        .assigned-validator-name {
            font-size: 11px;

            font-weight: 700;

            white-space: nowrap;

            color: #6F4E37;
        }


        /*
        |--------------------------------------------------------------------------
        | VALIDACIÓN
        |--------------------------------------------------------------------------
        */

        .validation-model-cell {
            border-left:
                1px solid rgba(31, 66, 105, 0.13) !important;
        }


        .validation-cell {
            padding-left: 8px;

            padding-right: 8px;
        }


        .validation-empty-cell {
            border-left:
                1px solid rgba(31, 66, 105, 0.13) !important;

            border-right:
                1px solid rgba(31, 66, 105, 0.13) !important;
        }


        .validation-model-col,
        .validation-model-cell {
            min-width: 105px;
        }


        .validation-prompt-col,
        .validation-prompt-cell {
            min-width: 190px;
        }


        .validation-run-col,
        .validation-run-cell {
            width: 65px;

            min-width: 65px;
        }


        .validation-compare-col,
        .validation-compare-cell {
            width: 85px;

            min-width: 85px;
        }


        /*
        |--------------------------------------------------------------------------
        | SELECTS VALIDACIÓN
        |--------------------------------------------------------------------------
        */

        .validation-select {
            height: 32px;

            border:
                1px solid #D1D5DB;

            border-radius: 8px;

            background-color: #FFFFFF;

            padding-top: 2px;

            padding-bottom: 2px;

            font-size: 11px;

            color: #374151;

            box-shadow:
                0 1px 2px rgba(0, 0, 0, 0.03);
        }


        .validation-model-select {
            width: 100px;
        }


        .validation-prompt-select {
            width: 185px;
        }


        .validation-icon-button {
            width: 30px;

            height: 30px;

            flex: 0 0 30px;
        }


        /*
        |--------------------------------------------------------------------------
        | GESTIÓN
        |--------------------------------------------------------------------------
        */

        .question-management-cell {
            min-width: 115px;

            padding-left: 16px;

            border-left:
                1px solid rgba(31, 66, 105, 0.13) !important;
        }


        .management-icon {
            width: 29px;

            height: 29px;

            flex: 0 0 29px;
        }


        /*
        |--------------------------------------------------------------------------
        | ANCHOS PRINCIPALES
        |--------------------------------------------------------------------------
        */

        .question-col-code {
            min-width: 205px;
        }


        .question-col-career {
            min-width: 105px;
        }


        .question-col-author {
            min-width: 145px;
        }


        .question-col-date {
            min-width: 125px;
        }


        .question-col-status {
            min-width: 125px;
        }


        .question-col-management {
            min-width: 115px;
        }


        /*
        |--------------------------------------------------------------------------
        | FOCUS
        |--------------------------------------------------------------------------
        */

        select:focus,
        input[type="date"]:focus {
            border-color:
                #1F4269 !important;

            --tw-ring-color:
                rgba(31, 66, 105, 0.20) !important;
        }

    </style>


    {{-- ================================================================
         JAVASCRIPT
    ================================================================= --}}

    @push('scripts')

        <script>

            function createAndSubmitForm(
                actionUrl,
                method = 'POST',
                confirmationMessage = null
            ) {

                if (
                    confirmationMessage
                    &&
                    !confirm(confirmationMessage)
                ) {
                    return;
                }


                const form =
                    document.createElement('form');

                form.method = 'POST';

                form.action = actionUrl;

                form.style.display = 'none';


                const csrfMeta =
                    document.querySelector(
                        'meta[name="csrf-token"]'
                    );


                if (!csrfMeta) {

                    console.error(
                        'No se encontró la meta tag CSRF.'
                    );

                    alert(
                        'Error de seguridad. No se puede procesar la solicitud.'
                    );

                    return;

                }


                const csrfInput =
                    document.createElement('input');

                csrfInput.type = 'hidden';

                csrfInput.name = '_token';

                csrfInput.value =
                    csrfMeta.content;

                form.appendChild(
                    csrfInput
                );


                if (
                    method.toUpperCase()
                    !== 'POST'
                ) {

                    const methodInput =
                        document.createElement('input');

                    methodInput.type =
                        'hidden';

                    methodInput.name =
                        '_method';

                    methodInput.value =
                        method.toUpperCase();

                    form.appendChild(
                        methodInput
                    );

                }


                document.body.appendChild(
                    form
                );

                form.submit();

            }


            function deleteQuestion(
                questionId
            ) {

                const url =
                    `{{ url('questions') }}/${questionId}`;


                createAndSubmitForm(
                    url,
                    'DELETE',
                    '¿Estás seguro de que quieres eliminar esta pregunta? Esta acción es irreversible.'
                );

            }

        </script>

    @endpush

</x-app-layout>