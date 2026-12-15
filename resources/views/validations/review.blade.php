<x-app-layout>

    {{-- ================================================================
         PALETA INSTITUCIONAL

         Azul dominante:      #1F4269
         Marrón secundario:   #6F4E37
         Blanco:              #FFFFFF
         Verde auxiliar:      #2E7D5A
         Ámbar auxiliar:      #D8922E
    ================================================================= --}}

    <x-slot name="header">

        <div
            style="
                width:70%;
                margin-left:auto;
                margin-right:auto;
                box-sizing:border-box;
            "
        >

            <h2
                class="text-xl font-semibold leading-tight"
                style="color:#1F4269;"
            >
                Validador Reactivos
            </h2>

            <p class="mt-1 text-sm text-gray-500">
                Revisa la pregunta y la evaluación de la IA
                antes de emitir tu decisión final.
            </p>

        </div>

    </x-slot>


    <div
        class="min-h-screen py-6"
        style="background:#F7F8FA;"
    >

        {{-- ============================================================
             CONTENEDOR PRINCIPAL

             15 % izquierda
             70 % contenido
             15 % derecha
        ============================================================= --}}

        <main
            id="validation-review-container"
            style="
                width:70%;
                max-width:none;
                margin-left:auto;
                margin-right:auto;
                box-sizing:border-box;
            "
        >

            {{-- ========================================================
                 MENSAJES
            ======================================================== --}}

            @if(session('status'))

                <div
                    class="
                        mb-5
                        rounded-xl
                        border
                        px-5
                        py-4
                        text-sm
                        shadow-sm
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
                        mb-5
                        rounded-xl
                        border
                        border-red-200
                        bg-red-50
                        px-5
                        py-4
                        text-sm
                        text-red-700
                        shadow-sm
                    "
                >
                    {{ session('error') }}
                </div>

            @endif


            @if($errors->any())

                <div
                    class="
                        mb-5
                        rounded-xl
                        border
                        border-red-200
                        bg-red-50
                        px-5
                        py-4
                        shadow-sm
                    "
                >

                    <p class="mb-2 font-semibold text-red-700">
                        Revisa los datos de la validación:
                    </p>

                    <ul
                        class="
                            list-inside
                            list-disc
                            space-y-1
                            text-sm
                            text-red-700
                        "
                    >

                        @foreach($errors->all() as $error)

                            <li>
                                {{ $error }}
                            </li>

                        @endforeach

                    </ul>

                </div>

            @endif


            {{-- ========================================================
                 VOLVER
            ======================================================== --}}

            <div class="mb-5">

                <a
                    href="{{ route('validations.index') }}"
                    class="
                        inline-flex
                        items-center
                        gap-2
                        text-sm
                        font-medium
                        transition
                        hover:opacity-70
                    "
                    style="color:#1F4269;"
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
                            d="M15 19l-7-7 7-7"
                        />
                    </svg>

                    Volver

                </a>

            </div>


            {{-- ========================================================
                 1. PREGUNTA Y OPCIONES
            ======================================================== --}}

            <section
                class="
                    mb-5
                    overflow-hidden
                    rounded-2xl
                    border
                    bg-white
                    shadow-sm
                "
                style="border-color:#CBD7E4;"
            >

                {{-- CABECERA --}}

                <div
                    class="
                        flex
                        flex-wrap
                        items-center
                        gap-4
                        border-b
                        px-6
                        py-5
                    "
                    style="
                        border-color:#D6E0EA;
                        background:#F5F8FB;
                    "
                >

                    <div
                        class="
                            flex
                            h-11
                            w-11
                            shrink-0
                            items-center
                            justify-center
                            rounded-full
                            text-lg
                            font-bold
                            text-white
                        "
                        style="background:#1F4269;"
                    >
                        ?
                    </div>


                    <h2
                        class="text-lg font-bold"
                        style="color:#1F4269;"
                    >
                        1. Pregunta y opciones
                    </h2>


                    <span
                        class="
                            rounded-md
                            px-3
                            py-1
                            text-xs
                            font-medium
                        "
                        style="
                            background:#E6EEF6;
                            color:#1F4269;
                        "
                    >
                        Opción múltiple
                    </span>

                </div>


                {{-- ====================================================
                     METADATOS
                ===================================================== --}}

                <div
                    class="overflow-x-auto border-b"
                    style="
                        border-color:#E0E6EC;
                        background:#FAFBFC;
                    "
                >

                    <div
                        class="
                            flex
                            min-w-max
                            items-center
                            justify-between
                            gap-5
                            px-7
                            py-4
                        "
                    >

                        {{-- CARRERA --}}

                        <div class="flex min-w-[145px] items-center gap-3">

                            <svg
                                class="h-5 w-5 shrink-0"
                                style="color:#1F4269;"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5s3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18s-3.332.477-4.5 1.253"
                                />
                            </svg>

                            <div>

                                <div class="text-xs text-gray-500">
                                    Carrera
                                </div>

                                <div
                                    class="mt-0.5 text-sm font-bold"
                                    style="color:#1F4269;"
                                >
                                    {{
                                        $question->career?->name
                                        ?? 'No especificada'
                                    }}
                                </div>

                            </div>

                        </div>


                        <div
                            class="h-9 border-l"
                            style="border-color:#DCE3E9;"
                        ></div>


                        {{-- TEMA --}}

                        <div class="flex min-w-[145px] items-center gap-3">

                            <svg
                                class="h-5 w-5 shrink-0"
                                style="color:#1F4269;"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M7 7h.01M3 11l8.586-8.586a2 2 0 012.828 0l7.172 7.172a2 2 0 010 2.828L13 21H3v-10z"
                                />
                            </svg>

                            <div>

                                <div class="text-xs text-gray-500">
                                    Tema
                                </div>

                                <div
                                    class="mt-0.5 text-sm font-bold"
                                    style="color:#1F4269;"
                                >
                                    {{ $question->tema ?: 'No especificado' }}
                                </div>

                            </div>

                        </div>


                        <div
                            class="h-9 border-l"
                            style="border-color:#DCE3E9;"
                        ></div>


                        {{-- DIFICULTAD --}}

                        <div class="flex min-w-[130px] items-center gap-3">

                            <svg
                                class="h-5 w-5 shrink-0"
                                style="color:#1F4269;"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M3 12h3m3 0h3m3 0h6M6 9v6m6-9v12m6-15v18"
                                />
                            </svg>

                            <div>

                                <div class="text-xs text-gray-500">
                                    Dificultad
                                </div>

                                <div
                                    class="mt-0.5 text-sm font-bold"
                                    style="color:#1F4269;"
                                >
                                    {{
                                        $question->grado_dificultad
                                            ? ucfirst(
                                                str_replace(
                                                    '_',
                                                    ' ',
                                                    $question->grado_dificultad
                                                )
                                            )
                                            : 'No especificada'
                                    }}
                                </div>

                            </div>

                        </div>


                        <div
                            class="h-9 border-l"
                            style="border-color:#DCE3E9;"
                        ></div>


                        {{-- AUTOR --}}

                        <div class="flex min-w-[175px] items-center gap-3">

                            <svg
                                class="h-5 w-5 shrink-0"
                                style="color:#1F4269;"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M5.121 17.804A9 9 0 1118.879 17.804M15 11a3 3 0 11-6 0 3 3 0 016 0z"
                                />
                            </svg>

                            <div>

                                <div class="text-xs text-gray-500">
                                    Autor
                                </div>

                                <div
                                    class="mt-0.5 text-sm font-bold"
                                    style="color:#1F4269;"
                                >
                                    {{
                                        $question->author?->name
                                        ?? 'No disponible'
                                    }}
                                </div>

                            </div>

                        </div>


                        <div
                            class="h-9 border-l"
                            style="border-color:#DCE3E9;"
                        ></div>


                        {{-- FECHA --}}

                        <div class="flex min-w-[160px] items-center gap-3">

                            <svg
                                class="h-5 w-5 shrink-0"
                                style="color:#1F4269;"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M8 7V3m8 4V3M5 11h14M5 5h14a2 2 0 012 2v12a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2z"
                                />
                            </svg>

                            <div>

                                <div class="text-xs text-gray-500">
                                    Fecha
                                </div>

                                <div
                                    class="mt-0.5 text-sm font-bold"
                                    style="color:#1F4269;"
                                >
                                    {{
                                        $question->created_at
                                            ? $question
                                                ->created_at
                                                ->format('d/m/Y H:i')
                                            : 'No disponible'
                                    }}
                                </div>

                            </div>

                        </div>

                    </div>

                </div>


                {{-- ====================================================
                     ENUNCIADO Y OPCIONES
                ===================================================== --}}

                <div class="p-7">

                    <div class="mb-6">

                        <div
                            class="
                                mb-2
                                text-xs
                                font-semibold
                                uppercase
                                tracking-wide
                                text-gray-500
                            "
                        >
                            Enunciado
                        </div>


                        <x-question-stem :question="$question" />

                    </div>


                    <div class="space-y-3">

                        @forelse(
                            $question->options->values()
                            as $index => $option
                        )

                            @php
                                $letter = chr(65 + $index);
                            @endphp


                            <article
                                class="
                                    rounded-xl
                                    border
                                    bg-white
                                    px-4
                                    py-3.5
                                "
                                style="
                                    border-color:
                                    {{
                                        $option->is_correct
                                            ? '#B7D4C5'
                                            : '#D6DEE7'
                                    }};
                                "
                            >

                                <div class="flex items-start gap-4">

                                    {{-- RADIO + CORRECTA --}}

                                    <div
                                        class="
                                            flex
                                            w-[82px]
                                            shrink-0
                                            flex-col
                                            items-center
                                            gap-2
                                        "
                                    >

                                        <div
                                            class="
                                                flex
                                                h-6
                                                w-6
                                                items-center
                                                justify-center
                                                rounded-full
                                                border-2
                                            "
                                            style="
                                                border-color:
                                                {{
                                                    $option->is_correct
                                                        ? '#2E7D5A'
                                                        : '#1F4269'
                                                }};
                                            "
                                        >

                                            @if($option->is_correct)

                                                <span
                                                    class="
                                                        h-3
                                                        w-3
                                                        rounded-full
                                                    "
                                                    style="background:#2E7D5A;"
                                                ></span>

                                            @endif

                                        </div>


                                        @if($option->is_correct)

                                            <span
                                                class="
                                                    inline-flex
                                                    items-center
                                                    justify-center
                                                    whitespace-nowrap
                                                    rounded-full
                                                    border
                                                    px-2
                                                    py-1
                                                    text-[10px]
                                                    font-semibold
                                                "
                                                style="
                                                    border-color:#B8D7C8;
                                                    background:#F1F8F4;
                                                    color:#2E7D5A;
                                                "
                                            >
                                                ✓ Correcta
                                            </span>

                                        @endif

                                    </div>


                                    {{-- LETRA --}}

                                    <div
                                        class="
                                            flex
                                            h-7
                                            w-7
                                            shrink-0
                                            items-center
                                            justify-center
                                            rounded-md
                                            text-sm
                                            font-bold
                                        "
                                        style="
                                            background:#EAF1F7;
                                            color:#1F4269;
                                        "
                                    >
                                        {{ $letter }}
                                    </div>


                                    {{-- TEXTO --}}

                                    <div class="min-w-0 flex-1">

                                        <p
                                            class="
                                                text-sm
                                                leading-6
                                                text-gray-800
                                            "
                                        >
                                            {{ $option->option_text }}
                                        </p>


                                        @if(filled($option->argumentation))

                                            <div
                                                class="
                                                    mt-2
                                                    border-l-2
                                                    pl-3
                                                    text-xs
                                                    leading-5
                                                    text-gray-500
                                                "
                                                style="border-color:#D3DCE5;"
                                            >

                                                <span
                                                    class="font-semibold"
                                                    style="color:#6F4E37;"
                                                >
                                                    Argumentación:
                                                </span>

                                                {{ $option->argumentation }}

                                            </div>

                                        @else

                                            <div
                                                class="
                                                    mt-2
                                                    border-l-2
                                                    pl-3
                                                    text-xs
                                                    italic
                                                    leading-5
                                                    text-gray-400
                                                "
                                                style="border-color:#D3DCE5;"
                                            >
                                                Sin argumentación registrada.
                                            </div>

                                        @endif

                                    </div>

                                </div>

                            </article>

                        @empty

                            <div
                                class="
                                    rounded-lg
                                    bg-gray-50
                                    p-4
                                    text-sm
                                    text-gray-500
                                "
                            >
                                No existen opciones registradas.
                            </div>

                        @endforelse

                    </div>

                </div>

            </section>


            {{-- ========================================================
                 BIBLIOGRAFÍA
            ======================================================== --}}

            @if(filled($question->bibliography))

                <section
                    class="
                        mb-5
                        overflow-hidden
                        rounded-2xl
                        border
                        bg-white
                        shadow-sm
                    "
                    style="border-color:#D8CCC3;"
                >

                    <div
                        class="
                            flex
                            items-center
                            gap-3
                            border-b
                            px-6
                            py-4
                        "
                        style="
                            border-color:#E4DAD3;
                            background:#FBF8F5;
                        "
                    >

                        <div
                            class="
                                flex
                                h-9
                                w-9
                                items-center
                                justify-center
                                rounded-lg
                            "
                            style="
                                background:#F2ECE8;
                                color:#6F4E37;
                            "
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
                                    d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5s3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18s-3.332.477-4.5 1.253"
                                />
                            </svg>

                        </div>


                        <div>

                            <h2
                                class="text-sm font-bold"
                                style="color:#6F4E37;"
                            >
                                Bibliografía del reactivo
                            </h2>

                            <p class="mt-0.5 text-xs text-gray-500">
                                Referencia registrada por el autor.
                            </p>

                        </div>

                    </div>


                    <div
                        class="
                            px-6
                            py-5
                            text-sm
                            leading-6
                            text-gray-600
                        "
                    >
                        {!! nl2br(e($question->bibliography)) !!}
                    </div>

                </section>

            @endif


            {{-- ========================================================
                 FORMULARIO
            ======================================================== --}}

            <form
                method="POST"
                action="{{
                    route(
                        'validations.process_review',
                        $question
                    )
                }}"
            >

                @csrf

                @include('validations.originality', ['result' => $originality])


                {{-- ====================================================
                     2. EVALUACIÓN IA
                ==================================================== --}}

                <section
                    class="
                        mb-5
                        overflow-hidden
                        rounded-2xl
                        border
                        bg-white
                        shadow-sm
                    "
                    style="border-color:#BFD8CD;"
                >

                    {{-- CABECERA --}}

                    <div
                        class="
                            border-b
                            px-6
                            py-5
                        "
                        style="
                            border-color:#D2E5DC;
                            background:#F3F8F5;
                        "
                    >

                        <div class="flex items-center gap-4">

                            <div
                                class="
                                    flex
                                    h-11
                                    w-11
                                    items-center
                                    justify-center
                                    rounded-full
                                    text-xs
                                    font-bold
                                    text-white
                                "
                                style="background:#2E7D5A;"
                            >
                                IA
                            </div>


                            <div>

                                <div
                                    class="
                                        flex
                                        flex-wrap
                                        items-center
                                        gap-3
                                    "
                                >

                                    <h2
                                        class="text-lg font-bold"
                                        style="color:#245E45;"
                                    >
                                        2. Evaluación de la IA
                                    </h2>


                                    @if($aiValidation)

                                        <span
                                            class="
                                                rounded-full
                                                px-3
                                                py-1
                                                text-xs
                                                font-semibold
                                            "
                                            style="
                                                background:#E1F0E8;
                                                color:#2E7D5A;
                                            "
                                        >
                                            {{
                                                strtoupper(
                                                    $aiValidation->ai_engine
                                                    ?? 'IA'
                                                )
                                            }}
                                        </span>

                                    @endif

                                </div>


                                <p class="mt-1 text-xs text-gray-500">
                                    La IA presenta una propuesta técnica
                                    para apoyar el análisis del validador.
                                </p>

                            </div>

                        </div>

                    </div>


                    <div class="p-6">

                        @if(!$aiValidation)

                            <div
                                class="
                                    rounded-xl
                                    border
                                    px-5
                                    py-4
                                    text-sm
                                "
                                style="
                                    border-color:#E8D4B1;
                                    background:#FFF8EC;
                                    color:#8A5B15;
                                "
                            >
                                No existe una evaluación de IA
                                registrada para esta pregunta.
                            </div>

                        @else

                            {{-- RESUMEN --}}

                            <div
                                class="
                                    mb-5
                                    flex
                                    flex-wrap
                                    items-center
                                    gap-3
                                "
                            >

                                <span class="text-sm text-gray-500">
                                    Motor:
                                </span>

                                <strong
                                    class="text-sm"
                                    style="color:#2E7D5A;"
                                >
                                    {{
                                        strtoupper(
                                            $aiValidation->ai_engine
                                            ?? 'IA'
                                        )
                                    }}
                                </strong>


                                <span
                                    class="h-4 border-l"
                                    style="border-color:#D1D5DB;"
                                ></span>


                                <span class="text-sm text-gray-500">
                                    Criterios:
                                </span>

                                <strong
                                    class="text-sm"
                                    style="color:#2E7D5A;"
                                >
                                    {{
                                        $aiValidation
                                            ->responses
                                            ->count()
                                    }}
                                </strong>

                            </div>


                            {{-- =================================================
                                 CRITERIOS
                            ================================================= --}}

                            <div class="space-y-3">

                                @foreach($criteria as $criterion)

                                    @php

                                        $aiResponse =
                                            $aiValidation
                                                ->responses
                                                ->firstWhere(
                                                    'criterion_id',
                                                    $criterion->id
                                                );

                                        $aiValue =
                                            $aiResponse?->response;

                                        $aiComment =
                                            $aiResponse?->comment;


                                        /*
                                        |--------------------------------------------------------------------------
                                        | DECISIÓN HUMANA SIN PRESELECCIÓN
                                        |--------------------------------------------------------------------------
                                        */

                                        $humanValue = old(
                                            "criteria.{$criterion->id}"
                                        );


                                        $responseStyle =
                                            match($aiValue) {

                                                'si' => [
                                                    'background' => '#EEF8F2',
                                                    'color' => '#2E7D5A',
                                                    'border' => '#BDDACB',
                                                ],

                                                'no' => [
                                                    'background' => '#FFF0EF',
                                                    'color' => '#B84236',
                                                    'border' => '#EABDB8',
                                                ],

                                                'adecuar' => [
                                                    'background' => '#FFF7E8',
                                                    'color' => '#A7650C',
                                                    'border' => '#E8C78D',
                                                ],

                                                default => [
                                                    'background' => '#F3F4F6',
                                                    'color' => '#4B5563',
                                                    'border' => '#D1D5DB',
                                                ],
                                            };

                                    @endphp


                                    <article
                                        class="
                                            criterion-card
                                            overflow-hidden
                                            rounded-xl
                                            border
                                            bg-white
                                        "
                                        style="border-color:#D9E4DE;"
                                    >

                                        {{-- =================================
                                             FILA ÚNICA

                                             1. ARGUMENTACIÓN / CRITERIO
                                             2. DECISIÓN DEL VALIDADOR
                                             3. IA PROPONE + FUNDAMENTACIÓN
                                        ================================== --}}

                                        <div class="criterion-grid">

                                            {{-- =========================
                                                 1. ARGUMENTACIÓN / CRITERIO
                                            ========================== --}}

                                            <div class="criterion-content">

                                                <div
                                                    class="
                                                        mb-2
                                                        inline-flex
                                                        rounded-md
                                                        px-2.5
                                                        py-1
                                                        text-xs
                                                        font-bold
                                                        uppercase
                                                        tracking-wide
                                                    "
                                                    style="
                                                        background:#E2F0E8;
                                                        color:#2E7D5A;
                                                    "
                                                >
                                                    {{
                                                        ucfirst(
                                                            $criterion->category
                                                        )
                                                    }}
                                                </div>


                                                <p
                                                    class="
                                                        text-sm
                                                        font-semibold
                                                        leading-6
                                                        text-gray-800
                                                    "
                                                >
                                                    {{ $criterion->text }}
                                                </p>

                                            </div>


                                            {{-- =========================
                                                 2. DECISIÓN DEL VALIDADOR
                                            ========================== --}}

                                            <div class="criterion-human">

                                                <div
                                                    class="
                                                        mb-2
                                                        inline-flex
                                                        rounded-md
                                                        px-2.5
                                                        py-1
                                                        text-xs
                                                        font-bold
                                                        tracking-wide
                                                    "
                                                    style="
                                                        background:#F2ECE8;
                                                        color:#6F4E37;
                                                    "
                                                >
                                                    Decisión del validador
                                                </div>


                                                <div
                                                    class="
                                                        validator-radio-group
                                                        flex
                                                        items-center
                                                        justify-center
                                                        gap-3
                                                        rounded-lg
                                                        border
                                                        bg-white
                                                        px-3
                                                        py-3
                                                    "
                                                    style="
                                                        border-color:#DDD6D0;
                                                    "
                                                >

                                                    {{-- SÍ --}}

                                                    <label
                                                        class="
                                                            validator-radio-option
                                                            cursor-pointer
                                                        "
                                                    >

                                                        <input
                                                            type="radio"
                                                            name="criteria[{{ $criterion->id }}]"
                                                            value="si"
                                                            class="validator-radio"
                                                            @checked(
                                                                $humanValue === 'si'
                                                            )
                                                            required
                                                        >

                                                        <span>
                                                            Sí
                                                        </span>

                                                    </label>


                                                    {{-- NO --}}

                                                    <label
                                                        class="
                                                            validator-radio-option
                                                            cursor-pointer
                                                        "
                                                    >

                                                        <input
                                                            type="radio"
                                                            name="criteria[{{ $criterion->id }}]"
                                                            value="no"
                                                            class="validator-radio"
                                                            @checked(
                                                                $humanValue === 'no'
                                                            )
                                                            required
                                                        >

                                                        <span>
                                                            No
                                                        </span>

                                                    </label>


                                                    {{-- ADECUAR --}}

                                                    <label
                                                        class="
                                                            validator-radio-option
                                                            cursor-pointer
                                                        "
                                                    >

                                                        <input
                                                            type="radio"
                                                            name="criteria[{{ $criterion->id }}]"
                                                            value="adecuar"
                                                            class="validator-radio"
                                                            @checked(
                                                                $humanValue === 'adecuar'
                                                            )
                                                            required
                                                        >

                                                        <span>
                                                            Adecuar
                                                        </span>

                                                    </label>

                                                </div>

                                            </div>


                                            {{-- =========================
                                                 3. IA PROPONE
                                                 + FUNDAMENTACIÓN
                                            ========================== --}}

                                            <div class="criterion-ai">

                                                {{-- PROPUESTA --}}

                                                <div
                                                    class="
                                                        flex
                                                        items-center
                                                        gap-3
                                                    "
                                                >

                                                    <span
                                                        class="
                                                            inline-flex
                                                            whitespace-nowrap
                                                            rounded-md
                                                            px-2.5
                                                            py-1
                                                            text-xs
                                                            font-bold
                                                            tracking-wide
                                                        "
                                                        style="
                                                            background:#E6EEF6;
                                                            color:#1F4269;
                                                        "
                                                    >
                                                        IA propone al validador
                                                    </span>


                                                    <span
                                                        class="
                                                            inline-flex
                                                            min-w-[58px]
                                                            items-center
                                                            justify-center
                                                            rounded-full
                                                            border
                                                            px-3
                                                            py-1.5
                                                            text-xs
                                                            font-bold
                                                            uppercase
                                                        "
                                                        style="
                                                            background:
                                                            {{
                                                                $responseStyle[
                                                                    'background'
                                                                ]
                                                            }};

                                                            color:
                                                            {{
                                                                $responseStyle[
                                                                    'color'
                                                                ]
                                                            }};

                                                            border-color:
                                                            {{
                                                                $responseStyle[
                                                                    'border'
                                                                ]
                                                            }};
                                                        "
                                                    >
                                                        {{ $aiValue ?? 'N/A' }}
                                                    </span>

                                                </div>


                                                {{-- FUNDAMENTACIÓN DENTRO DE IA --}}

                                                <div
                                                    class="
                                                        mt-3
                                                        border-l-2
                                                        pl-3
                                                        text-xs
                                                        leading-5
                                                    "
                                                    style="
                                                        border-color:#BFD8CD;
                                                    "
                                                >

                                                    <span
                                                        class="font-semibold"
                                                        style="color:#2E7D5A;"
                                                    >
                                                        Fundamentación IA:
                                                    </span>


                                                    @if(filled($aiComment))

                                                        <span
                                                            class="
                                                                text-gray-600
                                                            "
                                                        >
                                                            {{ $aiComment }}
                                                        </span>

                                                    @else

                                                        <span
                                                            class="
                                                                italic
                                                                text-gray-400
                                                            "
                                                        >
                                                            Sin observaciones.
                                                        </span>

                                                    @endif

                                                </div>

                                            </div>

                                        </div>

                                    </article>

                                @endforeach

                            </div>

                        @endif

                    </div>

                </section>


                {{-- ====================================================
                     3. VALIDACIÓN HUMANA FINAL
                ==================================================== --}}

                <section
                    class="
                        mb-5
                        overflow-hidden
                        rounded-2xl
                        border
                        bg-white
                        shadow-sm
                    "
                    style="border-color:#D8CCC3;"
                >

                    <div
                        class="
                            border-b
                            px-6
                            py-5
                        "
                        style="
                            border-color:#E4DAD3;
                            background:#FBF8F5;
                        "
                    >

                        <h2
                            class="text-lg font-bold"
                            style="color:#6F4E37;"
                        >
                            3. Validación humana
                        </h2>

                        <p class="mt-1 text-xs text-gray-500">
                            La propuesta de IA constituye únicamente
                            un insumo de apoyo. La decisión corresponde
                            al validador.
                        </p>

                    </div>


                    <div
                        class="
                            grid
                            grid-cols-1
                            gap-6
                            p-6
                            xl:grid-cols-12
                        "
                    >

                        {{-- DECISIÓN FINAL --}}

                        <div class="xl:col-span-7">

                            <div
                                class="
                                    mb-3
                                    text-sm
                                    font-semibold
                                "
                                style="color:#6F4E37;"
                            >
                                Decisión final del validador
                            </div>


                            <div
                                class="
                                    grid
                                    grid-cols-1
                                    gap-3
                                    md:grid-cols-3
                                "
                            >

                                {{-- APROBAR --}}

                                <label
                                    class="
                                        cursor-pointer
                                        rounded-xl
                                        border
                                        bg-white
                                        p-4
                                        transition
                                        hover:shadow-sm
                                    "
                                    style="border-color:#B7D4C5;"
                                >

                                    <div class="flex gap-3">

                                        <input
                                            type="radio"
                                            name="decision"
                                            value="aprobar"
                                            style="accent-color:#2E7D5A;"
                                            @checked(
                                                old('decision') === 'aprobar'
                                            )
                                            required
                                        >

                                        <div>

                                            <div
                                                class="font-semibold"
                                                style="color:#2E7D5A;"
                                            >
                                                Correcta
                                            </div>

                                            <p
                                                class="
                                                    mt-1
                                                    text-xs
                                                    leading-5
                                                    text-gray-500
                                                "
                                            >
                                                El reactivo cumple
                                                los criterios establecidos.
                                            </p>

                                        </div>

                                    </div>

                                </label>


                                {{-- AJUSTES --}}

                                <label
                                    class="
                                        cursor-pointer
                                        rounded-xl
                                        border
                                        bg-white
                                        p-4
                                        transition
                                        hover:shadow-sm
                                    "
                                    style="border-color:#E8C78D;"
                                >

                                    <div class="flex gap-3">

                                        <input
                                            type="radio"
                                            name="decision"
                                            value="corregir"
                                            style="accent-color:#D8922E;"
                                            @checked(
                                                old('decision') === 'corregir'
                                            )
                                            required
                                        >

                                        <div>

                                            <div
                                                class="font-semibold"
                                                style="color:#B36F13;"
                                            >
                                                Requiere ajustes
                                            </div>

                                            <p
                                                class="
                                                    mt-1
                                                    text-xs
                                                    leading-5
                                                    text-gray-500
                                                "
                                            >
                                                El reactivo necesita
                                                correcciones antes de continuar.
                                            </p>

                                        </div>

                                    </div>

                                </label>


                                {{-- RECHAZO --}}

                                <label
                                    class="
                                        cursor-pointer
                                        rounded-xl
                                        border
                                        border-red-200
                                        bg-white
                                        p-4
                                        transition
                                        hover:shadow-sm
                                    "
                                >

                                    <div class="flex gap-3">

                                        <input
                                            type="radio"
                                            name="decision"
                                            value="rechazar"
                                            style="accent-color:#B84236;"
                                            @checked(
                                                old('decision')
                                                === 'rechazar'
                                            )
                                            required
                                        >

                                        <div>

                                            <div
                                                class="
                                                    font-semibold
                                                    text-red-700
                                                "
                                            >
                                                Incorrecta
                                            </div>

                                            <p
                                                class="
                                                    mt-1
                                                    text-xs
                                                    leading-5
                                                    text-gray-500
                                                "
                                            >
                                                El reactivo no debe
                                                continuar en el proceso.
                                            </p>

                                        </div>

                                    </div>

                                </label>

                            </div>

                        </div>


                        {{-- COMENTARIOS --}}

                        <div
                            class="
                                border-t
                                pt-5
                                xl:col-span-5
                                xl:border-l
                                xl:border-t-0
                                xl:pl-6
                                xl:pt-0
                            "
                            style="border-color:#E5DDD7;"
                        >

                            <label
                                for="feedback"
                                class="
                                    mb-2
                                    block
                                    text-sm
                                    font-semibold
                                "
                                style="color:#6F4E37;"
                            >
                                Comentarios
                            </label>


                            <textarea
                                id="feedback"
                                name="revision_feedback"
                                rows="4"
                                class="
                                    w-full
                                    resize-none
                                    rounded-xl
                                    border-gray-300
                                    bg-white
                                    text-sm
                                    shadow-sm
                                "
                                placeholder="Escribe tus comentarios o sugerencias..."
                            >{{ old('revision_feedback') }}</textarea>


                            <p class="mt-2 text-xs text-gray-400">
                                Obligatorio si solicitas ajustes
                                o rechazas el reactivo.
                            </p>

                        </div>

                    </div>


                    {{-- ACCIONES --}}

                    <div
                        class="
                            flex
                            flex-col
                            gap-3
                            border-t
                            px-6
                            py-4
                            sm:flex-row
                            sm:items-center
                            sm:justify-between
                        "
                        style="
                            border-color:#ECE7E3;
                            background:#FCFBFA;
                        "
                    >

                        <a
                            href="{{ route('validations.index') }}"
                            class="
                                inline-flex
                                items-center
                                justify-center
                                rounded-lg
                                border
                                bg-white
                                px-5
                                py-2.5
                                text-sm
                                font-semibold
                                transition
                                hover:bg-gray-50
                            "
                            style="
                                border-color:#CAD4DE;
                                color:#1F4269;
                            "
                        >
                            ← Volver
                        </a>


                        <button
                            type="submit"
                            class="
                                inline-flex
                                items-center
                                justify-center
                                rounded-lg
                                px-6
                                py-2.5
                                text-sm
                                font-semibold
                                text-white
                                shadow-sm
                                transition
                                hover:opacity-90
                            "
                            style="background:#6F4E37;"
                        >
                            Enviar decisión final
                        </button>

                    </div>

                </section>

            </form>

        </main>

    </div>


    {{-- ================================================================
         CSS LOCAL
    ================================================================= --}}

    <style>

        /*
        |--------------------------------------------------------------------------
        | MARGEN EXTERIOR
        |--------------------------------------------------------------------------
        |
        | Se mantiene exactamente:
        |
        | 15 % | 70 % | 15 %
        |
        */

        #validation-review-container {
            width: 70%;
            margin-left: auto;
            margin-right: auto;
        }


        /*
        |--------------------------------------------------------------------------
        | DISTRIBUCIÓN DE CADA CRITERIO
        |--------------------------------------------------------------------------
        |
        | Antes:
        |
        | Argumentación: 50
        | Decisión:      29
        | IA:            21
        |
        | Nuevo:
        |
        | Argumentación: 45      (-10 %)
        | Decisión:      26.1    (-10 %)
        | IA:            28.9
        |
        */

        .criterion-grid {
            display: grid;

            grid-template-columns:
                minmax(0, 45fr)
                minmax(250px, 26.1fr)
                minmax(300px, 28.9fr);

            column-gap: 26px;

            align-items: center;

            padding: 16px 20px;

            background-color: #F9FBFA;

            box-sizing: border-box;
        }


        /*
        |--------------------------------------------------------------------------
        | ARGUMENTACIÓN / CRITERIO
        |--------------------------------------------------------------------------
        */

        .criterion-content {
            min-width: 0;

            padding-right: 12px;
        }


        /*
        |--------------------------------------------------------------------------
        | DECISIÓN DEL VALIDADOR
        |--------------------------------------------------------------------------
        */

        .criterion-human {
            min-width: 0;

            padding-left: 20px;
            padding-right: 20px;

            border-left: 1px solid #E2DDD8;
            border-right: 1px solid #E2DDD8;
        }


        /*
        |--------------------------------------------------------------------------
        | IA PROPONE + FUNDAMENTACIÓN
        |--------------------------------------------------------------------------
        */

        .criterion-ai {
            min-width: 0;

            padding-left: 20px;
        }


        /*
        |--------------------------------------------------------------------------
        | RADIO BUTTONS
        |--------------------------------------------------------------------------
        */

        .validator-radio-group {
            min-width: 220px;
        }


        .validator-radio-option {
            display: inline-flex;

            align-items: center;

            gap: 6px;

            white-space: nowrap;

            font-size: 14px;

            color: #1F2937;
        }


        .validator-radio {
            width: 18px;
            height: 18px;

            margin: 0;

            cursor: pointer;

            accent-color: #1F4269;
        }


        /*
        |--------------------------------------------------------------------------
        | DECISIÓN HUMANA
        |--------------------------------------------------------------------------
        |
        | No existe selección automática.
        |
        | Solo:
        |
        | $humanValue = old(
        |     "criteria.{$criterion->id}"
        | );
        |
        */


        /*
        |--------------------------------------------------------------------------
        | PANTALLAS ESTRECHAS
        |--------------------------------------------------------------------------
        |
        | No modificamos los márgenes 15 / 70 / 15.
        | Se permite desplazamiento horizontal interno.
        |
        */

        @media (max-width: 1300px) {

            .criterion-card {
                overflow-x: auto;
            }


            .criterion-grid {
                min-width: 1100px;
            }

        }

    </style>

</x-app-layout>