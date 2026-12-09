<x-app-layout>
    <x-slot name="header">
        <div class="prompt-width flex flex-wrap justify-between items-center gap-4">
            <div>
                <h2 class="font-bold text-xl leading-tight" style="color:#1F4269;">Gestión de Prompts del Sistema</h2>
                <p class="mt-1 text-sm text-gray-500">Administración, revisión y control de calidad del catálogo.</p>
            </div>
            <a href="{{ route('admin.prompts.create') }}" class="prompt-primary-button">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                Crear Nuevo Prompt
            </a>
        </div>
    </x-slot>

    <div class="min-h-screen py-8" style="background:#F7F8FA;">
        <div class="prompt-width">
            {{-- Notificaciones Flash --}}
            @if(session('status')) <div class="prompt-alert prompt-alert-success">{{ session('status') }}</div> @endif
            @if(session('error')) <div class="prompt-alert prompt-alert-error">{{ session('error') }}</div> @endif

            <div class="prompt-summary-grid mb-6">
                <div class="prompt-kpi-stack">
                    <div class="prompt-kpi kpi-blue"><div class="text-3xl font-bold">{{ $stats['total'] }}</div><div>Total registrados</div></div>
                    <div class="prompt-kpi kpi-green"><div class="text-3xl font-bold">{{ $stats['active'] }}</div><div>Activos</div></div>
                    <div class="prompt-kpi kpi-amber"><div class="text-3xl font-bold">{{ $stats['to_improve'] }}</div><div>A mejorar</div></div>
                    <div class="prompt-kpi kpi-brown"><div class="text-3xl font-bold">{{ $stats['failed'] }}</div><div>Fallos técnicos</div></div>
                </div>

                <section class="prompt-panel prompt-chart-panel">
                    <div class="prompt-chart-heading">
                        <h3>Distribución por Estado</h3>
                        <p>Cantidad de prompts en cada estado de gestión.</p>
                    </div>
                    <div class="prompt-chart-wrap">
                        <canvas id="promptStatusChart"></canvas>
                    </div>
                </section>
            </div>

            <div class="prompt-filter-shell mb-6">
                <form method="GET" action="{{ route('admin.prompts.index') }}" class="prompt-filter-row">
                    <div>
                        <x-label for="q" value="Buscar" />
                        <x-input id="q" name="q" type="text" class="mt-1 block w-full" :value="$filters['q'] ?? ''" placeholder="Nombre o descripción" />
                    </div>
                    <div>
                        <x-label for="ai_engine" value="Motor" />
                        <select id="ai_engine" name="ai_engine" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                            <option value="">Todos</option>
                            <option value="chatgpt" @selected(($filters['ai_engine'] ?? '') === 'chatgpt')>ChatGPT</option>
                            <option value="gemini" @selected(($filters['ai_engine'] ?? '') === 'gemini')>Gemini</option>
                        </select>
                    </div>
                    <div>
                        <x-label for="review_outcome" value="Resultado" />
                        <select id="review_outcome" name="review_outcome" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                            <option value="">Todos</option>
                            <option value="pending" @selected(($filters['review_outcome'] ?? '') === 'pending')>En revisión</option>
                            <option value="approved" @selected(($filters['review_outcome'] ?? '') === 'approved')>Aprobado</option>
                            <option value="needs_improvement" @selected(($filters['review_outcome'] ?? '') === 'needs_improvement')>A mejorar</option>
                            <option value="rejected" @selected(($filters['review_outcome'] ?? '') === 'rejected')>Rechazado</option>
                            <option value="validation_failed" @selected(($filters['review_outcome'] ?? '') === 'validation_failed')>Fallo técnico</option>
                        </select>
                    </div>
                    <div>
                        <x-label for="quality_label" value="Calidad" />
                        <select id="quality_label" name="quality_label" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                            <option value="">Todas</option>
                            @foreach (['very_poor' => 'Muy mala', 'poor' => 'Mala', 'acceptable' => 'Aceptable', 'good' => 'Buena', 'excellent' => 'Excelente'] as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['quality_label'] ?? '') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-label for="is_active" value="Disponibilidad" />
                        <select id="is_active" name="is_active" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                            <option value="">Todos</option>
                            <option value="1" @selected(($filters['is_active'] ?? '') === '1')>Activos</option>
                            <option value="0" @selected(($filters['is_active'] ?? '') === '0')>Inactivos</option>
                        </select>
                    </div>
                    <div class="prompt-action-field">
                        <span>Acción</span>
                        <div class="flex gap-2">
                        <button type="submit" class="prompt-primary-button">Filtrar</button>
                        <a href="{{ route('admin.prompts.index') }}" class="prompt-secondary-button">Limpiar</a>
                        </div>
                    </div>
                </form>
            </div>

            <div class="prompt-panel overflow-hidden">
                <div class="prompt-panel-header flex justify-between items-center gap-4"><div><h3>Catálogo de prompts</h3><p>{{ $prompts->total() }} {{ $prompts->total() === 1 ? 'registro encontrado' : 'registros encontrados' }}.</p></div><span class="prompt-page-pill">Página {{ $prompts->currentPage() }} de {{ $prompts->lastPage() }}</span></div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead style="background:#EEF4FA;">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-bold uppercase" style="color:#1F4269;">Nombre</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Motor IA</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Estado Revisión</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Calidad</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Activo</th>
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse ($prompts as $prompt)
                                @php
                                    $state = match ($prompt->review_outcome) {
                                        \App\Models\Prompt::OUTCOME_APPROVED => ['Aprobado', 'bg-green-100 text-green-800'],
                                        \App\Models\Prompt::OUTCOME_NEEDS_IMPROVEMENT => ['A mejorar', 'bg-yellow-100 text-yellow-800'],
                                        \App\Models\Prompt::OUTCOME_REJECTED => ['Rechazado', 'bg-red-100 text-red-800'],
                                        \App\Models\Prompt::OUTCOME_VALIDATION_FAILED => ['Fallo técnico', 'bg-gray-200 text-gray-800'],
                                        default => ['En revisión', 'bg-blue-100 text-blue-800'],
                                    };
                                @endphp
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-semibold text-gray-900">{{ $prompt->name }}</div>
                                        <div class="text-xs text-gray-500 truncate" style="max-width: 30ch">{{ $prompt->description }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ ucfirst($prompt->ai_engine) }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $state[1] }}">
                                            {{ $state[0] }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                        {{ $prompt->quality_score !== null ? number_format($prompt->quality_score, 2).'/100' : 'Pendiente' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-center">
                                        @if($prompt->is_active)
                                            <span class="text-green-500" title="Visible para usuarios">✓</span>
                                        @else
                                            <span class="text-red-500" title="No visible para usuarios">×</span>
                                        @endif
                                    </td>
                                    
                                    {{-- ========================================================== --}}
                                    {{-- COLUMNA DE "ACCIONES" CON ICONOS --}}
                                    {{-- ========================================================== --}}
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <div class="flex items-center justify-center space-x-4">
                                            {{-- Icono de Ver --}}
                                            <a href="{{ route('admin.prompts.show', $prompt) }}" class="text-gray-500 hover:text-gray-800" title="Ver Detalles">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                            </a>
                                            {{-- Icono de Editar --}}
                                            <a href="{{ route('admin.prompts.edit', $prompt) }}" class="text-indigo-600 hover:text-indigo-900" title="Editar">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                            </a>
                                            {{-- Icono de Eliminar --}}
                                            <form action="{{ route('admin.prompts.destroy', $prompt) }}" method="POST" class="inline-block" onsubmit="return confirm('¿Estás seguro de que quieres eliminar este prompt?');">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:text-red-900" title="Eliminar">
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-12 text-center text-gray-500 italic">No hay prompts en el sistema.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($prompts->hasPages())
                    <div class="p-4 bg-gray-50 border-t">{{ $prompts->links() }}</div>
                @endif
            </div>
        </div>
    </div>
    <style>
        .prompt-width{width:80%;max-width:none;margin-left:auto;margin-right:auto;box-sizing:border-box}
        .prompt-primary-button,.prompt-secondary-button{min-height:42px;display:inline-flex;align-items:center;justify-content:center;gap:.45rem;padding:.65rem 1rem;border-radius:.6rem;font-size:.72rem;font-weight:700;letter-spacing:.04em;text-transform:uppercase;transition:.2s}
        .prompt-primary-button{border:1px solid #1F4269;background:#1F4269;color:#fff;box-shadow:0 4px 12px rgba(31,66,105,.16)}
        .prompt-primary-button:hover{background:#173553;transform:translateY(-1px)}
        .prompt-secondary-button{border:1px solid #CBD5E1;background:#fff;color:#475569}
        .prompt-secondary-button:hover{border-color:#1F4269;color:#1F4269;background:#F8FAFC}
        .prompt-alert{margin-bottom:1.5rem;padding:1rem;border-left:4px solid;border-radius:.6rem;box-shadow:0 3px 12px rgba(15,23,42,.05);font-size:.875rem;font-weight:600}
        .prompt-alert-success{background:#EEF8F2;border-color:#2E7D5A;color:#2E7D5A}
        .prompt-alert-error{background:#FFF0EF;border-color:#B84236;color:#B84236}
        .prompt-panel{border:1px solid #E3E8EF;border-radius:.75rem;background:#fff;box-shadow:0 5px 18px rgba(15,23,42,.06)}
        .prompt-panel-header{padding:1rem 1.25rem;border-bottom:1px solid #EDF0F3;background:#FBFCFD}
        .prompt-panel-header h3{color:#1F4269;font-size:1rem;font-weight:700}
        .prompt-panel-header p{margin-top:.2rem;color:#7A8491;font-size:.75rem}
        .prompt-summary-grid{display:grid;grid-template-columns:40% minmax(0,60%);gap:1.85rem;align-items:stretch}
        .prompt-kpi-stack{display:grid;grid-template-columns:1fr;gap:.75rem}
        .prompt-kpi{min-height:88px;padding:.7rem;border:1px solid #D8E1E9!important;border-radius:.75rem;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;background:#fff!important;box-shadow:0 3px 8px rgba(31,66,105,.08);transition:.2s}
        .prompt-kpi:hover{transform:translateY(-2px);box-shadow:0 7px 18px rgba(15,23,42,.08)}
        .prompt-kpi>div:first-child{font-size:1.4rem}.prompt-kpi>div:last-child{margin-top:.3rem;color:#53647A;font-size:.82rem;font-weight:500}
        .kpi-blue{border-color:#C9D9E7;background:#EEF4FA;color:#1F4269}.kpi-green{border-color:#C9E0D4;background:#EEF8F2;color:#2E7D5A}.kpi-amber{border-color:#EEDCBF;background:#FFF8EB;color:#B9791F}.kpi-brown{border-color:#DED2CA;background:#F8F3F0;color:#6F4E37}
        .prompt-chart-panel{min-height:390px;padding:1.2rem 1.5rem;display:flex;flex-direction:column}
        .prompt-chart-heading h3{color:#1F4269;font-size:1.05rem;font-weight:700}.prompt-chart-heading p{margin-top:.2rem;color:#66758A;font-size:.72rem}
        .prompt-chart-wrap{position:relative;flex:1;min-height:292px;display:flex;align-items:center;justify-content:center;padding:.65rem 1.5rem 0}.prompt-chart-wrap canvas{max-width:100%;max-height:315px}
        .prompt-filter-shell{padding:.8rem;border:1px solid #D6E0E8;border-radius:.8rem;background:#F8FAFC}
        .prompt-filter-row{display:grid;grid-template-columns:1.55fr 1.2fr 1.35fr 1.2fr 1.2fr 1.35fr;gap:1rem;align-items:end}
        .prompt-filter-row label,.prompt-action-field>span{display:block;margin-bottom:.25rem;color:#1F4269;font-size:.7rem;font-weight:700;text-align:center}
        .prompt-filter-row input,.prompt-filter-row select{min-height:40px!important;border-color:#CBD5E1!important;border-radius:.55rem!important;background:#fff!important;font-size:.74rem}
        .prompt-action-field{padding:.3rem .55rem .45rem;border-radius:.65rem;background:#F7EFEA}.prompt-action-field .prompt-primary-button,.prompt-action-field .prompt-secondary-button{flex:1;min-height:34px;padding:.4rem .65rem;font-size:.64rem}
        .prompt-page-pill{padding:.35rem .65rem;border-radius:999px;background:#EEF4FA;color:#1F4269;font-size:.68rem;font-weight:700;white-space:nowrap}
        table tbody tr{transition:background .18s}table tbody tr:hover{background:#FAFCFE}
        @media(max-width:1280px){.prompt-width{width:90%}.prompt-filter-row{grid-template-columns:repeat(3,minmax(0,1fr))}}
        @media(max-width:900px){.prompt-summary-grid{grid-template-columns:1fr;gap:1.25rem}.prompt-kpi-stack{grid-template-columns:repeat(2,1fr)}.prompt-chart-panel{min-height:390px}}
        @media(max-width:700px){.prompt-width{width:calc(100% - 2rem)}.prompt-page-pill{display:none}.prompt-filter-row{grid-template-columns:1fr}.prompt-kpi-stack{grid-template-columns:1fr}.prompt-chart-panel{min-height:400px;padding:1.25rem}.prompt-chart-wrap{min-height:300px;padding:.5rem}}
    </style>

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const canvas = document.getElementById('promptStatusChart');
                if (!canvas || typeof Chart === 'undefined') return;

                const total = Number(@json($stats['total']));
                const active = Number(@json($stats['active']));
                const improve = Number(@json($stats['to_improve']));
                const failed = Number(@json($stats['failed']));
                const other = Math.max(0, total - active - improve - failed);

                new Chart(canvas, {
                    type: 'doughnut',
                    data: {
                        labels: ['Activos', 'A mejorar', 'Fallos técnicos', 'Otros / En revisión'],
                        datasets: [{
                            data: [active, improve, failed, other],
                            backgroundColor: ['#2E7D5A', '#D8922E', '#B84236', '#1F4269'],
                            borderColor: '#FFFFFF',
                            borderWidth: 3,
                            hoverOffset: 5
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '55%',
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: { usePointStyle: true, pointStyle: 'circle', padding: 18, boxWidth: 9, font: { size: 11 } }
                            },
                            tooltip: { callbacks: { label: context => `${context.label}: ${context.parsed}` } }
                        }
                    }
                });
            });
        </script>
    @endpush
</x-app-layout>
