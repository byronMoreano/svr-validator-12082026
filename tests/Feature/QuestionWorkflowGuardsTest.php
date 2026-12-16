<?php

use App\Models\{Career, Criterion, Question, User};
use App\Services\PromptBuilderService;
use Illuminate\Support\Facades\{DB, Notification, Queue};

beforeEach(function () {
    Queue::fake();
    Notification::fake();
    $this->withoutVite();
    $career = Career::create(['name' => 'Medicina QA', 'is_active' => true]);
    foreach (['autor', 'validador', 'administrador'] as $role) {
        $this->{$role} = User::factory()->create([
            'role' => $role, 'career_id' => $career->id, 'activo' => true,
        ]);
    }
    $this->question = Question::create([
        'stem' => 'Pregunta de prueba para el control de estados.',
        'author_id' => $this->autor->id, 'career_id' => $career->id,
        'assigned_validator_id' => $this->validador->id, 'status' => 'borrador',
    ]);
});

test('una cuenta desactivada pierde la sesión antes de modificar la pregunta', function ($role, $state) {
    $q = $this->question;
    $q->update(['status' => $state]);
    $this->actingAs($this->{$role});
    $this->{$role}->update(['activo' => false]);
    $response = match ($role) {
        'autor' => $this->post("/questions/$q->id/submit", ['ai_engine' => 'gemini']),
        'validador' => $this->post("/validations/$q->id/review", ['decision' => 'aprobar']),
        'administrador' => $this->patch("/admin/questions/$q->id/activate"),
    };
    $response->assertForbidden();
    $this->assertGuest('web');
    expect($q->fresh()->status)->toBe($state);
    Queue::assertNothingPushed();
})->with([['autor', 'borrador'], ['validador', 'en_revision_humana'], ['administrador', 'aprobado']]);

test('un prompt requiere aprobación y habilitación al enviar y construir', function ($state, $enabled) {
    $this->actingAs($this->autor);
    $q = $this->question;
    $id = DB::table('prompts')->insertGetId([
        'name' => 'Control', 'ai_engine' => 'gemini', 'content' => 'Texto de control',
        'status' => $state, 'is_active' => $enabled,
    ]);
    $this->post("/questions/$q->id/submit", ['ai_engine' => 'gemini', 'prompt_id' => $id])
        ->assertSessionHasErrors('prompt_id');
    expect($q->fresh()->status)->toBe('borrador');
    $criteria = collect([(new Criterion)->forceFill(['id' => 1, 'text' => 'QA', 'category' => 'formulacion'])]);
    expect(fn () => app(PromptBuilderService::class)->buildForGemini($q, $id, $criteria))
        ->toThrow(RuntimeException::class, "El prompt $id");
    Queue::assertNothingPushed();
})->with([['rejected', false], ['pending_review', true], ['active', false]]);

test('las dos rutas permiten reintentar en comparativa después de un fallo de IA', function ($path) {
    $q = $this->question;
    $q->update(['status' => 'error_validacion_ai']);
    $this->actingAs($this->autor)->post("/questions/$q->id/$path", ['ai_engine' => 'comparative'])
        ->assertSessionHasNoErrors();
    expect($q->fresh()->status)->toBe('en_validacion_comparativa');
})->with(['submit', 'compare-submit']);

test('dos ediciones de la misma versión conservan el primer guardado', function () {
    $q = $this->question;
    $this->actingAs($this->autor);
    $this->get("/questions/$q->id/edit")->assertOk()->assertSee($q->editVersion());
    $input = [
        'edit_version' => $q->editVersion(), 'career_id' => $q->career_id,
        'stem' => 'Primera edición guardada del reactivo.', 'bibliography' => 'Referencia QA',
        'grado_dificultad' => 'facil', 'poder_discriminacion' => 'alto', 'correct_option' => 0,
        'options' => array_map(fn ($text) => ['text' => $text], ['A', 'B', 'C', 'D']),
    ];
    $this->put("/questions/$q->id", $input)->assertSessionHasNoErrors();
    $second = array_replace($input, ['stem' => 'Segunda edición de la misma versión.']);
    $this->put("/questions/$q->id", $second)->assertSessionHasErrors('edit_version');
    expect($q->fresh()->stem)->toBe($input['stem']);
});

test('la base rechaza estados inexistentes después de migrar', function () {
    expect(fn () => DB::table('questions')->where('id', $this->question->id)->update(['status' => 'inexistente']))
        ->toThrow(Illuminate\Database\QueryException::class);
});
