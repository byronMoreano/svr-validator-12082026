<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessBatchFile;
use App\Models\Question;
use App\Models\Prompt;
use App\Services\BatchQuestionFile;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Class BatchValidationController
 *
 * Gestiona la funcionalidad de subida y procesamiento de archivos
 * para la validación de reactivos por lotes.
 */
class BatchValidationController extends Controller
{
    // Usamos este trait para tener acceso al método $this->authorize(),
    // lo que nos permite centralizar la lógica de permisos en las Policies.
    use AuthorizesRequests;

    /**
     * Muestra el formulario para subir el archivo de validación por lotes.
     *
     * @return \Illuminate\View\View
     */
    public function create(): View
    {
        $this->authorize('create', Question::class);

        $prompts = Prompt::where('status', Prompt::STATUS_ACTIVE)
            ->where('is_active', true)->orderBy('name')->get();

        return view('questions.batch-upload', compact('prompts'));
    }

    /**
     * Valida la solicitud, almacena el archivo subido y despacha
     * un job para su procesamiento en segundo plano.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Question::class);


        $validated = $request->validate([
            'reactivos_file' => ['required', 'file', 'mimes:csv,txt,tsv', 'max:10240'],
            'ai_engine' => ['bail', 'required', 'string', Rule::in(['chatgpt', 'gemini'])],
            'prompt_id' => [
                'bail', 'nullable', 'integer',
                Rule::exists('prompts', 'id')->where('status', Prompt::STATUS_ACTIVE)
                    ->where('is_active', true)->where('ai_engine', is_string($request->input('ai_engine')) ? $request->input('ai_engine') : ''),
            ],
        ], [
            'reactivos_file.required' => 'Debes seleccionar un archivo para subir.',
            'reactivos_file.mimes' => 'Se requiere un archivo CSV, TSV o TXT.',
            'reactivos_file.max' => 'El archivo no puede pesar más de 10MB.', // Ajustado a 10240
            'prompt_id.exists' => 'Elija un prompt activo del motor seleccionado.',
        ]);

        try {
            // Consumir el generador antes de guardar o encolar el archivo.
            iterator_count(BatchQuestionFile::records($request->file('reactivos_file')->getRealPath()));
        } catch (\InvalidArgumentException|\League\Csv\Exception $error) {
            return back()->withErrors(['reactivos_file' => $error->getMessage()])->withInput();
        }

        try {
            $path = $request->file('reactivos_file')->store('batch-uploads');
            if (!$path) {
                throw new \RuntimeException('No se pudo almacenar el archivo del lote.');
            }
            ProcessBatchFile::dispatch(
                $path,
                $request->user()->getKey(),
                $validated['ai_engine'],
                $validated['prompt_id'] ?? null
            );

        } catch (\Exception $e) {
            report($e);
            return back()->with('error', 'No se pudo procesar el archivo en este momento. Por favor, inténtelo de nuevo más tarde.');
        }

        return redirect()->route('questions.index')
            ->with('status', '¡Archivo recibido correctamente! Las preguntas se están creando y validando en segundo plano. Este proceso puede tardar varios minutos.');
    }
}