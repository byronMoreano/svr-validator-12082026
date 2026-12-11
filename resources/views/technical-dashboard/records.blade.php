<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold">{{ $title }}</h1>
    </x-slot>

    <main class="max-w-6xl mx-auto px-4 py-6">
        <a class="underline" href="{{ route('dashboard') }}">← Volver al panel técnico</a>
        <p class="my-4">Total de registros: {{ $records->total() }}</p>
        @if ($records->isEmpty())
            <p>No hay registros en esta página.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full bg-white text-left">
                    <caption class="sr-only">{{ $title }}</caption>
                    <thead>
                        <tr class="border-b">
                            <th class="p-3">Tipo</th>
                            <th class="p-3">ID</th>
                            <th class="p-3">Código de pregunta o cola</th>
                            <th class="p-3">Detalle</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($records as $record)
                            <tr class="border-b">
                                <td class="p-3">{{ $record->tipo }}</td>
                                <td class="p-3">{{ $record->id }}</td>
                                <td class="p-3">{{ $record->referencia ?? '—' }}</td>
                                <td class="p-3">
                                    @if (in_array($filter, ['queued_jobs', 'running_jobs'], true))
                                        Intentos: {{ $record->detalle }}
                                    @elseif ($record->tipo === 'Trabajo fallido')
                                        Fecha del fallo: {{ $record->detalle }}
                                    @else
                                        {{ $record->detalle }}
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        <div class="mt-4">{{ $records->links() }}</div>
    </main>
</x-app-layout>
