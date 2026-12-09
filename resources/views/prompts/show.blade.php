<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Detalle del Prompt: {{ $prompt->name }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-6 md:p-8 space-y-6">
                @if (session('status'))
                    <div class="p-4 bg-green-50 border border-green-200 rounded-md text-sm text-green-800">
                        {{ session('status') }}
                    </div>
                @endif

                @php
                    $state = match ($prompt->review_outcome) {
                        \App\Models\Prompt::OUTCOME_APPROVED => ['Aprobado', 'bg-green-100 text-green-800'],
                        \App\Models\Prompt::OUTCOME_NEEDS_IMPROVEMENT => ['A mejorar', 'bg-yellow-100 text-yellow-800'],
                        \App\Models\Prompt::OUTCOME_REJECTED => ['Rechazado', 'bg-red-100 text-red-800'],
                        \App\Models\Prompt::OUTCOME_VALIDATION_FAILED => ['Fallo técnico', 'bg-gray-200 text-gray-800'],
                        default => ['En revisión', 'bg-blue-100 text-blue-800'],
                    };
                @endphp

                <div class="grid grid-cols-1 md:grid-cols-4 gap-6 pb-6 border-b">
                    <div>
                        <h3 class="text-sm font-medium text-gray-500">Motor de IA</h3>
                        <p class="mt-1 text-base font-semibold text-gray-900">{{ ucfirst($prompt->ai_engine) }}</p>
                    </div>
                    <div>
                        <h3 class="text-sm font-medium text-gray-500">Estado</h3>
                        <p class="mt-1">
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $state[1] }}">
                                {{ $state[0] }}
                            </span>
                        </p>
                    </div>
                    <div>
                        <h3 class="text-sm font-medium text-gray-500">Intentos de revisión</h3>
                        <p class="mt-1 text-base font-semibold text-gray-900">{{ $prompt->validation_attempts }}</p>
                    </div>
                    <div>
                        <h3 class="text-sm font-medium text-gray-500">Última revisión</h3>
                        <p class="mt-1 text-base font-semibold text-gray-900">
                            {{ optional($prompt->last_validation_at)->format('d/m/Y H:i') ?? 'Pendiente' }}
                        </p>
                    </div>
                </div>

                @if ($prompt->quality_score !== null && is_array($prompt->quality_scores))
                    @php
                        $qualityLabel = match ($prompt->quality_label) {
                            'very_poor' => 'Muy mala',
                            'poor' => 'Mala',
                            'acceptable' => 'Aceptable',
                            'good' => 'Buena',
                            'excellent' => 'Excelente',
                            default => 'Sin clasificar',
                        };

                        $qualityDimensions = [
                            'security' => 'Seguridad',
                            'clarity' => 'Claridad',
                            'objectivity' => 'Objetividad',
                            'structure' => 'Estructura',
                            'json_format' => 'Formato JSON',
                            'variables' => 'Uso de variables',
                            'academic_quality' => 'Calidad académica',
                            'knowledge_assessment_alignment' => 'Evaluación de conocimientos',
                        ];
                    @endphp

                    <div class="border-b pb-6">
                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <h3 class="text-lg font-bold text-gray-900">Calificación de Calidad</h3>
                                <p class="text-sm text-gray-600">Rúbrica automática de 1 a 5 y resultado ponderado.</p>
                            </div>

                            <div class="text-right">
                                <div class="text-3xl font-bold text-indigo-700">{{ number_format($prompt->quality_score, 2) }}</div>
                                <div class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ $qualityLabel }} / 100</div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                            @foreach ($qualityDimensions as $key => $label)
                                <div class="p-4 bg-gray-50 border border-gray-200 rounded-md">
                                    <div class="text-xs font-medium uppercase tracking-wider text-gray-500">{{ $label }}</div>
                                    <div class="mt-1 text-xl font-bold text-gray-900">
                                        {{ $prompt->quality_scores[$key] ?? 0 }}<span class="text-sm font-normal text-gray-500">/5</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($prompt->description)
                    <div>
                        <h3 class="text-lg font-bold text-gray-900">Descripción</h3>
                        <p class="mt-2 text-gray-600">{{ $prompt->description }}</p>
                    </div>
                @endif

                <div>
                    <h3 class="text-lg font-bold text-gray-900">Contenido del Prompt</h3>
                    <pre class="mt-2 p-4 bg-gray-800 text-white rounded-md text-sm font-mono whitespace-pre-wrap break-words"><code>{{ $prompt->content }}</code></pre>
                </div>

                @if ($prompt->review_feedback)
                    <div>
                        <h3 class="text-lg font-bold text-gray-900">Retroalimentación de la Revisión</h3>
                        <div class="mt-2 p-4 bg-yellow-50 border border-yellow-200 rounded-md text-sm text-yellow-800">
                            {{ $prompt->review_feedback }}
                        </div>
                    </div>
                @endif

                <div class="border-t pt-6">
                    <h3 class="text-lg font-bold text-gray-900">Vista Previa Segura</h3>
                    <p class="mt-1 text-sm text-gray-600">
                        Comprueba localmente el reemplazo de variables. Esta prueba no consume IA ni modifica información del sistema.
                    </p>

                    <form action="{{ route('prompts.mine.preview', $prompt) }}" method="POST" class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                        @csrf

                        <div>
                            <x-label for="sample_question" value="Pregunta JSON de prueba" />
                            <textarea id="sample_question" name="sample_question" rows="7" class="mt-1 block w-full font-mono text-sm border-gray-300 rounded-md shadow-sm" required>{
    "enunciado": "¿Cuál es la capital de Francia?",
    "opciones": [
        {"texto": "Berlín", "es_correcta": false},
        {"texto": "París", "es_correcta": true}
    ]
}</textarea>
                        </div>

                        <div>
                            <x-label for="sample_criteria" value="Criterios de prueba" />
                            <textarea id="sample_criteria" name="sample_criteria" rows="7" class="mt-1 block w-full font-mono text-sm border-gray-300 rounded-md shadow-sm" required>- ID: 1, Criterio: El enunciado es claro y conciso.
- ID: 2, Criterio: Existe una única respuesta correcta.</textarea>
                        </div>

                        <div class="md:col-span-2 text-right">
                            <x-secondary-button type="submit">
                                Generar Vista Previa
                            </x-secondary-button>
                        </div>
                    </form>
                </div>

                <div class="flex items-center justify-between mt-8 border-t pt-5">
                    <a href="{{ route('prompts.mine.index') }}"
                       class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                        Volver a la Lista
                    </a>

                    <div class="flex items-center gap-3">
                        @if ($prompt->review_outcome === \App\Models\Prompt::OUTCOME_VALIDATION_FAILED)
                            <form action="{{ route('prompts.mine.retry', $prompt) }}" method="POST">
                                @csrf
                                <x-secondary-button type="submit">
                                    Reintentar Revisión
                                </x-secondary-button>
                            </form>
                        @endif

                        @if ($prompt->canBeRevisedByOwner())
                            <a href="{{ route('prompts.mine.edit', $prompt) }}"
                               class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                                Corregir Prompt
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
