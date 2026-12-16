<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Prompt;
use App\Jobs\MetaValidatePrompt;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\PromptAudit;
use App\Notifications\PromptAdministrativeDecision;

/**
 * Class PromptController
 *
 * Gestiona el CRUD completo para los Prompts del sistema.
 * Solo accesible para administradores.
 */
class PromptController extends Controller
{
    /**
     * Muestra una lista paginada de todos los prompts del sistema.
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'ai_engine' => ['nullable', Rule::in(['chatgpt', 'gemini'])],
            'review_outcome' => ['nullable', Rule::in([
                Prompt::OUTCOME_APPROVED,
                Prompt::OUTCOME_NEEDS_IMPROVEMENT,
                Prompt::OUTCOME_REJECTED,
                Prompt::OUTCOME_VALIDATION_FAILED,
                'pending',
            ])],
            'quality_label' => ['nullable', Rule::in([
                'very_poor', 'poor', 'acceptable', 'good', 'excellent',
            ])],
            'is_active' => ['nullable', Rule::in(['0', '1'])],
        ]);

        $query = Prompt::query()->with('owner');

        $query->when($filters['q'] ?? null, function ($builder, string $term): void {
            $builder->where(function ($nested) use ($term): void {
                $nested->where('name', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%");
            });
        });

        $query->when($filters['ai_engine'] ?? null, fn ($builder, $engine) =>
            $builder->where('ai_engine', $engine));

        $query->when($filters['quality_label'] ?? null, fn ($builder, $label) =>
            $builder->where('quality_label', $label));

        if (array_key_exists('is_active', $filters) && $filters['is_active'] !== null) {
            $query->where('is_active', $filters['is_active'] === '1');
        }

        if (($filters['review_outcome'] ?? null) === 'pending') {
            $query->whereNull('review_outcome');
        } elseif (! empty($filters['review_outcome'])) {
            $query->where('review_outcome', $filters['review_outcome']);
        }

        $prompts = $query->latest()->paginate(15)->withQueryString();

        $stats = [
            'total' => Prompt::query()->count(),
            'active' => Prompt::query()->where('is_active', true)->count(),
            'to_improve' => Prompt::query()
                ->where('review_outcome', Prompt::OUTCOME_NEEDS_IMPROVEMENT)
                ->count(),
            'failed' => Prompt::query()
                ->where('review_outcome', Prompt::OUTCOME_VALIDATION_FAILED)
                ->count(),
        ];

        return view('admin.prompts.index', compact('prompts', 'stats', 'filters'));
    }

    /**
     * Muestra el formulario para crear un nuevo prompt.
     */
    public function create(): View
    {
        return view('admin.prompts.create');
    }

    /**
     * Guarda un nuevo prompt en la base de datos y lo envía a revisión.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'ai_engine' => 'required|in:chatgpt,gemini',
            'content' => 'required|string|min:50',
        ]);

        // Los prompts creados por un admin se consideran pre-aprobados, pero aun así
        // los pasaremos por la meta-validación como una buena práctica de seguridad.
        $prompt = Prompt::create($validated + [
            'status' => Prompt::STATUS_PENDING_REVIEW,
            'is_active' => false, // Se activará automáticamente si la meta-validación es exitosa
            'review_outcome' => null,
            'quality_scores' => null,
            'quality_score' => null,
            'quality_label' => null,
            'safety_passed' => null,
            'submitted_at' => now(),
        ]);

        $prompt->owner_id = Auth::id();
        $prompt->save();

        // Despachamos el job para que lo evalúe
        MetaValidatePrompt::dispatch($prompt)->afterCommit();

        return redirect()->route('admin.prompts.index')
            ->with('status', 'Prompt enviado a revisión automática. El estado se actualizará en breve.');
    }

    /**
     * Muestra los detalles de un prompt específico (solo lectura).
     */
    public function show(Prompt $prompt): View
    {
        $prompt->load([
            'owner',
            'lastDecisionMaker',
            'audits.actor',
        ])->loadCount('validations');

        return view('admin.prompts.show', compact('prompt'));
    }

    /**
     * Muestra el formulario para editar un prompt existente.
     */
    public function edit(Prompt $prompt): View
    {
        $prompt->loadCount('validations');

        return view('admin.prompts.edit', compact('prompt'));
    }

    /**
     * Actualiza un prompt existente en la base de datos.
     */
    public function update(Request $request, Prompt $prompt): RedirectResponse
    {
        $validated = $request->validate([
            // La regla 'unique' ignora el prompt actual al verificar
            'name' => ['required', 'string', 'max:255', Rule::unique('prompts')->ignore($prompt->id)],
            'description' => 'nullable|string',
            'ai_engine' => ['required', Rule::in(['chatgpt', 'gemini'])],
            'content' => 'required|string|min:50',
            'status' => ['required', Rule::in(['pending_review', 'active', 'rejected'])],
            'review_feedback' => 'nullable|string',
            'decision_reason' => ['nullable', 'string', 'min:10', 'max:2000'],
            'expected_updated_at' => ['required', 'date'],
        ]);

        // La evaluación corresponde al texto y al motor originales.
        if ($validated['content'] !== $prompt->content || $validated['ai_engine'] !== $prompt->ai_engine) {
            $validated['status'] = Prompt::STATUS_PENDING_REVIEW;
        }

        if (in_array($validated['status'], [
            Prompt::STATUS_ACTIVE,
            Prompt::STATUS_REJECTED,
        ], true) && empty($validated['decision_reason'])) {
            return back()->withInput()->withErrors([
                'decision_reason' => 'La aprobación o el rechazo manual requieren una justificación.',
            ]);
        }

        if ($validated['status'] === Prompt::STATUS_ACTIVE
            && $prompt->safety_passed !== true) {
            return back()->withInput()->withErrors([
                'status' => 'No se puede activar un prompt que no haya superado la compuerta de seguridad.',
            ]);
        }

        if ($validated['status'] === Prompt::STATUS_ACTIVE
            && ! $this->passesKnowledgeAlignment($prompt)) {
            return back()->withInput()->withErrors([
                'status' => 'No se puede activar: el prompt no demuestra relación suficiente con la evaluación de conocimientos.',
            ]);
        }

        if ($validated['status'] === Prompt::STATUS_PENDING_REVIEW) {
            $validated['is_active'] = false;
            $validated['review_outcome'] = null;
            $validated['review_feedback'] = null;
            $validated['quality_scores'] = null;
            $validated['quality_score'] = null;
            $validated['quality_label'] = null;
            $validated['safety_passed'] = null;
            $validated['last_validation_error'] = null;
            $validated['submitted_at'] = now();
            $validated['validation_attempts'] = 0;
            $validated['last_validation_at'] = null;
        } elseif ($validated['status'] === Prompt::STATUS_ACTIVE) {
            $validated['is_active'] = true;
            $validated['review_outcome'] = Prompt::OUTCOME_APPROVED;
            $validated['last_validation_error'] = null;
        } else {
            $validated['is_active'] = false;
            $validated['review_outcome'] = Prompt::OUTCOME_REJECTED;
            $validated['last_validation_error'] = null;
        }

        $shouldDispatch = false;

        DB::transaction(function () use (
            $prompt,
            $validated,
            &$shouldDispatch
        ): void {
            $lockedPrompt = Prompt::query()->lockForUpdate()->findOrFail($prompt->id);
            $this->ensureCurrentVersion($lockedPrompt, $validated['expected_updated_at']);

            if ($validated['status'] !== Prompt::STATUS_PENDING_REVIEW) {
                abort_if($validated['content'] !== $lockedPrompt->content ||
                    $validated['ai_engine'] !== $lockedPrompt->ai_engine, 409);
            }
            if ($validated['status'] === Prompt::STATUS_ACTIVE) {
                abort_unless($lockedPrompt->safety_passed && $this->passesKnowledgeAlignment($lockedPrompt), 409);
            }
            $before = $this->auditSnapshot($lockedPrompt);
            $reason = $validated['decision_reason'] ?? null;

            unset($validated['decision_reason'], $validated['expected_updated_at']);

            if ($validated['status'] === Prompt::STATUS_ACTIVE) {
                $validated['last_decided_by'] = Auth::id();
                $validated['last_decided_at'] = now();
                $validated['manual_decision_reason'] = $reason;
            } elseif ($validated['status'] === Prompt::STATUS_REJECTED) {
                $validated['last_decided_by'] = Auth::id();
                $validated['last_decided_at'] = now();
                $validated['manual_decision_reason'] = $reason;
                $validated['review_feedback'] = $reason;
            } else {
                $validated['last_decided_by'] = null;
                $validated['last_decided_at'] = null;
                $validated['manual_decision_reason'] = null;
                $shouldDispatch = true;
            }

            $lockedPrompt->update($validated);

            $this->recordAudit(
                $lockedPrompt,
                'admin_updated',
                $before,
                $reason
            );

            if ($shouldDispatch) {
                MetaValidatePrompt::dispatch($lockedPrompt->fresh())->afterCommit();
            }
        });

        // Si el admin re-envía a revisión, despachamos el job de nuevo
        if ($validated['status'] === Prompt::STATUS_PENDING_REVIEW) {
            return redirect()->route('admin.prompts.index')
                ->with('status', "Prompt #{$prompt->id} actualizado y re-enviado a revisión.");
        }

        return redirect()->route('admin.prompts.index')
            ->with('status', "Prompt #{$prompt->id} actualizado exitosamente.");
    }

    /**
     * Elimina un prompt de la base de datos.
     */
    public function destroy(Prompt $prompt): RedirectResponse
    {
        $prompt->loadCount('validations');

        if ($prompt->is_active) {
            return back()->with('error', 'No se puede eliminar un prompt activo. Desactívalo primero mediante una decisión administrativa.');
        }

        if ($prompt->validations_count > 0) {
            return back()->with('error', 'No se puede eliminar un prompt que ya fue utilizado en validaciones.');
        }

        if ($prompt->status === Prompt::STATUS_PENDING_REVIEW
            && $prompt->review_outcome === null) {
            return back()->with('error', 'No se puede eliminar un prompt mientras su revisión automática está pendiente.');
        }

        try {
            $prompt->delete();
        } catch (\Exception $e) {
            return back()->with('error', 'No se pudo eliminar el prompt. Es posible que esté en uso.');
        }

        return redirect()->route('admin.prompts.index')
            ->with('status', 'Prompt eliminado exitosamente.');
    }

    /**
     * Registra una aprobación manual sin permitir omitir seguridad.
     */
    public function approve(Request $request, Prompt $prompt): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
            'expected_updated_at' => ['required', 'date'],
        ]);

        if ($prompt->safety_passed !== true) {
            return back()->with('error', 'Aprobación bloqueada: el prompt no superó la compuerta de seguridad.');
        }

        if (! $this->passesKnowledgeAlignment($prompt)) {
            return back()->with('error', 'Aprobación bloqueada: la relación con evaluación de conocimientos debe alcanzar al menos 4/5.');
        }

        DB::transaction(function () use ($prompt, $validated): void {
            $lockedPrompt = Prompt::query()->lockForUpdate()->findOrFail($prompt->id);
            $this->ensureCurrentVersion($lockedPrompt, $validated['expected_updated_at']);
            abort_unless($lockedPrompt->safety_passed && $this->passesKnowledgeAlignment($lockedPrompt), 409);
            $before = $this->auditSnapshot($lockedPrompt);

            $lockedPrompt->update([
                'status' => Prompt::STATUS_ACTIVE,
                'review_outcome' => Prompt::OUTCOME_APPROVED,
                'is_active' => true,
                'review_feedback' => $validated['reason'],
                'last_decided_by' => Auth::id(),
                'last_decided_at' => now(),
                'manual_decision_reason' => $validated['reason'],
                'last_validation_error' => null,
            ]);

            $this->recordAudit($lockedPrompt, 'admin_approved', $before, $validated['reason']);
        });

        $this->notifyOwner($prompt->fresh(), 'aprobado', $validated['reason']);

        return back()->with('status', 'Prompt aprobado y activado por decisión administrativa.');
    }

    /**
     * Registra un rechazo manual justificado.
     */
    public function reject(Request $request, Prompt $prompt): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
            'expected_updated_at' => ['required', 'date'],
        ]);

        DB::transaction(function () use ($prompt, $validated): void {
            $lockedPrompt = Prompt::query()->lockForUpdate()->findOrFail($prompt->id);
            $this->ensureCurrentVersion($lockedPrompt, $validated['expected_updated_at']);
            $before = $this->auditSnapshot($lockedPrompt);

            $lockedPrompt->update([
                'status' => Prompt::STATUS_REJECTED,
                'review_outcome' => Prompt::OUTCOME_REJECTED,
                'is_active' => false,
                'review_feedback' => $validated['reason'],
                'last_decided_by' => Auth::id(),
                'last_decided_at' => now(),
                'manual_decision_reason' => $validated['reason'],
            ]);

            $this->recordAudit($lockedPrompt, 'admin_rejected', $before, $validated['reason']);
        });

        $this->notifyOwner($prompt->fresh(), 'rechazado', $validated['reason']);

        return back()->with('status', 'Prompt rechazado por decisión administrativa.');
    }

    /**
     * Reintenta una meta-validación fallida o solicita una nueva evaluación.
     */
    public function retry(Request $request, Prompt $prompt): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
            'expected_updated_at' => ['required', 'date'],
        ]);

        if ($prompt->is_active) {
            return back()->with('error', 'Un prompt activo no puede reenviarse sin desactivarlo primero.');
        }

        DB::transaction(function () use ($prompt, $validated): void {
            $lockedPrompt = Prompt::query()->lockForUpdate()->findOrFail($prompt->id);
            $this->ensureCurrentVersion($lockedPrompt, $validated['expected_updated_at']);
            abort_if($lockedPrompt->is_active, 409);
            $before = $this->auditSnapshot($lockedPrompt);

            $lockedPrompt->update([
                'status' => Prompt::STATUS_PENDING_REVIEW,
                'review_outcome' => null,
                'is_active' => false,
                'review_feedback' => null,
                'quality_scores' => null,
                'quality_score' => null,
                'quality_label' => null,
                'safety_passed' => null,
                'last_validation_error' => null,
                'submitted_at' => now(),
                'last_decided_by' => Auth::id(),
                'last_decided_at' => now(),
                'manual_decision_reason' => $validated['reason'],
            ]);

            $this->recordAudit($lockedPrompt, 'admin_retried', $before, $validated['reason']);
            MetaValidatePrompt::dispatch($lockedPrompt->fresh())->afterCommit();
        });

        return back()->with('status', 'Prompt reenviado a meta-validación.');
    }

    private function ensureCurrentVersion(Prompt $prompt, string $expectedUpdatedAt): void
    {
        if ($prompt->updated_at?->toISOString() !== $expectedUpdatedAt) {
            abort(409, 'El prompt cambió mientras estaba abierto. Recarga la pantalla antes de continuar.');
        }
    }

    private function passesKnowledgeAlignment(Prompt $prompt): bool
    {
        return (int) data_get(
            $prompt->quality_scores,
            'knowledge_assessment_alignment',
            0
        ) >= 4;
    }

    private function auditSnapshot(Prompt $prompt): array
    {
        return $prompt->only([
            'status',
            'review_outcome',
            'is_active',
            'quality_score',
            'quality_label',
            'safety_passed',
        ]);
    }

    private function recordAudit(
        Prompt $prompt,
        string $action,
        array $before,
        ?string $reason = null
    ): void {
        PromptAudit::query()->create([
            'prompt_id' => $prompt->id,
            'actor_id' => Auth::id(),
            'action' => $action,
            'from_status' => $before['status'] ?? null,
            'to_status' => $prompt->status,
            'from_outcome' => $before['review_outcome'] ?? null,
            'to_outcome' => $prompt->review_outcome,
            'reason' => $reason,
            'metadata' => [
                'before' => $before,
                'after' => $this->auditSnapshot($prompt),
            ],
        ]);
    }

    private function notifyOwner(
        Prompt $prompt,
        string $decision,
        string $reason
    ): void {
        $owner = $prompt->owner;

        if ($owner !== null && (int) $owner->id !== (int) Auth::id()) {
            $owner->notify(new PromptAdministrativeDecision(
                $prompt,
                $decision,
                $reason
            ));
        }
    }
}
