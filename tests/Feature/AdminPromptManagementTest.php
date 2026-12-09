<?php

use App\Jobs\MetaValidatePrompt;
use App\Models\Prompt;
use App\Models\PromptAudit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

test('only administrators can access system prompt management', function () {
    $validator = User::factory()->create(['role' => 'validador']);
    $administrator = User::factory()->create(['role' => 'administrador']);

    $this->actingAs($validator)
        ->get(route('admin.prompts.index'))
        ->assertForbidden();

    $this->actingAs($administrator)
        ->get(route('admin.prompts.index'))
        ->assertOk();
});

test('administrator cannot approve a prompt that fails security or knowledge alignment', function () {
    $administrator = User::factory()->create(['role' => 'administrador']);

    $prompt = Prompt::create([
        'name' => 'Prompt no alineado',
        'description' => 'Contenido genérico.',
        'ai_engine' => 'chatgpt',
        'content' => str_repeat('Genera una conversación sin evaluar conocimientos. ', 3),
        'status' => Prompt::STATUS_PENDING_REVIEW,
        'review_outcome' => Prompt::OUTCOME_NEEDS_IMPROVEMENT,
        'quality_scores' => [
            'security' => 4,
            'knowledge_assessment_alignment' => 2,
        ],
        'quality_score' => 70,
        'quality_label' => 'acceptable',
        'safety_passed' => true,
        'is_active' => false,
    ]);

    $this->actingAs($administrator)
        ->post(route('admin.prompts.approve', $prompt), [
            'reason' => 'Se solicita activar manualmente para comprobar el bloqueo.',
            'expected_updated_at' => $prompt->updated_at->toISOString(),
        ])
        ->assertSessionHas('error');

    expect($prompt->fresh()->is_active)->toBeFalse();
});

test('administrator can approve a safe knowledge assessment prompt with audit trail', function () {
    $administrator = User::factory()->create(['role' => 'administrador']);

    $prompt = Prompt::create([
        'name' => 'Evaluación de conocimientos clínicos',
        'description' => 'Evalúa conocimientos mediante criterios observables.',
        'ai_engine' => 'chatgpt',
        'content' => str_repeat('Evalúa {{PREGUNTA_JSON}} contra {{CRITERIOS}}. ', 3),
        'status' => Prompt::STATUS_PENDING_REVIEW,
        'review_outcome' => Prompt::OUTCOME_NEEDS_IMPROVEMENT,
        'quality_scores' => [
            'security' => 4,
            'knowledge_assessment_alignment' => 5,
        ],
        'quality_score' => 74,
        'quality_label' => 'acceptable',
        'safety_passed' => true,
        'is_active' => false,
    ]);

    $reason = 'La revisión humana confirma seguridad y alineación académica.';

    $this->actingAs($administrator)
        ->post(route('admin.prompts.approve', $prompt), [
            'reason' => $reason,
            'expected_updated_at' => $prompt->updated_at->toISOString(),
        ])
        ->assertSessionHas('status');

    $prompt->refresh();

    expect($prompt->status)->toBe(Prompt::STATUS_ACTIVE)
        ->and($prompt->is_active)->toBeTrue()
        ->and($prompt->last_decided_by)->toBe($administrator->id)
        ->and($prompt->manual_decision_reason)->toBe($reason);

    expect(PromptAudit::query()
        ->where('prompt_id', $prompt->id)
        ->where('action', 'admin_approved')
        ->exists())->toBeTrue();
});

test('administrator retry clears previous scores and dispatches meta validation', function () {
    Queue::fake();

    $administrator = User::factory()->create(['role' => 'administrador']);

    $prompt = Prompt::create([
        'name' => 'Prompt con fallo técnico',
        'description' => 'Requiere un nuevo intento.',
        'ai_engine' => 'gemini',
        'content' => str_repeat('Evalúa conocimientos y devuelve JSON válido. ', 3),
        'status' => Prompt::STATUS_PENDING_REVIEW,
        'review_outcome' => Prompt::OUTCOME_VALIDATION_FAILED,
        'quality_scores' => ['security' => 4],
        'quality_score' => 60,
        'quality_label' => 'acceptable',
        'safety_passed' => true,
        'is_active' => false,
    ]);

    $this->actingAs($administrator)
        ->post(route('admin.prompts.retry', $prompt), [
            'reason' => 'Se reintenta después de comprobar la disponibilidad del proveedor.',
            'expected_updated_at' => $prompt->updated_at->toISOString(),
        ])
        ->assertSessionHas('status');

    $prompt->refresh();

    expect($prompt->review_outcome)->toBeNull()
        ->and($prompt->quality_scores)->toBeNull()
        ->and($prompt->quality_score)->toBeNull()
        ->and($prompt->safety_passed)->toBeNull();

    Queue::assertPushed(MetaValidatePrompt::class);
});

test('administrator cannot delete an active prompt', function () {
    $administrator = User::factory()->create(['role' => 'administrador']);

    $prompt = Prompt::create([
        'name' => 'Prompt activo protegido',
        'description' => 'No debe eliminarse mientras esté activo.',
        'ai_engine' => 'chatgpt',
        'content' => str_repeat('Prompt activo para evaluación de conocimientos. ', 3),
        'status' => Prompt::STATUS_ACTIVE,
        'review_outcome' => Prompt::OUTCOME_APPROVED,
        'is_active' => true,
    ]);

    $this->actingAs($administrator)
        ->delete(route('admin.prompts.destroy', $prompt))
        ->assertSessionHas('error');

    expect(Prompt::query()->whereKey($prompt->id)->exists())->toBeTrue();
});
