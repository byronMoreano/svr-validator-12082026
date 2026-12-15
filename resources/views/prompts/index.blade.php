<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Mis propuestas de prompts · {{ $filterLabel }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-6 md:p-8">
                @if (session('status'))
                    <div class="mb-6 p-4 bg-green-50 border border-green-200 rounded-md text-sm text-green-800">
                        {{ session('status') }}
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-md text-sm text-red-800">
                        {{ session('error') }}
                    </div>
                @endif

                <div class="flex items-center justify-between mb-6">
                    <p class="text-gray-600">
                        Consulta el resultado, corrige las propuestas observadas y reintenta las revisiones que tuvieron un fallo técnico.
                    </p>

                    <a href="{{ route('prompts.propose') }}"
                       class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                        Proponer Prompt
                    </a>
                </div>

                <div class="overflow-x-auto border border-gray-200 rounded-md">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Prompt</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Motor</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Estado</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Enviado</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Acciones</th>
                            </tr>
                        </thead>

                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse ($prompts as $prompt)
                                @php
                                    $state = match (true) {
                                        $prompt->status === \App\Models\Prompt::STATUS_ACTIVE => ['Aprobado', 'bg-green-100 text-green-800'],
                                        $prompt->review_outcome === \App\Models\Prompt::OUTCOME_NEEDS_IMPROVEMENT => ['A mejorar', 'bg-yellow-100 text-yellow-800'],
                                        $prompt->review_outcome === \App\Models\Prompt::OUTCOME_REJECTED || ($prompt->review_outcome === null && $prompt->status === \App\Models\Prompt::STATUS_REJECTED) => ['Rechazado', 'bg-red-100 text-red-800'],
                                        $prompt->review_outcome === \App\Models\Prompt::OUTCOME_VALIDATION_FAILED => ['Fallo técnico', 'bg-gray-200 text-gray-800'],
                                        default => ['En revisión', 'bg-blue-100 text-blue-800'],
                                    };
                                @endphp

                                <tr>
                                    <td class="px-6 py-4">
                                        <div class="text-sm font-semibold text-gray-900">{{ $prompt->name }}</div>
                                        <div class="text-xs text-gray-500">{{ \Illuminate\Support\Str::limit($prompt->description, 80) }}</div>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600">{{ ucfirst($prompt->ai_engine) }}</td>
                                    <td class="px-6 py-4">
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $state[1] }}">
                                            {{ $state[0] }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600">
                                        {{ optional($prompt->submitted_at ?? $prompt->created_at)->format('d/m/Y H:i') }}
                                    </td>
                                    <td class="px-6 py-4 text-right text-sm font-medium whitespace-nowrap">
                                        <a href="{{ route('prompts.mine.show', $prompt) }}" class="text-indigo-600 hover:text-indigo-900">
                                            Ver detalle
                                        </a>

                                        @if ($prompt->canBeRevisedByOwner())
                                            <a href="{{ route('prompts.mine.edit', $prompt) }}" class="ml-4 text-amber-700 hover:text-amber-900">
                                                Corregir
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-10 text-center text-gray-500">
                                        No hay propuestas para este criterio.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-6">
                    {{ $prompts->links() }}
                </div>

                <div class="flex items-center justify-start mt-8 border-t pt-5">
                    <a href="{{ route('dashboard') }}"
                       class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                        Volver al Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
