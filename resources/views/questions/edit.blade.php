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
            <h2
                class="text-xl font-bold leading-tight"
                style="color:#1F4269;"
            >
                Editar pregunta
            </h2>

            <p class="mt-1 text-sm text-gray-500">
                Código:
                <strong>{{ $question->code }}</strong>
            </p>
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

            @if(session('status'))
                <div
                    class="
                        mb-5
                        rounded-xl
                        border
                        px-5
                        py-4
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
                    "
                >
                    <ul class="list-disc pl-5 text-sm text-red-700">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif


            <form
                method="POST"
                action="{{ route('questions.update', $question) }}"
                class="
                    mb-5
                    overflow-hidden
                    rounded-2xl
                    border
                    bg-white
                    shadow-sm
                "
                style="border-color:#D8E0E8;"
            >
                @csrf
                <input type="hidden" name="edit_version" value="{{ old('edit_version', $question->editVersion()) }}">
                @error('edit_version')
                    <p role="alert" class="p-4 text-red-700">{{ $message }}
                        <a class="underline" href="{{ route('questions.edit', $question) }}" target="_blank" rel="noopener">Abrir versión actual</a>
                    </p>
                @enderror
                @method('PUT')

                <div
                    class="border-b px-6 py-5"
                    style="
                        border-color:#D6E0EA;
                        background:#F5F8FB;
                    "
                >
                    <h3
                        class="text-lg font-bold"
                        style="color:#1F4269;"
                    >
                        Contenido académico
                    </h3>
                </div>


                <div class="space-y-6 p-6">

                    <div
                        class="
                            grid
                            grid-cols-1
                            gap-5
                            lg:grid-cols-2
                        "
                    >

                        <div>
                            <label
                                for="career_id"
                                class="mb-2 block text-sm font-semibold"
                                style="color:#1F4269;"
                            >
                                Carrera
                            </label>

                            <select
                                id="career_id"
                                name="career_id"
                                required
                                class="
                                    w-full
                                    rounded-lg
                                    border-gray-300
                                    text-sm
                                "
                            >
                                @foreach($careers as $career)
                                    <option
                                        value="{{ $career->id }}"
                                        @selected(
                                            old(
                                                'career_id',
                                                $question->career_id
                                            ) == $career->id
                                        )
                                    >
                                        {{ $career->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>


                        <div>
                            <label
                                for="tema"
                                class="mb-2 block text-sm font-semibold"
                                style="color:#1F4269;"
                            >
                                Tema
                            </label>

                            <input
                                id="tema"
                                name="tema"
                                type="text"
                                maxlength="255"
                                value="{{
                                    old(
                                        'tema',
                                        $question->tema
                                    )
                                }}"
                                class="
                                    w-full
                                    rounded-lg
                                    border-gray-300
                                    text-sm
                                "
                            >
                        </div>

                    </div>


                    <div>
                        <label
                            for="stem"
                            class="mb-2 block text-sm font-semibold"
                            style="color:#1F4269;"
                        >
                            Enunciado
                        </label>

                        <textarea
                            id="stem"
                            name="stem"
                            rows="6"
                            required
                            class="
                                w-full
                                rounded-xl
                                border-gray-300
                                text-sm
                            "
                        >{{ old('stem', $question->stem) }}</textarea>
                    </div>


                    <div>
                        <label
                            for="bibliography"
                            class="mb-2 block text-sm font-semibold"
                            style="color:#6F4E37;"
                        >
                            Bibliografía
                        </label>

                        <textarea
                            id="bibliography"
                            name="bibliography"
                            rows="4"
                            required
                            class="
                                w-full
                                rounded-xl
                                border-gray-300
                                text-sm
                            "
                        >{{ old('bibliography', $question->bibliography) }}</textarea>
                    </div>


                    <div
                        class="
                            grid
                            grid-cols-1
                            gap-5
                            md:grid-cols-2
                        "
                    >

                        <div>
                            <label
                                for="grado_dificultad"
                                class="mb-2 block text-sm font-semibold"
                                style="color:#1F4269;"
                            >
                                Grado de dificultad
                            </label>

                            <select
                                id="grado_dificultad"
                                name="grado_dificultad"
                                required
                                class="
                                    w-full
                                    rounded-lg
                                    border-gray-300
                                    text-sm
                                "
                            >
                                @foreach([
                                    'muy_facil' => 'Muy fácil',
                                    'facil' => 'Fácil',
                                    'dificil' => 'Difícil',
                                    'muy_dificil' => 'Muy difícil',
                                ] as $value => $label)
                                    <option
                                        value="{{ $value }}"
                                        @selected(
                                            old(
                                                'grado_dificultad',
                                                $question->grado_dificultad
                                            ) === $value
                                        )
                                    >
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>


                        <div>
                            <label
                                for="poder_discriminacion"
                                class="mb-2 block text-sm font-semibold"
                                style="color:#1F4269;"
                            >
                                Poder de discriminación
                            </label>

                            <select
                                id="poder_discriminacion"
                                name="poder_discriminacion"
                                required
                                class="
                                    w-full
                                    rounded-lg
                                    border-gray-300
                                    text-sm
                                "
                            >
                                @foreach([
                                    'muy_alto' => 'Muy alto',
                                    'alto' => 'Alto',
                                    'moderado' => 'Moderado',
                                    'bajo' => 'Bajo',
                                    'muy_bajo' => 'Muy bajo',
                                ] as $value => $label)
                                    <option
                                        value="{{ $value }}"
                                        @selected(
                                            old(
                                                'poder_discriminacion',
                                                $question->poder_discriminacion
                                            ) === $value
                                        )
                                    >
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                    </div>


                    <section>
                        <h3
                            class="mb-4 text-base font-bold"
                            style="color:#1F4269;"
                        >
                            Opciones
                        </h3>

                        <div class="space-y-4">

                            @foreach($question->options->values() as $index => $option)

                                @php
                                    $letter = chr(65 + $index);
                                @endphp

                                <article
                                    class="
                                        rounded-xl
                                        border
                                        bg-gray-50
                                        p-4
                                    "
                                    style="border-color:#E0E6EC;"
                                >

                                    <div class="flex gap-4">

                                        <label
                                            class="
                                                flex
                                                w-16
                                                shrink-0
                                                flex-col
                                                items-center
                                                gap-2
                                                text-xs
                                                font-semibold
                                                text-gray-500
                                            "
                                        >
                                            Correcta

                                            <input
                                                type="radio"
                                                name="correct_option"
                                                value="{{ $index }}"
                                                @checked(
                                                    (string) old(
                                                        'correct_option',
                                                        $question
                                                            ->options
                                                            ->search(
                                                                fn ($candidate) =>
                                                                    $candidate->is_correct
                                                            )
                                                    )
                                                    === (string) $index
                                                )
                                                required
                                                style="accent-color:#2E7D5A;"
                                            >

                                            <span
                                                class="
                                                    flex
                                                    h-7
                                                    w-7
                                                    items-center
                                                    justify-center
                                                    rounded-md
                                                    font-bold
                                                "
                                                style="
                                                    background:#E6EEF6;
                                                    color:#1F4269;
                                                "
                                            >
                                                {{ $letter }}
                                            </span>
                                        </label>


                                        <div
                                            class="
                                                grid
                                                min-w-0
                                                flex-1
                                                grid-cols-1
                                                gap-3
                                                lg:grid-cols-2
                                            "
                                        >
                                            <textarea
                                                name="options[{{ $index }}][text]"
                                                rows="3"
                                                required
                                                class="
                                                    w-full
                                                    rounded-lg
                                                    border-gray-300
                                                    text-sm
                                                "
                                            >{{ old("options.{$index}.text", $option->option_text) }}</textarea>

                                            <textarea
                                                name="options[{{ $index }}][argumentation]"
                                                rows="3"
                                                maxlength="1000"
                                                class="
                                                    w-full
                                                    rounded-lg
                                                    border-gray-300
                                                    text-sm
                                                "
                                            >{{ old("options.{$index}.argumentation", $option->argumentation) }}</textarea>
                                        </div>

                                    </div>

                                </article>

                            @endforeach

                        </div>
                    </section>

                </div>


                <div
                    class="
                        flex
                        justify-between
                        border-t
                        px-6
                        py-4
                    "
                    style="
                        border-color:#E5EAF0;
                        background:#FAFBFC;
                    "
                >
                    <a
                        href="{{ route('questions.show', $question) }}"
                        class="
                            inline-flex
                            items-center
                            rounded-lg
                            border
                            bg-white
                            px-5
                            py-2.5
                            text-sm
                            font-semibold
                        "
                        style="
                            border-color:#CBD7E4;
                            color:#1F4269;
                        "
                    >
                        Cancelar
                    </a>

                    <button
                        type="submit"
                        class="
                            rounded-lg
                            px-6
                            py-2.5
                            text-sm
                            font-semibold
                            text-white
                        "
                        style="background:#1F4269;"
                    >
                        Guardar cambios
                    </button>
                </div>

            </form>


            {{-- ========================================================
                 IMÁGENES DEL ENUNCIADO
            ======================================================== --}}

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
                    class="border-b px-6 py-5"
                    style="
                        border-color:#D6E0EA;
                        background:#F5F8FB;
                    "
                >
                    <h3
                        class="text-lg font-bold"
                        style="color:#1F4269;"
                    >
                        Imágenes del enunciado
                    </h3>

                    <p class="mt-1 text-xs text-gray-500">
                        Radiografías, ecografías, tomografías,
                        fotografías clínicas u otros apoyos visuales
                        necesarios para resolver el reactivo.
                    </p>
                </div>


                <div class="p-6">

                    @if($question->stemImages->isNotEmpty())

                        <div
                            class="
                                mb-6
                                grid
                                grid-cols-1
                                gap-4
                                lg:grid-cols-2
                            "
                        >

                            @foreach($question->stemImages as $image)

                                <article
                                    class="
                                        overflow-hidden
                                        rounded-xl
                                        border
                                        bg-gray-50
                                    "
                                    style="border-color:#D8E0E8;"
                                >

                                    <img
                                        src="{{ $image->url }}"
                                        alt="{{
                                            $image->alt_text
                                            ?: 'Imagen del enunciado'
                                        }}"
                                        class="
                                            h-64
                                            w-full
                                            object-contain
                                        "
                                    >

                                    <div class="space-y-2 p-4">

                                        <div
                                            class="
                                                text-xs
                                                font-semibold
                                            "
                                            style="color:#1F4269;"
                                        >
                                            {{
                                                $image->original_name
                                                ?: 'Imagen'
                                            }}
                                        </div>

                                        @if(filled($image->caption))
                                            <p
                                                class="
                                                    text-xs
                                                    leading-5
                                                    text-gray-500
                                                "
                                            >
                                                {{ $image->caption }}
                                            </p>
                                        @endif

                                        <form
                                            method="POST"
                                            action="{{
                                                route(
                                                    'questions.images.destroy',
                                                    [
                                                        'question' => $question,
                                                        'image' => $image,
                                                    ]
                                                )
                                            }}"
                                            onsubmit="
                                                return confirm(
                                                    '¿Eliminar esta imagen del enunciado?'
                                                );
                                            "
                                        >
                                            @csrf
                                            @method('DELETE')

                                            <button
                                                type="submit"
                                                class="
                                                    text-xs
                                                    font-semibold
                                                    text-red-700
                                                "
                                            >
                                                Eliminar imagen
                                            </button>
                                        </form>

                                    </div>

                                </article>

                            @endforeach

                        </div>

                    @endif


                    <form
                        method="POST"
                        action="{{
                            route(
                                'questions.images.store',
                                $question
                            )
                        }}"
                        enctype="multipart/form-data"
                    >
                        @csrf

                        <div
                            class="
                                grid
                                grid-cols-1
                                gap-4
                                lg:grid-cols-2
                            "
                        >

                            <div>
                                <label
                                    for="image"
                                    class="
                                        mb-2
                                        block
                                        text-sm
                                        font-semibold
                                    "
                                    style="color:#1F4269;"
                                >
                                    Archivo
                                </label>

                                <input
                                    id="image"
                                    name="image"
                                    type="file"
                                    required
                                    accept="
                                        image/jpeg,
                                        image/png,
                                        image/webp
                                    "
                                    class="
                                        block
                                        w-full
                                        rounded-lg
                                        border
                                        border-gray-300
                                        bg-white
                                        text-sm
                                    "
                                >

                                <p class="mt-1 text-xs text-gray-400">
                                    JPEG, PNG o WEBP. Máximo 10 MB.
                                </p>
                            </div>


                            <div>
                                <label
                                    for="alt_text"
                                    class="
                                        mb-2
                                        block
                                        text-sm
                                        font-semibold
                                    "
                                    style="color:#1F4269;"
                                >
                                    Texto alternativo
                                </label>

                                <input
                                    id="alt_text"
                                    name="alt_text"
                                    type="text"
                                    maxlength="500"
                                    class="
                                        w-full
                                        rounded-lg
                                        border-gray-300
                                        text-sm
                                    "
                                    placeholder="Ej.: Radiografía AP de tórax"
                                >
                            </div>


                            <div class="lg:col-span-2">
                                <label
                                    for="caption"
                                    class="
                                        mb-2
                                        block
                                        text-sm
                                        font-semibold
                                    "
                                    style="color:#6F4E37;"
                                >
                                    Pie de imagen
                                </label>

                                <textarea
                                    id="caption"
                                    name="caption"
                                    rows="2"
                                    maxlength="2000"
                                    class="
                                        w-full
                                        rounded-lg
                                        border-gray-300
                                        text-sm
                                    "
                                    placeholder="Ej.: Imagen 1. Radiografía del caso clínico."
                                ></textarea>
                            </div>

                        </div>


                        <div class="mt-4 flex justify-end">
                            <button
                                type="submit"
                                class="
                                    rounded-lg
                                    px-5
                                    py-2.5
                                    text-sm
                                    font-semibold
                                    text-white
                                "
                                style="background:#2E7D5A;"
                            >
                                Adjuntar imagen al enunciado
                            </button>
                        </div>
                    </form>

                </div>

            </section>

        </main>

    </div>

</x-app-layout>
