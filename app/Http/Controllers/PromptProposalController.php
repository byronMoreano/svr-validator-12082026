<?php

// app/Http/Controllers/PromptProposalController.php

namespace App\Http\Controllers;

use App\Jobs\MetaValidatePrompt;
use App\Models\Prompt;
use App\Services\ValidatorDashboardFilters;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class PromptProposalController extends Controller
{
    /**
     * Muestra el formulario para proponer un nuevo prompt.
     */
    public function create(): View
    {
        return view('prompts.propose');
    }

    /**
     * Guarda y envía la propuesta de prompt a meta-validación.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'ai_engine' => ['required', Rule::in(['chatgpt', 'gemini'])],
            'content' => 'required|string|min:50',
        ]);

        /*
        |--------------------------------------------------------------------------
        | Crear propuesta
        |--------------------------------------------------------------------------
        |
        | owner_id permite conocer qué usuario entregó el prompt y, por tanto,
        | construir las métricas personales del dashboard del validador.
        |
        | Se asigna directamente después de fill() para no depender de que
        | owner_id esté declarado en $fillable del modelo Prompt actual.
        |
        */
        $prompt = new Prompt();
        $prompt->fill($validated);
        $prompt->owner_id = Auth::id();
        $prompt->status = Prompt::STATUS_PENDING_REVIEW;
        $prompt->is_active = false;
        $prompt->review_outcome = null;
        $prompt->review_feedback = null;
        $prompt->quality_scores = null;
        $prompt->quality_score = null;
        $prompt->quality_label = null;
        $prompt->safety_passed = null;
        $prompt->last_validation_error = null;
        $prompt->submitted_at = now();
        $prompt->save();

        // Despachamos el job para que lo evalúe.
        MetaValidatePrompt::dispatch($prompt)->afterCommit();

        return redirect()
            ->route('dashboard')
            ->with(
                'status',
                '¡Gracias! Tu propuesta de prompt ha sido enviada a revisión automática.'
            );
    }

    /**
     * Lista únicamente los prompts propuestos por el validador autenticado.
     */
    public function index(Request $request): View
    {
        $filter = $request->query('filter', 'total_submitted');
        abort_unless(is_string($filter), 404);
        $prompts = ValidatorDashboardFilters::prompts($request->user(), $filter)
            ->latest()->orderByDesc('id')->paginate(15)->withQueryString();

        return view('prompts.index', [
            'prompts' => $prompts,
            'filterLabel' => ValidatorDashboardFilters::PROMPTS[$filter],
        ]);
    }

    /**
     * Muestra el detalle de una propuesta propia.
     */
    public function show(Prompt $prompt): View
    {
        $this->ensureOwner($prompt);

        return view('prompts.show', compact('prompt'));
    }

    /**
     * Abre la corrección de una propuesta propia no activa.
     */
    public function edit(Prompt $prompt): View
    {
        $this->ensureOwner($prompt);

        abort_unless($prompt->canBeRevisedByOwner(), 403);

        return view('prompts.edit', compact('prompt'));
    }

    /**
     * Guarda la corrección y reinicia de forma consistente su revisión.
     */
    public function update(Request $request, Prompt $prompt): RedirectResponse
    {
        $this->ensureOwner($prompt);
        abort_unless($prompt->canBeRevisedByOwner(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'ai_engine' => ['required', Rule::in(['chatgpt', 'gemini'])],
            'content' => ['required', 'string', 'min:50'],
        ]);

        DB::transaction(function () use ($prompt, $validated): void {
            $prompt->update($validated + [
                'status' => Prompt::STATUS_PENDING_REVIEW,
                'is_active' => false,
                'review_outcome' => null,
                'review_feedback' => null,
                'quality_scores' => null,
                'quality_score' => null,
                'quality_label' => null,
                'safety_passed' => null,
                'last_validation_error' => null,
                'submitted_at' => now(),
            ]);

            MetaValidatePrompt::dispatch($prompt->fresh())->afterCommit();
        });

        return redirect()
            ->route('prompts.mine.show', $prompt)
            ->with('status', 'Prompt corregido y reenviado a revisión automática.');
    }

    /**
     * Reintenta una revisión que falló técnicamente sin alterar el contenido.
     */
    public function retry(Prompt $prompt): RedirectResponse
    {
        $this->ensureOwner($prompt);

        abort_unless(
            $prompt->review_outcome === Prompt::OUTCOME_VALIDATION_FAILED
                && ! $prompt->is_active,
            403
        );

        DB::transaction(function () use ($prompt): void {
            $prompt->update([
                'status' => Prompt::STATUS_PENDING_REVIEW,
                'review_outcome' => null,
                'review_feedback' => null,
                'quality_scores' => null,
                'quality_score' => null,
                'quality_label' => null,
                'safety_passed' => null,
                'last_validation_error' => null,
                'submitted_at' => now(),
                'is_active' => false,
            ]);

            MetaValidatePrompt::dispatch($prompt->fresh())->afterCommit();
        });

        return redirect()
            ->route('prompts.mine.show', $prompt)
            ->with('status', 'La revisión automática fue reenviada a la cola.');
    }

    /**
     * Construye una vista previa local con datos de prueba, sin consumir IA
     * ni modificar preguntas, validaciones o el prompt almacenado.
     */
    public function preview(Request $request, Prompt $prompt): View
    {
        $this->ensureOwner($prompt);

        $validated = $request->validate([
            'sample_question' => ['required', 'string', 'max:10000'],
            'sample_criteria' => ['required', 'string', 'max:10000'],
        ]);

        $renderedPrompt = str_replace(
            ['{{PREGUNTA_JSON}}', '{{CRITERIOS}}'],
            [$validated['sample_question'], $validated['sample_criteria']],
            $prompt->content
        );

        return view('prompts.preview', compact(
            'prompt',
            'renderedPrompt',
            'validated'
        ));
    }

    /**
     * Impide consultar o modificar propuestas pertenecientes a otro usuario.
     */
    private function ensureOwner(Prompt $prompt): void
    {
        abort_unless((int) $prompt->owner_id === (int) Auth::id(), 403);
    }
}
