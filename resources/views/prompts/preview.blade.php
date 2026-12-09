<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Vista Previa Segura: {{ $prompt->name }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-6 md:p-8 space-y-6">
                <div class="p-4 bg-blue-50 border border-blue-200 rounded-md text-sm text-blue-800">
                    Resultado local: no se llamó a ChatGPT o Gemini y no se modificó ningún registro.
                </div>

                <div>
                    <h3 class="text-lg font-bold text-gray-900">Prompt resultante</h3>
                    <pre class="mt-2 p-4 bg-gray-800 text-white rounded-md text-sm font-mono whitespace-pre-wrap break-words"><code>{{ $renderedPrompt }}</code></pre>
                </div>

                @if (str_contains($renderedPrompt, '{{PREGUNTA_JSON}}') || str_contains($renderedPrompt, '{{CRITERIOS}}'))
                    <div class="p-4 bg-yellow-50 border border-yellow-200 rounded-md text-sm text-yellow-800">
                        El resultado conserva variables sin reemplazar. Revisa la escritura exacta de las variables disponibles.
                    </div>
                @else
                    <div class="p-4 bg-green-50 border border-green-200 rounded-md text-sm text-green-800">
                        Las variables de prueba fueron reemplazadas correctamente.
                    </div>
                @endif

                <div class="flex items-center justify-start mt-8 border-t pt-5">
                    <a href="{{ route('prompts.mine.show', $prompt) }}"
                       class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                        Volver al Prompt
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
