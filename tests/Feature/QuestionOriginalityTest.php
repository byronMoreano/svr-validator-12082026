<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Services\QuestionOriginality;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class QuestionOriginalityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32)),
            'database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->integer('career_id');
            $table->string('code')->nullable();
            $table->text('stem');
            $table->string('status');
            $table->text('revision_feedback')->nullable();
            $table->json('validation_report')->nullable();
            $table->json('embedding_vector')->nullable();
            $table->timestamps();
        });
    }

    private function question(string $stem, string $status = 'aprobado', int $career = 1): Question
    {
        return Question::create(['stem' => $stem, 'status' => $status, 'career_id' => $career]);
    }

    private function evidence(Question $q, array $data): void
    {
        $file = tempnam(sys_get_temp_dir(), 'originality');
        try {
            file_put_contents($file, json_encode(['sha256' => hash('sha256', $q->stem)] + $data));
            $this->artisan('originalidad:evidencia', ['pregunta' => $q->id, 'archivo' => $file])
                ->assertSuccessful()->run();
        } finally {
            unlink($file);
        }
    }

    public function test_jaccard_inclusive_and_scope(): void
    {
        config(['validation.lexical_similarity_threshold' => 0.5]);
        $q = $this->question('FIEBRE tos', 'en_revision_humana');
        $this->question('fiebre');
        $this->question('fiebre tos', 'borrador');
        $this->question('fiebre tos', 'aprobado', 2);
        $rules = new QuestionOriginality();
        $r = $rules->assess($q);
        self::assertSame(1, $r['compared']);
        self::assertSame('marcado', $r['level']);
        self::assertSame(0.5, $r['matches'][0]['lexical']);
        self::assertNotNull($rules->approvalError($r, ' '));
        self::assertNull($rules->approvalError($r, 'Evalúan objetivos distintos.'));
    }

    public function test_vectors_must_be_current_and_comparable(): void
    {
        $q = $this->question('fiebre tos', 'en_revision_humana');
        $peer = $this->question('fiebre tos');
        foreach ([$q, $peer] as $item) {
            $this->evidence($item, ['embedding' => ['model' => 'local-v1', 'values' => [1, 0]]]);
        }
        $rules = new QuestionOriginality();
        $r = $rules->assess($q->fresh());
        self::assertSame('bloqueado', $r['level']);
        self::assertNotNull($rules->approvalError($r, 'Justificación.'));
        $peer->update(['stem' => 'otro enunciado']);
        $r = $rules->assess($q->fresh());
        self::assertSame(0, $r['semantic_compared']);
        self::assertSame('sin_alerta', $r['level']);
    }

    public function test_only_verified_current_external_evidence_can_block(): void
    {
        $q = $this->question('Reactivo original');
        $q->update(['validation_report' => ['external_validation' => [
            'deep_plagiarism' => ['percent_copied' => 99],
        ]]]);
        $rules = new QuestionOriginality();
        self::assertSame('sin_alerta', $rules->assess($q)['level']);
        foreach ([[14.9, 'sin_alerta'], [15, 'bloqueado']] as [$percent, $level]) {
            $this->evidence($q, ['plagiarism' => ['percent' => $percent, 'reference' => 'Informe A']]);
            self::assertSame($level, $rules->assess($q->fresh())['level']);
        }
        $q->update(['stem' => 'Reactivo corregido']);
        self::assertSame('sin_alerta', $rules->assess($q->fresh())['level']);
    }

    public function test_signals_from_different_questions_do_not_combine_into_a_block(): void
    {
        config(['validation.semantic_similarity_threshold' => 1]);
        $q = $this->question('fiebre tos', 'en_revision_humana');
        $this->question('fiebre tos');
        $semanticPeer = $this->question('fractura');
        foreach ([$q, $semanticPeer] as $item) {
            $this->evidence($item, ['embedding' => ['model' => 'local-v1', 'values' => [0, 1]]]);
        }
        $r = (new QuestionOriginality())->assess($q->fresh());
        self::assertSame('marcado', $r['level']);
        self::assertSame(2, $r['hits']);
    }

    public function test_review_endpoint_blocks_approval_and_records_human_rejection(): void
    {
        Schema::create('careers', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_active');
        });
        DB::table('careers')->insert(['id' => 1, 'is_active' => true]);
        $reviewer = new \App\Models\User(['role' => 'administrador']);
        $reviewer->id = 7;
        $this->actingAs($reviewer);
        $q = $this->question('Caso revisable', 'en_revision_humana');
        $this->evidence($q, ['plagiarism' => ['percent' => 15, 'reference' => 'Informe revisado']]);
        $url = route('validations.process_review', $q);
        $this->post($url, ['decision' => 'aprobar'])->assertSessionHas('error',
            fn ($message) => str_contains($message, 'Aprobación bloqueada'));
        self::assertSame('en_revision_humana', $q->fresh()->status);
        $this->post($url, ['decision' => 'rechazar', 'revision_feedback' => 'Coincidencia confirmada.'])
            ->assertRedirect(route('validations.index'));
        self::assertSame('rechazado', $q->fresh()->status);
        self::assertSame('bloqueado', data_get($q->fresh()->validation_report, 'originality_review.level'));
    }
}
