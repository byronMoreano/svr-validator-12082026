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
                Crear nueva pregunta
            </h2>

            <p class="mt-1 text-sm text-gray-500">
                Registra el reactivo académico. Las imágenes clínicas
                se incorporan al enunciado después de guardar la pregunta.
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
                action="{{ route('questions.store') }}"
                class="
                    overflow-hidden
                    rounded-2xl
                    border
                    bg-white
                    shadow-sm
                "
                style="border-color:#D8E0E8;"
            >
                @csrf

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
                        Datos del reactivo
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
                                    shadow-sm
                                "
                            >
                                <option value="">
                                    Seleccionar carrera
                                </option>

                                @foreach($careers as $career)
                                    <option
                                        value="{{ $career->id }}"
                                        @selected(
                                            old('career_id') == $career->id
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
                                value="{{ old('tema') }}"
                                maxlength="255"
                                class="
                                    w-full
                                    rounded-lg
                                    border-gray-300
                                    text-sm
                                    shadow-sm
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
                                shadow-sm
                            "
                            placeholder="Escribe el caso, problema o pregunta..."
                        >{{ old('stem') }}</textarea>

                        <p class="mt-2 text-xs text-gray-500">
                            Si el reactivo requiere radiografía, ecografía,
                            tomografía, fotografía clínica u otra imagen,
                            guárdalo primero y luego adjunta la imagen desde
                            la pantalla de edición. La imagen aparecerá dentro
                            del enunciado.
                        </p>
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
                                shadow-sm
                            "
                        >{{ old('bibliography') }}</textarea>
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
                                            old('grado_dificultad')
                                            === $value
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
                                            old('poder_discriminacion')
                                            === $value
                                        )
                                    >
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                    </div>


                    <section>
                        <div class="mb-4">
                            <h3
                                class="text-base font-bold"
                                style="color:#1F4269;"
                            >
                                Opciones de respuesta
                            </h3>

                            <p class="mt-1 text-xs text-gray-500">
                                Debe existir una sola opción correcta.
                            </p>
                        </div>


                        <div class="space-y-4">

                            @for($index = 0; $index < 4; $index++)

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
                                                        'correct_option'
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
                                                placeholder="Texto de la opción {{ $letter }}"
                                            >{{ old("options.{$index}.text") }}</textarea>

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
                                                placeholder="Argumentación de la opción {{ $letter }}"
                                            >{{ old("options.{$index}.argumentation") }}</textarea>
                                        </div>

                                    </div>

                                </article>

                            @endfor

                        </div>
                    </section>

                </div>


                <div
                    class="
                        flex
                        flex-col
                        gap-3
                        border-t
                        px-6
                        py-4
                        sm:flex-row
                        sm:justify-between
                    "
                    style="
                        border-color:#E5EAF0;
                        background:#FAFBFC;
                    "
                >
                    <a
                        href="{{ route('questions.index') }}"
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
                            inline-flex
                            items-center
                            justify-center
                            rounded-lg
                            px-6
                            py-2.5
                            text-sm
                            font-semibold
                            text-white
                        "
                        style="background:#1F4269;"
                    >
                        Guardar pregunta
                    </button>
                </div>

            </form>

        </main>

    </div>

</x-app-layout>
