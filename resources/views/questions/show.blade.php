<x-app-layout>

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
                        Detalle del Reactivo
                    </h2>

                    <p class="mt-1 text-sm text-gray-500">
                        Código:
                        <strong>{{ $question->code }}</strong>
                    </p>
                </div>


                <a
                    href="{{ route('questions.index') }}"
                    class="
                        inline-flex
                        items-center
                        rounded-lg
                        border
                        bg-white
                        px-4
                        py-2
                        text-sm
                        font-semibold
                    "
                    style="
                        border-color:#CBD7E4;
                        color:#1F4269;
                    "
                >
                    ← Volver
                </a>

            </div>

        </div>

    </x-slot>


    <div
        class="min-h-screen py-6"
        style="background:#F7F8FA;"
    >

        <main
            style="
                width:80%;
                margin-left:auto;
                margin-right:auto;
                box-sizing:border-box;
            "
        >

            @if(auth()->user()->role === 'autor' && (int) $question->author_id === (int) auth()->id()
                && in_array($question->status, ['rechazado', 'rechazado_permanentemente', 'necesita_correccion'], true))
                @php
                    $rejected = $question->status !== 'necesita_correccion';
                    $issues = data_get($question->validation_report, 'human_correction_criteria', []);
                @endphp
                <section id="dictamen-humano" aria-labelledby="dictamen-titulo" tabindex="-1"
                         class="mb-5 rounded-xl border bg-white px-6 py-4"
                         style="scroll-margin-top:90px;border-color:#D8E0E8;border-left:5px solid {{ $rejected ? '#B84236' : '#A7650C' }};">
                    <h3 id="dictamen-titulo" class="text-lg font-bold" style="color:#1F4269;">
                        {{ $rejected ? 'Motivo del rechazo' : 'Correcciones solicitadas' }}
                    </h3>
                    @if($question->status === 'rechazado_permanentemente')
                        <p class="mt-3 font-semibold">Motivo del cierre definitivo</p>
                        <p>{{ data_get(collect(data_get($question->validation_report, 'administrative_decisions', []))->last(), 'reason') ?: 'Sin motivo administrativo registrado.' }}</p>
                    @endif
                    <label for="observaciones-validador" class="mt-3 block text-sm font-semibold">Observaciones del validador</label>
                    <textarea id="observaciones-validador" readonly rows="5" class="mt-1 w-full rounded-lg border-gray-300 text-sm" style="color:#17344D;background:#F7F9FB;">{{ filled($question->revision_feedback) ? $question->revision_feedback : 'No hay observaciones registradas para este dictamen.' }}</textarea>
                    @if(!empty($issues))
                        <h4 class="mt-3 text-sm font-semibold">Criterios observados</h4>
                        <ul class="mt-2 space-y-2 text-sm">
                            @foreach($issues as $issue)
                                <li><strong>{{ $issue['response'] === 'no' ? 'No cumple' : 'Adecuar' }}</strong> · {{ $issue['text'] }}</li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-2 text-sm">No se registró el detalle por criterio.</p>
                    @endif
                </section>
            @endif

            <section
                class="
                    overflow-hidden
                    rounded-2xl
                    border
                    bg-white
                    shadow-sm
                "
                style="border-color:#CBD7E4;"
            >

                <div
                    class="
                        flex
                        flex-wrap
                        items-center
                        gap-3
                        border-b
                        px-6
                        py-5
                    "
                    style="
                        border-color:#D6E0EA;
                        background:#F5F8FB;
                    "
                >

                    <h3
                        class="text-lg font-bold"
                        style="color:#1F4269;"
                    >
                        Pregunta y opciones
                    </h3>

                    <span
                        class="
                            rounded-full
                            px-3
                            py-1
                            text-xs
                            font-semibold
                        "
                        style="
                            background:#E6EEF6;
                            color:#1F4269;
                        "
                    >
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

                </div>


                <div
                    class="
                        grid
                        grid-cols-1
                        gap-4
                        border-b
                        px-6
                        py-4
                        text-sm
                        md:grid-cols-4
                    "
                    style="
                        border-color:#E5EAF0;
                        background:#FAFBFC;
                    "
                >

                    <div>
                        <span class="block text-xs text-gray-400">
                            Carrera
                        </span>
                        <strong style="color:#1F4269;">
                            {{
                                $question->career?->name
                                ?? 'No especificada'
                            }}
                        </strong>
                    </div>

                    <div>
                        <span class="block text-xs text-gray-400">
                            Tema
                        </span>
                        <strong style="color:#1F4269;">
                            {{ $question->tema ?: 'No especificado' }}
                        </strong>
                    </div>

                    <div>
                        <span class="block text-xs text-gray-400">
                            Dificultad
                        </span>
                        <strong style="color:#1F4269;">
                            {{
                                ucfirst(
                                    str_replace(
                                        '_',
                                        ' ',
                                        $question->grado_dificultad
                                    )
                                )
                            }}
                        </strong>
                    </div>

                    <div>
                        <span class="block text-xs text-gray-400">
                            Autor
                        </span>
                        <strong style="color:#1F4269;">
                            {{
                                $question->author?->name
                                ?? 'No disponible'
                            }}
                        </strong>
                    </div>

                </div>


                <div class="p-6">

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


                    <div class="mt-7 space-y-3">

                        @foreach($question->options->values() as $index => $option)

                            @php
                                $letter = chr(65 + $index);
                            @endphp

                            <article
                                class="
                                    rounded-xl
                                    border
                                    p-4
                                "
                                style="
                                    border-color:
                                    {{
                                        $option->is_correct
                                            ? '#B7D4C5'
                                            : '#D8E0E8'
                                    }};

                                    background:
                                    {{
                                        $option->is_correct
                                            ? '#F3F9F6'
                                            : '#FFFFFF'
                                    }};
                                "
                            >

                                <div class="flex items-start gap-3">

                                    <span
                                        class="
                                            flex
                                            h-7
                                            w-7
                                            shrink-0
                                            items-center
                                            justify-center
                                            rounded-md
                                            text-xs
                                            font-bold
                                        "
                                        style="
                                            background:#E6EEF6;
                                            color:#1F4269;
                                        "
                                    >
                                        {{ $letter }}
                                    </span>


                                    <div class="min-w-0 flex-1">

                                        <div
                                            class="
                                                text-sm
                                                leading-6
                                                text-gray-800
                                            "
                                        >
                                            {{ $option->option_text }}

                                            @if($option->is_correct)
                                                <span
                                                    class="
                                                        ml-2
                                                        rounded-full
                                                        px-2
                                                        py-1
                                                        text-[10px]
                                                        font-semibold
                                                    "
                                                    style="
                                                        background:#E1F0E8;
                                                        color:#2E7D5A;
                                                    "
                                                >
                                                    Correcta
                                                </span>
                                            @endif
                                        </div>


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
                                                style="
                                                    border-color:#D8CCC3;
                                                "
                                            >
                                                <strong
                                                    style="color:#6F4E37;"
                                                >
                                                    Argumentación:
                                                </strong>

                                                {{ $option->argumentation }}
                                            </div>
                                        @endif

                                    </div>

                                </div>

                            </article>

                        @endforeach

                    </div>


                    @if(filled($question->bibliography))

                        <div
                            class="
                                mt-7
                                rounded-xl
                                border
                                px-5
                                py-4
                            "
                            style="
                                border-color:#E4DAD3;
                                background:#FBF8F5;
                            "
                        >

                            <div
                                class="
                                    mb-2
                                    text-xs
                                    font-bold
                                    uppercase
                                    tracking-wide
                                "
                                style="color:#6F4E37;"
                            >
                                Bibliografía
                            </div>

                            <div
                                class="
                                    text-sm
                                    leading-6
                                    text-gray-600
                                "
                            >
                                {!! nl2br(e($question->bibliography)) !!}
                            </div>

                        </div>

                    @endif

                </div>

            </section>

        </main>

    </div>

</x-app-layout>
