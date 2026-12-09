<x-app-layout>

    <x-slot name="header">

        <div
            style="
                width:80%;
                margin-left:auto;
                margin-right:auto;
            "
        >

            <h2
                class="text-xl font-bold leading-tight"
                style="color:#1F4269;"
            >
                Panel de Calidad de Carrera
            </h2>

        </div>

    </x-slot>


    <div
        class="min-h-screen py-8"
        style="background:#F7F8FA;"
    >

        <main
            style="
                width:80%;
                margin-left:auto;
                margin-right:auto;
            "
        >

            <section
                class="
                    rounded-2xl
                    border
                    bg-white
                    p-8
                    text-center
                    shadow-sm
                "
                style="border-color:#D8E0E8;"
            >

                <div
                    class="
                        mx-auto
                        flex
                        h-12
                        w-12
                        items-center
                        justify-center
                        rounded-full
                        text-lg
                        font-bold
                    "
                    style="
                        background:#FFF7E8;
                        color:#D8922E;
                    "
                >
                    !
                </div>


                <h1
                    class="
                        mt-4
                        text-lg
                        font-bold
                    "
                    style="color:#1F4269;"
                >
                    No existe una carrera activa asociada
                </h1>


                <p
                    class="
                        mx-auto
                        mt-2
                        max-w-xl
                        text-sm
                        leading-6
                        text-gray-500
                    "
                >
                    Para visualizar indicadores académicos,
                    el usuario Jefe de Carrera debe tener una
                    <strong>career_id</strong> asociada a una
                    carrera activa.
                </p>


                <a
                    href="{{ route('dashboard') }}"
                    class="
                        mt-5
                        inline-flex
                        items-center
                        justify-center
                        rounded-lg
                        px-5
                        py-2.5
                        text-sm
                        font-semibold
                        text-white
                    "
                    style="background:#1F4269;"
                >
                    Volver al Dashboard
                </a>

            </section>

        </main>

    </div>

</x-app-layout>