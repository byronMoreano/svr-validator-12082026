<?php

use App\Jobs\MetaValidatePrompt;
use App\Models\Prompt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

test('validator only sees prompts owned by the authenticated user', function () {
    $validator = User::factory()->create(['role' => 'validador']);
    $otherValidator = User::factory()->create(['role' => 'validador']);

    $ownPrompt = Prompt::create([
        'name' => 'Prompt propio',
        'description' => 'Propuesta visible para su propietario.',
        'ai_engine' => 'chatgpt',
        'content' => str_repeat('Contenido seguro y objetivo. ', 3),
        'status' => Prompt::STATUS_PENDING_REVIEW,
        'is_active' => false,
    ]);
    $ownPrompt->owner_id = $validator->id;
    $ownPrompt->save();

    $foreignPrompt = Prompt::create([
        'name' => 'Prompt ajeno',
        'description' => 'No debe mostrarse a otro validador.',
        'ai_engine' => 'gemini',
        'content' => str_repeat('Contenido perteneciente a otro usuario. ', 3),
        'status' => Prompt::STATUS_PENDING_REVIEW,
        'is_active' => false,
    ]);
    $foreignPrompt->owner_id = $otherValidator->id;
    $foreignPrompt->save();

    $this->actingAs($validator)
        ->get(route('prompts.mine.index'))
        ->assertOk()
        ->assertSee('Prompt propio')
        ->assertDontSee('Prompt ajeno');

    $this->actingAs($validator)
        ->get(route('prompts.mine.show', $foreignPrompt))
        ->assertForbidden();
});

test('validator can correct and resubmit an owned inactive prompt', function () {
    Queue::fake();

    $validator = User::factory()->create(['role' => 'validador']);

    $prompt = Prompt::create([
        'name' => 'Prompt por corregir',
        'description' => 'Primera versión.',
        'ai_engine' => 'chatgpt',
        'content' => str_repeat('Contenido inicial que requiere claridad. ', 3),
        'status' => Prompt::STATUS_PENDING_REVIEW,
        'review_outcome' => Prompt::OUTCOME_NEEDS_IMPROVEMENT,
        'review_feedback' => 'Aclare el formato de respuesta.',
        'quality_scores' => [
            'security' => 4,
            'clarity' => 2,
        ],
        'quality_score' => 62,
        'quality_label' => 'acceptable',
        'is_active' => false,
    ]);
    $prompt->owner_id = $validator->id;
    $prompt->save();

    $response = $this->actingAs($validator)
        ->put(route('prompts.mine.update', $prompt), [
            'name' => 'Prompt corregido',
            'description' => 'Segunda versión.',
            'ai_engine' => 'chatgpt',
            'content' => str_repeat('Contenido corregido, claro, seguro y objetivo. ', 3),
        ]);

    $response->assertRedirect(route('prompts.mine.show', $prompt));

    $prompt->refresh();

    expect($prompt->name)->toBe('Prompt corregido')
        ->and($prompt->status)->toBe(Prompt::STATUS_PENDING_REVIEW)
        ->and($prompt->review_outcome)->toBeNull()
        ->and($prompt->review_feedback)->toBeNull()
        ->and($prompt->quality_scores)->toBeNull()
        ->and($prompt->quality_score)->toBeNull()
        ->and($prompt->quality_label)->toBeNull()
        ->and($prompt->is_active)->toBeFalse()
        ->and($prompt->submitted_at)->not->toBeNull();

    Queue::assertPushed(MetaValidatePrompt::class);
});

test('validator can retry only a technically failed owned prompt', function () {
    Queue::fake();

    $validator = User::factory()->create(['role' => 'validador']);

    $prompt = Prompt::create([
        'name' => 'Prompt con fallo técnico',
        'description' => 'La API no respondió.',
        'ai_engine' => 'gemini',
        'content' => str_repeat('Contenido válido para reintentar la evaluación. ', 3),
        'status' => Prompt::STATUS_PENDING_REVIEW,
        'review_outcome' => Prompt::OUTCOME_VALIDATION_FAILED,
        'review_feedback' => 'No se pudo completar la revisión.',
        'last_validation_error' => 'Timeout de prueba.',
        'is_active' => false,
    ]);
    $prompt->owner_id = $validator->id;
    $prompt->save();

    $this->actingAs($validator)
        ->post(route('prompts.mine.retry', $prompt))
        ->assertRedirect(route('prompts.mine.show', $prompt));

    $prompt->refresh();

    expect($prompt->review_outcome)->toBeNull()
        ->and($prompt->review_feedback)->toBeNull()
        ->and($prompt->last_validation_error)->toBeNull();

    Queue::assertPushed(MetaValidatePrompt::class);
});

test('validator cannot edit an active prompt', function () {
    $validator = User::factory()->create(['role' => 'validador']);

    $prompt = Prompt::create([
        'name' => 'Prompt activo',
        'description' => 'Ya fue aprobado.',
        'ai_engine' => 'chatgpt',
        'content' => str_repeat('Contenido aprobado y actualmente activo. ', 3),
        'status' => Prompt::STATUS_ACTIVE,
        'review_outcome' => Prompt::OUTCOME_APPROVED,
        'is_active' => true,
    ]);
    $prompt->owner_id = $validator->id;
    $prompt->save();

    $this->actingAs($validator)
        ->get(route('prompts.mine.edit', $prompt))
        ->assertForbidden();
});
