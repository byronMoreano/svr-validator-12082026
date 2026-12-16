<?php

use App\Jobs\MetaValidatePrompt;
use App\Jobs\ProcessCriteriaCsv;
use App\Models\Criterion;
use App\Models\Prompt;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    Queue::fake();
    $this->withoutVite();
    $this->actingAs(User::factory()->create(['role' => 'administrador', 'activo' => true]));
});

test('cambiar el texto o el motor invalida la aprobación y descarta errores del trabajo anterior', function ($field, $value) {
    $prompt = Prompt::create([
        'name' => 'Control administrativo',
        'ai_engine' => 'gemini',
        'content' => trim(str_repeat('Evaluar los conocimientos con rigor. ', 3)),
        'status' => Prompt::STATUS_ACTIVE,
        'is_active' => true,
        'safety_passed' => true,
        'quality_scores' => ['knowledge_assessment_alignment' => 5],
        'quality_score' => 91,
    ]);
    $oldJob = new MetaValidatePrompt($prompt);
    $input = $prompt->only('name', 'content', 'ai_engine', 'status', 'is_active');
    $input['expected_updated_at'] = $prompt->updated_at->toISOString();
    $input[$field] = $value;
    $this->put(route('admin.prompts.update', $prompt), $input)->assertSessionHasNoErrors();
    $oldJob->failed(new RuntimeException('Evaluación anterior'));
    $prompt->refresh();
    expect($prompt->$field)->toBe($value)
        ->and($prompt->status)->toBe(Prompt::STATUS_PENDING_REVIEW)
        ->and($prompt->is_active)->toBeFalse()
        ->and($prompt->safety_passed)->toBeNull()
        ->and($prompt->quality_scores)->toBeNull()
        ->and($prompt->quality_score)->toBeNull()
        ->and($prompt->last_validation_error)->toBeNull();
    Queue::assertPushed(MetaValidatePrompt::class, 1);
})->with([
    ['content', trim(str_repeat('Validar cada criterio de manera independiente. ', 2))],
    ['ai_engine', 'chatgpt'],
]);

test('el perfil de autor no puede decidir sobre prompts del sistema', function ($action) {
    $prompt = Prompt::create([
        'name' => 'Control de permisos',
        'ai_engine' => 'gemini',
        'content' => trim(str_repeat('Evaluar los conocimientos con rigor. ', 3)),
        'status' => Prompt::STATUS_PENDING_REVIEW,
        'is_active' => false,
    ]);
    $this->actingAs(User::factory()->create(['role' => 'autor', 'activo' => true]))
        ->post(route("admin.prompts.$action", $prompt), [
            'reason' => 'Revisión de permisos administrativos',
            'expected_updated_at' => $prompt->updated_at->toISOString(),
        ])->assertForbidden();
    expect($prompt->fresh()->status)->toBe(Prompt::STATUS_PENDING_REVIEW);
    Queue::assertNothingPushed();
})->with(['approve', 'reject', 'retry']);

test('un CSV mixto informa la fila y tampoco permite cambios parciales desde la cola', function () {
    config(['filesystems.default' => 'criteria-test']);
    Storage::fake('criteria-test');
    $csv = "text,category,sort_order\nPrimero,opciones,1\nSegundo,invalido,2\nTercero,opciones,3";
    $this->post('/admin/criteria-upload', [
        'criteria_file' => UploadedFile::fake()->createWithContent('criterios.csv', $csv),
    ])->assertSessionHasErrors('criteria_file');
    expect(session('errors')->first('criteria_file'))->toContain('Fila 3');
    Queue::assertNotPushed(ProcessCriteriaCsv::class);
    Storage::put('prueba.csv', $csv);
    expect(fn () => (new ProcessCriteriaCsv('prueba.csv', auth()->id()))->handle())
        ->toThrow(ValidationException::class);
    expect(Criterion::whereIn('text', ['Primero', 'Segundo', 'Tercero'])->exists())->toBeFalse();
});

test('la plantilla con BOM y separador de Excel se interpreta correctamente', function () {
    $rows = ProcessCriteriaCsv::parse("\xEF\xBB\xBFtext;category;sort_order\r\nNuevo;argumentacion;7\r\n");
    expect($rows['Nuevo']['sort_order'])->toBe(7);
});

test('la plantilla descargada coincide con la cabecera que importa el lote de Medicina', function () {
    config(['filesystems.default' => 'templates-test']);
    Storage::fake('templates-test');
    $csv = file(base_path('tools/diagnostico/Medicina-15-reactivos-svr.csv'))[0];
    foreach (['/questions-upload/download-template', '/bulk-upload/download-questions-template'] as $url) {
        $response = $this->get($url)->assertOk()->assertDownload('plantilla_preguntas.csv');
        expect(trim($response->streamedContent()))->toBe(trim($csv));
    }
});
