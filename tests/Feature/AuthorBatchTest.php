<?php

use App\Jobs\ProcessBatchFile;
use App\Models\Career;
use App\Models\Prompt;
use App\Models\Question;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->withoutVite();
    Storage::fake();
    Queue::fake();
    $career = Career::create(['name' => 'Medicina QA', 'is_active' => true]);
    $this->author = User::factory()->create(['role' => 'autor', 'activo' => true, 'career_id' => $career->id]);
    $this->actingAs($this->author);
    $this->prompt = Prompt::create([
        'name' => 'Evaluación de prueba',
        'content' => str_repeat('Comprobar enunciado y opciones. ', 3),
        'status' => Prompt::STATUS_ACTIVE,
        'is_active' => true,
        'ai_engine' => 'gemini',
    ]);
    $this->sample = "enunciado,opcion1,opcion2,opcion3,opcion4,respuesta_correcta_idx,bibliografia,argumentacion1,argumentacion2,argumentacion3,argumentacion4\n"
        .'"Pregunta, con coma",A,B,C,D,1,Libro de referencia,uno,dos,tres,cuatro';
});

test('el lote conserva al autor, la carrera y la opción correcta hasta la cola de IA', function ($format) {
    $this->get('/questions/batch-upload')->assertOk()->assertSee('name="prompt_id"', false)
        ->assertSee($this->prompt->name);
    $content = $format === 'csv' ? $this->sample
        : "stem\topcion_a\topcion_b\topcion_c\topcion_d\tcorrecta\nPregunta de prueba\tA\tB\tC\tD\tB";
    $this->post('/questions/batch-upload', [
        'reactivos_file' => UploadedFile::fake()->createWithContent("archivo.$format", $content),
        'ai_engine' => 'gemini',
        'prompt_id' => $this->prompt->id,
    ])->assertSessionHasNoErrors();
    $job = Queue::pushed(ProcessBatchFile::class)->sole();
    Bus::fake();
    $job->handle();
    $q = Question::whereAuthorId($this->author->id)->sole();
    expect($q->career_id)->toBe($this->author->career_id)
        ->and($q->options()->count())->toBe(4)
        ->and($q->options()->whereIsCorrect(true)->sole()->option_text)->toBe('B');
    Bus::assertBatched(fn ($batch) => count($batch->jobs) === 1
        && $batch->jobs[0]->questionId === $q->id
        && $batch->jobs[0]->promptId === $this->prompt->id);
})->with(['csv', 'tsv']);

test('bloquea el prompt incompatible antes de encolar', function ($status, $active, $engine) {
    $this->prompt->update(['status' => $status, 'is_active' => $active]);
    $this->post('/questions/batch-upload', [
        'reactivos_file' => UploadedFile::fake()->createWithContent('archivo.csv', $this->sample),
        'ai_engine' => $engine,
        'prompt_id' => $this->prompt->id,
    ])->assertSessionHasErrors('prompt_id');
    Queue::assertNotPushed(ProcessBatchFile::class);
})->with([['active', true, 'chatgpt'], ['pending_review', false, 'gemini'], ['rejected', false, 'gemini']]);

test('la carga rechaza el índice inválido antes de guardar el lote', function () {
    $this->post('/questions/batch-upload', [
        'reactivos_file' => UploadedFile::fake()->createWithContent('archivo.csv', str_replace(',1,Libro', ',4,Libro', $this->sample)),
        'ai_engine' => 'gemini',
    ])->assertSessionHasErrors('reactivos_file');
    Queue::assertNotPushed(ProcessBatchFile::class);
});
