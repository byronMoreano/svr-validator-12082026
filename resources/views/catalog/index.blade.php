@php
    $section = $questions ? 'Validaciones' : 'Gestión de prompts';
    $listRoute = $questions ? 'catalog.questions' : 'catalog.prompts';
    $scope = match ($engine) {
        'gemini' => 'Gemini',
        'chatgpt' => 'ChatGPT',
        default => null,
    };
    $description = $scope
        ? ($questions ? "Preguntas verificadas por {$scope} para control de calidad." : "Propuestas de prompts para {$scope}.")
        : ($questions ? 'Consulta de preguntas de todos los creadores.' : 'Consulta de prompts de todos los creadores.');
    $columns = $questions
        ? ['Código', 'Tema', 'Carrera', 'Autor', 'Estado', 'Validador asignado', 'Acciones']
        : ['Nombre', 'Motor', 'Propuesto por', 'Estado', 'Acciones'];
@endphp
<x-app-layout>
    <x-slot name="navigation">
        <nav class="bg-white border-b border-gray-100" aria-label="Navegación principal">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center justify-between h-16 gap-2">
                <div class="flex h-full items-center gap-2 sm:gap-8 overflow-x-auto">
                    <a href="{{ route('dashboard') }}" aria-label="Inicio"><x-application-mark class="block h-9 w-auto" /></a>
                    <div class="flex h-full gap-2 sm:gap-8 whitespace-nowrap">
                        <x-nav-link href="{{ route('dashboard') }}" :active="false">Dashboard</x-nav-link>
                        <x-nav-link href="{{ route('catalog.questions') }}" :active="$questions">Validaciones</x-nav-link>
                        <x-nav-link href="{{ route('catalog.prompts') }}" :active="!$questions">Gestión de prompts</x-nav-link>
                    </div>
                </div>
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button type="button" aria-label="Menú de cuenta"><img class="h-8 w-8 rounded-full object-cover" src="{{ auth()->user()->profile_photo_url }}" alt="{{ auth()->user()->name }}"></button>
                    </x-slot>
                    <x-slot name="content">
                        <form method="POST" action="{{ route('logout') }}">@csrf
                            <button type="submit" class="w-full text-left px-4 py-2 text-sm">Cerrar sesión</button>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>
        </nav>
    </x-slot>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $questions ? 'Validador de Reactivos' : $section }}</h2>
        <p class="mt-1 text-sm text-gray-500">{{ $description }}</p>
    </x-slot>
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <section class="bg-white shadow-xl sm:rounded-lg overflow-hidden">
                <div class="p-6">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">
                                {{ $record ? ($questions ? $record->code : $record->name) : ($questions ? 'Catálogo de preguntas' : 'Catálogo de prompts') }}
                            </h3>
                            <p class="mt-1 text-sm text-gray-500">{{ $record ? ($questions ? $record->author?->name : $record->owner?->name) : ($scope ?? 'Todos los creadores') }}</p>
                        </div>
                        @if ($record)
                            <a class="text-sm font-medium underline" href="{{ route($listRoute) }}">Volver al listado</a>
                        @else
                            <p class="text-sm text-gray-500">Total: <strong class="text-gray-900">{{ $rows->total() }}</strong></p>
                        @endif
                    </div>

                    @if ($record)
                        <p class="mb-4 text-sm text-gray-600">Estado: {{ ucfirst(str_replace('_', ' ', $record->status)) }}</p>
                        @if ($questions)
                            <p class="whitespace-pre-wrap">{{ $record->stem }}</p>
                            <ol type="A" class="my-4 space-y-2 pl-6" style="list-style-type:upper-alpha">
                                @foreach ($record->options as $option)
                                    <li>{{ $option->option_text }} @if ($option->is_correct)<strong>(correcta)</strong>@endif
                                        <p class="text-sm text-gray-600">{{ $option->argumentation }}</p></li>
                                @endforeach
                            </ol>
                            @if ($record->bibliography)<h4 class="font-semibold">Bibliografía</h4><p class="whitespace-pre-wrap">{{ $record->bibliography }}</p>@endif
                        @else
                            <p class="mb-4 text-sm text-gray-600">{{ $record->ai_engine }} · {{ $record->description }}</p>
                            <div class="whitespace-pre-wrap break-words">{{ $record->content }}</div>
                        @endif
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50"><tr>
                                    @foreach ($columns as $column)
                                        <th scope="col" class="px-4 py-3 text-xs font-medium text-gray-500 uppercase {{ $loop->last ? 'text-right' : 'text-left' }}">{{ $column }}</th>
                                    @endforeach
                                </tr></thead>
                                <tbody class="bg-white divide-y divide-gray-200 text-sm text-gray-700">
                                    @forelse ($rows as $row)
                                        <tr>
                                            <td class="px-4 py-4 font-medium text-gray-900">{{ $questions ? $row->code : $row->name }}</td>
                                            @if ($questions)
                                                <td class="px-4 py-4">{{ $row->tema ?: '—' }}</td>
                                                <td class="px-4 py-4">{{ $row->career?->name ?? '—' }}</td>
                                            @else
                                                <td class="px-4 py-4">{{ $row->ai_engine }}</td>
                                            @endif
                                            <td class="px-4 py-4">{{ ($questions ? $row->author?->name : $row->owner?->name) ?? '—' }}</td>
                                            <td class="px-4 py-4"><span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full {{ match ($row->status) {
                                                'en_revision_humana' => 'bg-blue-100 text-blue-800',
                                                'revisado_por_ai' => 'bg-yellow-100 text-yellow-800',
                                                'revisado_comparativo' => 'bg-purple-100 text-purple-800',
                                                default => 'bg-gray-100 text-gray-800',
                                            } }}">{{ ucfirst(str_replace('_', ' ', $row->status)) }}</span></td>
                                            @if ($questions)
                                                <td class="px-4 py-4">{{ $row->assignedValidator?->name ?? 'Sin asignar' }}
                                                    <div class="text-xs text-gray-500">{{ $row->assignedValidator?->email }}</div>
                                                </td>
                                            @endif
                                            <td class="px-4 py-4 text-right">
                                                <a class="inline-flex items-center gap-2 px-3 py-2 rounded-md border border-gray-300 bg-gray-100 text-gray-700 hover:bg-gray-200" href="{{ route($listRoute, ['id' => $row->id]) }}">
                                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                                                    Ver
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="{{ count($columns) }}" class="px-4 py-6 text-center text-gray-500">Sin registros para este perfil.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        @if ($rows->hasPages())<div class="mt-4">{{ $rows->links() }}</div>@endif
                    @endif
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
