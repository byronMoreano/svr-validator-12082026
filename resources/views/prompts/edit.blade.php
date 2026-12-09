<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Corregir Prompt: {{ $prompt->name }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-6 md:p-8">
                <p class="text-gray-600 mb-6">
                    Aplica las observaciones recibidas. Al guardar, el prompt volverá automáticamente a revisión.
                </p>

                <x-validation-errors class="mb-4" />

                @if ($prompt->review_feedback)
                    <div class="mb-6 p-4 bg-yellow-50 border border-yellow-200 rounded-md text-sm text-yellow-800">
                        <strong>Retroalimentación:</strong> {{ $prompt->review_feedback }}
                    </div>
                @endif

                <form action="{{ route('prompts.mine.update', $prompt) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="mb-4">
                        <x-label for="name" value="Nombre del Prompt" />
                        <x-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $prompt->name)" required />
                    </div>

                    <div class="mb-4">
                        <x-label for="description" value="Descripción (¿Cuál es su propósito?)" />
                        <textarea id="description" name="description" rows="2" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">{{ old('description', $prompt->description) }}</textarea>
                    </div>

                    <div class="mb-4">
                        <x-label for="ai_engine" value="Diseñado para el motor de IA:" />
                        <select id="ai_engine" name="ai_engine" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                            <option value="chatgpt" @selected(old('ai_engine', $prompt->ai_engine) === 'chatgpt')>ChatGPT</option>
                            <option value="gemini" @selected(old('ai_engine', $prompt->ai_engine) === 'gemini')>Gemini</option>
                        </select>
                    </div>

                    <div class="mb-4">
                        <x-label for="content" value="Contenido completo del Prompt" />
                        <p class="text-xs text-gray-500 mb-2">
                            Variables disponibles: <code class="bg-gray-200 text-red-600 px-1 rounded">@{{PREGUNTA_JSON}}</code> y <code class="bg-gray-200 text-red-600 px-1 rounded">@{{CRITERIOS}}</code>.
                        </p>
                        <textarea id="content"
                                  name="content"
                                  rows="20"
                                  class="mt-1 block w-full font-mono text-sm border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                  required>{{ old('content', $prompt->content) }}</textarea>
                    </div>

                    <div class="flex items-center justify-between mt-8 border-t pt-5">
                        <a href="{{ route('prompts.mine.show', $prompt) }}"
                           class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                            Cancelar
                        </a>

                        <x-button>
                            Guardar y Reenviar
                        </x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
