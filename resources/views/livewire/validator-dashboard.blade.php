<div>

    {{-- ============================================================= --}}
    {{-- MENSAJE DE ÉXITO --}}
    {{-- ============================================================= --}}

    @if ($statusMessage)

        <div
            class="
                mb-6
                p-4
                bg-green-100
                border-l-4
                border-green-500
                text-green-700
                rounded
            "
        >
            {{ $statusMessage }}
        </div>

    @endif


    {{-- ============================================================= --}}
    {{-- PANEL --}}
    {{-- ============================================================= --}}

    <div
        class="
            bg-white
            shadow-xl
            sm:rounded-lg
            overflow-hidden
        "
    >

        <div class="p-6">

            {{-- ===================================================== --}}
            {{-- CABECERA --}}
            {{-- ===================================================== --}}

            <div
                class="
                    flex
                    flex-col
                    sm:flex-row
                    sm:items-center
                    sm:justify-between
                    gap-4
                    mb-6
                "
            >

                <div>

                    <h3
                        class="
                            text-lg
                            font-semibold
                            text-gray-900
                        "
                    >
                        Preguntas pendientes de revisión
                    </h3>

                    <p class="mt-1 text-sm text-gray-500">

                        @if (
                            auth()->user()->role ===
                            'administrador'
                        )

                            Vista administrativa para revisión
                            y reasignación de reactivos.

                        @else

                            Reactivos asignados para su revisión humana.

                        @endif

                    </p>

                </div>


                <div class="text-sm text-gray-500">

                    Total:

                    <span class="font-semibold text-gray-900">
                        {{ $pendingQuestions->count() }}
                    </span>

                </div>

            </div>


            {{-- ===================================================== --}}
            {{-- SIN DATOS --}}
            {{-- ===================================================== --}}

            @if ($pendingQuestions->isEmpty())

                <div class="py-12 text-center text-gray-500">

                    No existen preguntas pendientes de revisión.

                </div>

            @else


                {{-- ================================================= --}}
                {{-- TABLA --}}
                {{-- ================================================= --}}

                <div class="overflow-x-auto">

                    <table
                        class="
                            min-w-full
                            divide-y
                            divide-gray-200
                        "
                    >

                        <thead class="bg-gray-50">

                            <tr>

                                <th
                                    class="
                                        px-4 py-3
                                        text-left
                                        text-xs
                                        font-medium
                                        text-gray-500
                                        uppercase
                                    "
                                >
                                    Código
                                </th>


                                <th
                                    class="
                                        px-4 py-3
                                        text-left
                                        text-xs
                                        font-medium
                                        text-gray-500
                                        uppercase
                                    "
                                >
                                    Tema
                                </th>


                                <th
                                    class="
                                        px-4 py-3
                                        text-left
                                        text-xs
                                        font-medium
                                        text-gray-500
                                        uppercase
                                    "
                                >
                                    Carrera
                                </th>


                                <th
                                    class="
                                        px-4 py-3
                                        text-left
                                        text-xs
                                        font-medium
                                        text-gray-500
                                        uppercase
                                    "
                                >
                                    Autor
                                </th>


                                <th
                                    class="
                                        px-4 py-3
                                        text-left
                                        text-xs
                                        font-medium
                                        text-gray-500
                                        uppercase
                                    "
                                >
                                    Estado
                                </th>


                                <th
                                    class="
                                        px-4 py-3
                                        text-left
                                        text-xs
                                        font-medium
                                        text-gray-500
                                        uppercase
                                    "
                                >
                                    Validador asignado
                                </th>


                                <th
                                    class="
                                        px-4 py-3
                                        text-right
                                        text-xs
                                        font-medium
                                        text-gray-500
                                        uppercase
                                    "
                                >
                                    Acciones
                                </th>

                            </tr>

                        </thead>


                        <tbody
                            class="
                                bg-white
                                divide-y
                                divide-gray-200
                            "
                        >

                            @foreach (
                                $pendingQuestions
                                as $question
                            )

                                <tr
                                    wire:key="question-{{ $question->id }}"
                                    class="hover:bg-gray-50"
                                >

                                    {{-- CÓDIGO --}}

                                    <td
                                        class="
                                            px-4 py-4
                                            whitespace-nowrap
                                            text-sm
                                            font-medium
                                            text-gray-900
                                        "
                                    >

                                        {{
                                            $question->code
                                            ??
                                            '#' . $question->id
                                        }}

                                    </td>


                                    {{-- TEMA --}}

                                    <td
                                        class="
                                            px-4 py-4
                                            text-sm
                                            text-gray-700
                                        "
                                    >

                                        {{
                                            $question->tema
                                            ??
                                            '—'
                                        }}

                                    </td>


                                    {{-- CARRERA --}}

                                    <td
                                        class="
                                            px-4 py-4
                                            text-sm
                                            text-gray-600
                                        "
                                    >

                                        {{
                                            $question
                                                ->career
                                                ?->name
                                            ??
                                            '—'
                                        }}

                                    </td>


                                    {{-- AUTOR --}}

                                    <td
                                        class="
                                            px-4 py-4
                                            text-sm
                                            text-gray-600
                                        "
                                    >

                                        {{
                                            $question
                                                ->author
                                                ?->name
                                            ??
                                            '—'
                                        }}

                                    </td>


                                    {{-- ESTADO --}}

                                    <td
                                        class="
                                            px-4 py-4
                                            whitespace-nowrap
                                            text-sm
                                        "
                                    >

                                        @php

                                            $statusClass =
                                                match (
                                                    $question->status
                                                ) {
                                                    'en_revision_humana' =>
                                                        'bg-blue-100 text-blue-800',

                                                    'revisado_por_ai' =>
                                                        'bg-yellow-100 text-yellow-800',

                                                    'revisado_comparativo' =>
                                                        'bg-purple-100 text-purple-800',

                                                    default =>
                                                        'bg-gray-100 text-gray-800',
                                                };

                                        @endphp

                                        <span
                                            class="
                                                inline-flex
                                                px-2 py-1
                                                text-xs
                                                font-semibold
                                                rounded-full
                                                {{ $statusClass }}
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

                                    </td>


                                    {{-- VALIDADOR ASIGNADO --}}

                                    <td
                                        class="
                                            px-4 py-4
                                            text-sm
                                        "
                                    >

                                        @if (
                                            $question
                                                ->assignedValidator
                                        )

                                            <div
                                                class="
                                                    font-medium
                                                    text-gray-900
                                                "
                                            >

                                                {{
                                                    $question
                                                        ->assignedValidator
                                                        ->name
                                                }}

                                            </div>


                                            @if (
                                                $question
                                                    ->assignedValidator
                                                    ->email
                                            )

                                                <div
                                                    class="
                                                        text-xs
                                                        text-gray-500
                                                    "
                                                >

                                                    {{
                                                        $question
                                                            ->assignedValidator
                                                            ->email
                                                    }}

                                                </div>

                                            @endif

                                        @else

                                            <span
                                                class="
                                                    inline-flex
                                                    px-2 py-1
                                                    rounded-full
                                                    text-xs
                                                    font-semibold
                                                    bg-orange-100
                                                    text-orange-800
                                                "
                                            >
                                                Sin asignar
                                            </span>

                                        @endif

                                    </td>


                                    {{-- ACCIONES --}}

                                    <td
                                        class="
                                            px-4 py-4
                                            whitespace-nowrap
                                            text-right
                                            text-sm
                                        "
                                    >

                                        <div
                                            class="
                                                flex
                                                items-center
                                                justify-end
                                                gap-2
                                            "
                                        >

                                            {{-- REVISAR --}}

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
                                                    px-4 py-2
                                                    rounded-md
                                                    shadow-sm
                                                    text-xs
                                                    font-bold
                                                    text-white
                                                    hover:opacity-90
                                                "
                                                style="
                                                    background-color: #4f46e5;
                                                    color: #ffffff;
                                                "
                                            >
                                                Revisar
                                            </a>


                                            {{-- REASIGNAR --}}

                                            @if (
                                                auth()->user()->role ===
                                                'administrador'
                                            )

                                                <button
                                                    type="button"

                                                    wire:click="
                                                        openReassignValidatorModal(
                                                            {{ $question->id }}
                                                        )
                                                    "

                                                    class="
                                                        inline-flex
                                                        items-center
                                                        justify-center
                                                        px-4 py-2
                                                        rounded-md
                                                        shadow-sm
                                                        text-xs
                                                        font-bold
                                                        text-white
                                                        hover:opacity-90
                                                    "

                                                    style="
                                                        background-color: #dc2626;
                                                        color: #ffffff;
                                                        border: 1px solid #b91c1c;
                                                    "
                                                >

                                                    Reasignar

                                                </button>

                                            @endif

                                        </div>

                                    </td>

                                </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>

            @endif

        </div>

    </div>


    {{-- ============================================================= --}}
    {{-- MODAL --}}
    {{-- ============================================================= --}}

    @if ($showReassignModal)

        @php

            $selectedQuestion =
                $pendingQuestions
                    ->firstWhere(
                        'id',
                        $reassignQuestionId
                    );

        @endphp


        <div
            class="
                fixed
                inset-0
                z-50
                flex
                items-center
                justify-center
            "

            style="
                background-color:
                rgba(0, 0, 0, 0.55);
            "

            wire:click.self="
                closeReassignValidatorModal
            "
        >

            <div
                class="
                    bg-white
                    rounded-lg
                    shadow-xl
                    w-full
                    max-w-2xl
                    mx-4
                "
            >

                {{-- ================================================= --}}
                {{-- FORMULARIO LIVEWIRE --}}
                {{-- ================================================= --}}

                <form
                    wire:submit="reassignValidator"
                >

                    {{-- ============================================= --}}
                    {{-- CABECERA --}}
                    {{-- ============================================= --}}

                    <div
                        class="
                            px-6 py-4
                            border-b
                            flex
                            justify-between
                            items-start
                        "
                    >

                        <div>

                            <h3
                                class="
                                    text-lg
                                    font-semibold
                                    text-gray-900
                                "
                            >
                                Reasignar validador
                            </h3>


                            @if ($selectedQuestion)

                                <p
                                    class="
                                        mt-1
                                        text-sm
                                        text-gray-500
                                    "
                                >

                                    Reactivo:

                                    <strong>

                                        {{
                                            $selectedQuestion
                                                ->code
                                            ??
                                            '#' .
                                            $selectedQuestion
                                                ->id
                                        }}

                                    </strong>

                                </p>

                            @endif

                        </div>


                        <button
                            type="button"

                            wire:click="
                                closeReassignValidatorModal
                            "

                            class="
                                text-gray-500
                                hover:text-gray-800
                                text-2xl
                                font-bold
                            "
                        >
                            &times;
                        </button>

                    </div>


                    {{-- ============================================= --}}
                    {{-- CUERPO --}}
                    {{-- ============================================= --}}

                    <div class="p-6">

                        {{-- ========================================= --}}
                        {{-- VALIDADOR ACTUAL --}}
                        {{-- ========================================= --}}

                        <div
                            class="
                                mb-5
                                p-4
                                bg-gray-50
                                rounded-md
                                border
                                border-gray-200
                            "
                        >

                            <div
                                class="
                                    text-xs
                                    font-medium
                                    uppercase
                                    text-gray-500
                                "
                            >
                                Validador actual
                            </div>


                            <div
                                class="
                                    mt-1
                                    font-semibold
                                    text-gray-800
                                "
                            >

                                @if (
                                    $selectedQuestion
                                    &&
                                    $selectedQuestion
                                        ->assignedValidator
                                )

                                    {{
                                        $selectedQuestion
                                            ->assignedValidator
                                            ->name
                                    }}

                                @else

                                    Sin asignar

                                @endif

                            </div>


                            @if (
                                $selectedQuestion
                                &&
                                $selectedQuestion
                                    ->assignedValidator
                                    ?->email
                            )

                                <div
                                    class="
                                        mt-1
                                        text-xs
                                        text-gray-500
                                    "
                                >

                                    {{
                                        $selectedQuestion
                                            ->assignedValidator
                                            ->email
                                    }}

                                </div>

                            @endif

                        </div>


                        {{-- ========================================= --}}
                        {{-- NUEVO VALIDADOR --}}
                        {{-- ========================================= --}}

                        <label
                            for="newValidatorId"
                            class="
                                block
                                text-sm
                                font-medium
                                text-gray-700
                                mb-2
                            "
                        >
                            Nuevo validador humano
                        </label>


                        <select
                            id="newValidatorId"

                            wire:key="
                                reassign-validator-select-{{
                                    $reassignQuestionId
                                }}
                            "

                            wire:model.change.number="
                                newValidatorId
                            "

                            class="
                                block
                                w-full
                                rounded-md
                                border-gray-300
                                shadow-sm
                                focus:border-indigo-500
                                focus:ring-indigo-500
                            "
                        >

                            <option
                                disabled
                                value=""
                            >
                                -- Seleccione un validador --
                            </option>


                            @foreach (
                                $validators
                                as $validator
                            )

                                @if (
                                    ! $selectedQuestion
                                    ||
                                    (int)
                                        $selectedQuestion
                                            ->assigned_validator_id
                                    !==
                                    (int)
                                        $validator->id
                                )

                                    <option
                                        value="{{
                                            $validator->id
                                        }}"
                                    >

                                        {{ $validator->name }}

                                        @if (
                                            $validator->email
                                        )

                                            —
                                            {{ $validator->email }}

                                        @endif

                                    </option>

                                @endif

                            @endforeach

                        </select>


                        {{-- ========================================= --}}
                        {{-- CONFIRMACIÓN DEL ID SINCRONIZADO --}}
                        {{-- ========================================= --}}

                        @if ($newValidatorId)

                            @php

                                $selectedValidator =
                                    $validators
                                        ->firstWhere(
                                            'id',
                                            (int)
                                            $newValidatorId
                                        );

                            @endphp


                            @if ($selectedValidator)

                                <div
                                    class="
                                        mt-3
                                        p-3
                                        rounded-md
                                        bg-green-50
                                        border
                                        border-green-200
                                        text-sm
                                        text-green-800
                                    "
                                >

                                    <strong>
                                        Nuevo validador:
                                    </strong>

                                    {{
                                        $selectedValidator
                                            ->name
                                    }}

                                    @if (
                                        $selectedValidator
                                            ->email
                                    )

                                        —
                                        {{
                                            $selectedValidator
                                                ->email
                                        }}

                                    @endif

                                </div>

                            @endif

                        @endif


                        {{-- ========================================= --}}
                        {{-- ERROR --}}
                        {{-- ========================================= --}}

                        @error('newValidatorId')

                            <p
                                class="
                                    mt-2
                                    text-sm
                                    font-medium
                                    text-red-600
                                "
                            >
                                {{ $message }}
                            </p>

                        @enderror


                        {{-- ========================================= --}}
                        {{-- SIN HUMANOS --}}
                        {{-- ========================================= --}}

                        @if ($validators->isEmpty())

                            <div
                                class="
                                    mt-4
                                    p-3
                                    bg-red-50
                                    border
                                    border-red-200
                                    rounded-md
                                    text-sm
                                    text-red-700
                                "
                            >

                                No existen validadores
                                humanos disponibles.

                            </div>

                        @endif


                        {{-- ========================================= --}}
                        {{-- ADVERTENCIA --}}
                        {{-- ========================================= --}}

                        <div
                            class="
                                mt-5
                                p-4
                                rounded-md
                                text-sm
                            "

                            style="
                                background-color: #fffbeb;
                                border:
                                    1px solid #f59e0b;
                                color: #92400e;
                            "
                        >

                            <strong>
                                Atención:
                            </strong>

                            al confirmar, este reactivo
                            será asignado inmediatamente
                            al nuevo validador humano.

                        </div>

                    </div>


                    {{-- ============================================= --}}
                    {{-- PIE --}}
                    {{-- ============================================= --}}

                    <div
                        class="
                            px-6 py-4
                            border-t
                            bg-gray-50
                            flex
                            justify-end
                            gap-3
                        "
                    >

                        {{-- CANCELAR --}}

                        <button
                            type="button"

                            wire:click="
                                closeReassignValidatorModal
                            "

                            class="
                                px-4 py-2
                                bg-white
                                border
                                border-gray-300
                                rounded-md
                                text-sm
                                font-medium
                                text-gray-700
                                hover:bg-gray-100
                            "
                        >
                            Cancelar
                        </button>


                        {{-- CONFIRMAR --}}

                        <button
                            type="submit"

                            wire:loading.attr="
                                disabled
                            "

                            wire:target="
                                reassignValidator
                            "

                            @disabled(
                                ! $newValidatorId
                                ||
                                $validators->isEmpty()
                            )

                            class="
                                px-5 py-2
                                rounded-md
                                text-sm
                                font-bold
                                text-white
                                shadow-sm
                                hover:opacity-90
                                disabled:opacity-50
                                disabled:cursor-not-allowed
                            "

                            style="
                                background-color: #dc2626;
                                color: #ffffff;
                            "
                        >

                            <span
                                wire:loading.remove
                                wire:target="
                                    reassignValidator
                                "
                            >
                                Confirmar reasignación
                            </span>


                            <span
                                wire:loading
                                wire:target="
                                    reassignValidator
                                "
                            >
                                Reasignando...
                            </span>

                        </button>

                    </div>

                </form>

            </div>

        </div>

    @endif

</div>