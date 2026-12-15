<?php

use App\Models\Career;
use App\Models\Question;
use App\Models\User;

test('assigned validator can open and submit an individual review', function () {
    $this->withoutVite();
    $career = Career::create(['name' => 'Medicina QA', 'is_active' => true]);
    $author = User::factory()->create(['role' => 'autor', 'career_id' => $career->id]);
    $validator = User::factory()->create(['role' => 'validador', 'career_id' => $career->id]);
    $other = User::factory()->create(['role' => 'validador', 'career_id' => $career->id]);
    $question = Question::create([
        'stem' => 'Pregunta de prueba para revisión individual.',
        'author_id' => $author->id,
        'career_id' => $career->id,
        'assigned_validator_id' => $validator->id,
        'status' => 'en_revision_humana',
    ]);

    $url = route('validations.show', $question);
    $submit = route('validations.store', $question);
    $decision = ['decision' => 'corregir', 'revision_feedback' => 'Precisar el enunciado.'];

    $this->actingAs($other)->get($url)->assertForbidden();
    $this->post($submit, $decision)->assertForbidden();
    expect($question->fresh()->status)->toBe('en_revision_humana');

    $this->actingAs($validator)->get($url)->assertOk()->assertViewIs('validations.review')
        ->assertSee(route('validations.process_review', $question), false);

    $this->post($submit, ['decision' => 'corregir'])->assertSessionHasErrors('revision_feedback');
    $this->post($submit, $decision)->assertRedirect(route('validations.index'))->assertSessionHas('status');
    $this->assertDatabaseHas('questions', [
        'id' => $question->id, 'status' => 'necesita_correccion',
        'revision_feedback' => $decision['revision_feedback'],
    ]);
    $this->get(route('validations.index'))->assertOk()->assertViewHas('pendingQuestions',
        fn ($pending) => !$pending->contains('id', $question->id));
});
