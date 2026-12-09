<x-app-layout>

    {{-- ============================================================= --}}
    {{-- CABECERA --}}
    {{-- ============================================================= --}}

    <x-slot name="header">

        <div
            class="
                flex
                items-center
                justify-between
            "
        >

            <div>

                <h2
                    class="
                        font-semibold
                        text-xl
                        text-gray-800
                        leading-tight
                    "
                >
                    Validador de Reactivos
                </h2>


                <p
                    class="
                        mt-1
                        text-sm
                        text-gray-500
                    "
                >
                    Gestión de preguntas pendientes
                    de revisión humana.
                </p>

            </div>

        </div>

    </x-slot>


    {{-- ============================================================= --}}
    {{-- CONTENIDO --}}
    {{-- ============================================================= --}}

    <div class="py-12">

        <div
            class="
                max-w-7xl
                mx-auto
                sm:px-6
                lg:px-8
            "
        >

            {{-- ===================================================== --}}
            {{-- FLASH --}}
            {{-- ===================================================== --}}

            @if (session('status'))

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
                    {{ session('status') }}
                </div>

            @endif


            @if (session('error'))

                <div
                    class="
                        mb-6
                        p-4
                        bg-red-100
                        border-l-4
                        border-red-500
                        text-red-700
                        rounded
                    "
                >
                    {{ session('error') }}
                </div>

            @endif


            {{-- ===================================================== --}}
            {{-- LIVEWIRE --}}
            {{-- ===================================================== --}}
            {{-- IMPORTANTE: UNA SOLA INSTANCIA --}}

            <livewire:validator-dashboard />

        </div>

    </div>

</x-app-layout>