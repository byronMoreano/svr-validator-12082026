<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl">Mis preguntas · {{ $title }}</h2></x-slot>
    <section class="max-w-6xl mx-auto py-8 px-4">
        <div class="flex justify-between items-center mb-4">
            <a class="underline" href="{{ route('dashboard') }}">Volver al panel</a>
            <span>Total: {{ $questions->total() }}</span>
        </div>
        <div class="overflow-x-auto bg-white rounded-lg border">
            <table class="min-w-full text-left">
                <thead><tr><th class="p-3">Código</th><th class="p-3">Tema</th><th class="p-3">Estado actual</th><th class="p-3">Acción</th></tr></thead>
                <tbody>
                    @forelse($questions as $question)
                        <tr class="border-t">
                            <td class="p-3">{{ $question->code ?? $question->id }}</td>
                            <td class="p-3">{{ $question->tema ?? '—' }}</td>
                            <td class="p-3">{{ ucfirst(str_replace('_', ' ', $question->status)) }}</td>
                            <td class="p-3">
                                @can('review', $question)
                                    <a class="underline" href="{{ route('validations.review', $question) }}">Revisar</a>
                                @elsecan('view', $question)
                                    <a class="underline" href="{{ route('questions.show', $question) }}">Ver detalle</a>
                                @else
                                    —
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td class="p-4" colspan="4">No hay preguntas para este criterio.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $questions->links() }}</div>
    </section>
</x-app-layout>
