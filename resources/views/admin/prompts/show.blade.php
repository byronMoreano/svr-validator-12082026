<div>
    <x-app-layout>
        <x-slot name="header">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Detalle del Prompt: {{ $prompt->name }}
            </h2>
        </x-slot>

        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-6 md:p-8 space-y-6">

                    @if(session('status')) <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4">{{ session('status') }}</div> @endif
                    @if(session('error')) <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4">{{ session('error') }}</div> @endif
                    <x-validation-errors class="mb-4" />

                    {{-- Metadata del Prompt --}}
                    <div class="grid grid-cols-1 md:grid-cols-5 gap-6 pb-6 border-b">
                        <div>
                            <h3 class="text-sm font-medium text-gray-500">Motor de IA</h3>
                            <p class="mt-1 text-base font-semibold text-gray-900">{{ ucfirst($prompt->ai_engine) }}</p>
                        </div>
                        <div>
                            <h3 class="text-sm font-medium text-gray-500">Propietario</h3>
                            <p class="mt-1 text-base font-semibold text-gray-900">{{ $prompt->owner?->name ?? 'Sin propietario' }}</p>
                        </div>
                        <div>
                            <h3 class="text-sm font-medium text-gray-500">Validaciones que lo usaron</h3>
                            <p class="mt-1 text-base font-semibold text-gray-900">{{ $prompt->validations_count }}</p>
                        </div>
                        <div>
                            <h3 class="text-sm font-medium text-gray-500">Estado de Revisión</h3>
                            <p class="mt-1">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                @switch($prompt->status)
                                    @case('active') bg-green-100 text-green-800 @break
                                    @case('pending_review') bg-yellow-100 text-yellow-800 @break
                                    @case('rejected') bg-red-100 text-red-800 @break
                                @endswitch">
                                    {{ ucfirst(str_replace('_', ' ', $prompt->status)) }}
                                </span>
                            </p>
                        </div>
                        <div>
                            <h3 class="text-sm font-medium text-gray-500">Activo para Usuarios</h3>
                            <p class="mt-1 text-base font-semibold {{ $prompt->is_active ? 'text-green-600' : 'text-red-600' }}">
                                {{ $prompt->is_active ? 'Sí' : 'No' }}
                            </p>
                        </div>
                    </div>

                    @if ($prompt->quality_score !== null && is_array($prompt->quality_scores))
                    <div>
                        <h3 class="text-lg font-bold text-gray-900">Calificación de Calidad</h3>
                        <div class="mt-2 p-4 bg-indigo-50 border border-indigo-200 rounded-md text-sm text-indigo-900">
                            <strong>{{ number_format($prompt->quality_score, 2) }}/100</strong>
                            — {{ ucfirst(str_replace('_', ' ', $prompt->quality_label ?? 'sin_clasificar')) }}
                        </div>
                        <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                            @foreach ([
                                'security' => 'Seguridad',
                                'clarity' => 'Claridad',
                                'objectivity' => 'Objetividad',
                                'structure' => 'Estructura',
                                'json_format' => 'Formato JSON',
                                'variables' => 'Variables',
                                'academic_quality' => 'Calidad académica',
                                'knowledge_assessment_alignment' => 'Evaluación de conocimientos',
                            ] as $key => $label)
                                <div class="p-3 bg-gray-50 border border-gray-200 rounded-md">
                                    <div class="text-xs uppercase text-gray-500">{{ $label }}</div>
                                    <div class="text-xl font-bold text-gray-900">{{ $prompt->quality_scores[$key] ?? 0 }}/5</div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    <!-- Descripción -->
                    @if($prompt->description)
                    <div>
                        <h3 class="text-lg font-bold text-gray-900">Descripción</h3>
                        <p class="mt-2 text-gray-600">{{ $prompt->description }}</p>
                    </div>
                    @endif

                    <!-- Contenido del Prompt -->
                    <div>
                        <h3 class="text-lg font-bold text-gray-900">Contenido del Prompt</h3>
                        <pre class="mt-2 p-4 bg-gray-800 text-white rounded-md text-sm font-mono whitespace-pre-wrap break-words"><code>{{ $prompt->content }}</code></pre>
                    </div>

                    <!-- Feedback de Revisión -->
                    @if($prompt->review_feedback)
                    <div>
                        <h3 class="text-lg font-bold text-gray-900">Feedback de la Revisión</h3>
                        <div class="mt-2 p-4 bg-yellow-50 border border-yellow-200 rounded-md text-sm text-yellow-800">
                            {{ $prompt->review_feedback }}
                        </div>
                    </div>
                    @endif

                    <div class="border-t pt-6">
                        <h3 class="text-lg font-bold text-gray-900">Decisión Administrativa</h3>
                        <p class="mt-1 text-sm text-gray-600">Toda decisión requiere justificación y queda registrada.</p>

                        <div class="mt-4 grid grid-cols-1 lg:grid-cols-3 gap-4">
                            <form action="{{ route('admin.prompts.approve', $prompt) }}" method="POST" class="p-4 border border-green-200 rounded-md bg-green-50">
                                @csrf
                                <input type="hidden" name="expected_updated_at" value="{{ $prompt->updated_at->toISOString() }}">
                                <x-label for="approve_reason" value="Justificación para aprobar" />
                                <textarea id="approve_reason" name="reason" rows="3" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" required></textarea>
                                <button type="submit" class="mt-3 inline-flex items-center px-4 py-2 bg-green-700 text-white rounded-md text-xs font-semibold uppercase disabled:opacity-50" @disabled($prompt->safety_passed !== true || (int) data_get($prompt->quality_scores, 'knowledge_assessment_alignment', 0) < 4)>
                                    Aprobar y activar
                                </button>
                                @if ($prompt->safety_passed !== true)
                                    <p class="mt-2 text-xs text-red-700">Bloqueado: seguridad no superada.</p>
                                @endif
                                @if ((int) data_get($prompt->quality_scores, 'knowledge_assessment_alignment', 0) < 4)
                                    <p class="mt-2 text-xs text-red-700">Bloqueado: evaluación de conocimientos menor que 4/5.</p>
                                @endif
                            </form>

                            <form action="{{ route('admin.prompts.reject', $prompt) }}" method="POST" class="p-4 border border-red-200 rounded-md bg-red-50">
                                @csrf
                                <input type="hidden" name="expected_updated_at" value="{{ $prompt->updated_at->toISOString() }}">
                                <x-label for="reject_reason" value="Justificación para rechazar" />
                                <textarea id="reject_reason" name="reason" rows="3" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" required></textarea>
                                <button type="submit" class="mt-3 inline-flex items-center px-4 py-2 bg-red-700 text-white rounded-md text-xs font-semibold uppercase">Rechazar</button>
                            </form>

                            <form action="{{ route('admin.prompts.retry', $prompt) }}" method="POST" class="p-4 border border-indigo-200 rounded-md bg-indigo-50">
                                @csrf
                                <input type="hidden" name="expected_updated_at" value="{{ $prompt->updated_at->toISOString() }}">
                                <x-label for="retry_reason" value="Motivo para reevaluar" />
                                <textarea id="retry_reason" name="reason" rows="3" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" required></textarea>
                                <button type="submit" class="mt-3 inline-flex items-center px-4 py-2 bg-indigo-700 text-white rounded-md text-xs font-semibold uppercase disabled:opacity-50" @disabled($prompt->is_active)>
                                    Reintentar IA
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="border-t pt-6">
                        <h3 class="text-lg font-bold text-gray-900">Trazabilidad</h3>
                        <div class="mt-3 overflow-x-auto border border-gray-200 rounded-md">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-2 text-left text-xs uppercase text-gray-500">Fecha</th>
                                        <th class="px-4 py-2 text-left text-xs uppercase text-gray-500">Actor</th>
                                        <th class="px-4 py-2 text-left text-xs uppercase text-gray-500">Acción</th>
                                        <th class="px-4 py-2 text-left text-xs uppercase text-gray-500">Cambio</th>
                                        <th class="px-4 py-2 text-left text-xs uppercase text-gray-500">Justificación</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @forelse ($prompt->audits as $audit)
                                        <tr>
                                            <td class="px-4 py-3 text-sm text-gray-600">{{ $audit->created_at?->format('d/m/Y H:i') }}</td>
                                            <td class="px-4 py-3 text-sm text-gray-600">{{ $audit->actor?->name ?? 'Sistema IA' }}</td>
                                            <td class="px-4 py-3 text-sm font-semibold text-gray-900">{{ str_replace('_', ' ', $audit->action) }}</td>
                                            <td class="px-4 py-3 text-sm text-gray-600">{{ $audit->from_outcome ?? $audit->from_status ?? '—' }} → {{ $audit->to_outcome ?? $audit->to_status ?? '—' }}</td>
                                            <td class="px-4 py-3 text-sm text-gray-600">{{ $audit->reason ?? '—' }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="px-4 py-6 text-center text-gray-500">Sin movimientos registrados todavía.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="flex items-center justify-between mt-8 border-t pt-5">
                        <a href="{{ route('admin.prompts.index') }}" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50">Volver a la Lista</a>
                        <a href="{{ route('admin.prompts.edit', $prompt) }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700">Editar Prompt</a>
                    </div>
                </div>
            </div>
        </div>
    </x-app-layout>
</div>
