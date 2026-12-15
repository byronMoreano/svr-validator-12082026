<?php

namespace App\Console\Commands;

use App\Models\Criterion;
use App\Models\Prompt;
use App\Models\Question;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoMedicina extends Command
{
    protected $signature = 'demo:medicina {--autor= : Correo de un autor de la carrera} {--validador=byron.moreano@gmail.com} {--aplicar : Insertar el lote}';
    protected $description = 'Previsualiza o instala casos ficticios de control de calidad en PostgreSQL local';

    public function handle(): int
    {
        $rows = json_decode(file_get_contents(resource_path('demo/medicina/casos.json')), true, flags: JSON_THROW_ON_ERROR);
        $this->table(['Código', 'Estado', 'Escenario IA'], array_map(fn ($r) => [$r['code'], $r['status'], $r['scenario'] ?: 'Sin resultado'], $rows));
        if (!$this->option('aplicar')) {
            $this->info('Vista previa. Añada --aplicar para insertar los ejemplos.');
            return self::SUCCESS;
        }
        if (!app()->environment('local', 'testing') || DB::getDriverName() !== 'pgsql') {
            $this->error('Este lote está destinado a PostgreSQL en un entorno local de pruebas.');
            return self::FAILURE;
        }
        $validator = User::where('email', $this->option('validador'))->where('role', 'validador')->where('activo', true)->firstOrFail();
        $authors = User::where('role', 'autor')->where('activo', true)->whereHas('career', fn ($q) => $q->where('is_active', true)->whereRaw('lower(trim(name)) = ?', ['medicina']));
        if ((int) $validator->career_id !== 999999) {
            $authors->where('career_id', $validator->career_id);
        }
        if ($this->option('autor')) {
            $authors->where('email', $this->option('autor'));
        }
        $author = $authors->orderBy('id')->firstOrFail();
        $criteria = Criterion::where('is_active', true)->orderBy('id')->limit(6)->get();
        if ($criteria->isEmpty()) {
            $this->error('Se necesita al menos un criterio activo para los resultados de ejemplo.');
            return self::FAILURE;
        }
        $this->line("Autor: {$author->email} · Validador: {$validator->email} · Carrera: {$author->career_id}");
        DB::transaction(function () use ($rows, $validator, $author, $criteria) {
            DB::select('select pg_advisory_xact_lock(481101215)');
            $ids = array_column($rows, 'code');
            $existing = Question::whereIn('code', $ids)
                ->orWhereIn('validation_report->source_code', $ids)->count();
            if ($existing) {
                $this->warn("Ya existen {$existing} códigos de este lote. Se conserva el contenido actual.");
                return;
            }
            $operators = [];
            $prompts = [];
            foreach (['gemini', 'chatgpt'] as $engine) {
                $operators[$engine] = User::where('role', 'operador_'.$engine)->where('activo', true)->orderBy('id')->firstOrFail();
                $name = 'MED-QA · Revisión clínica · '.$engine;
                if (Prompt::where('name', $name)->exists()) {
                    throw new RuntimeException("Ya existe el prompt {$name}. Se cancela el lote.");
                }
                $prompt = new Prompt(['name' => $name, 'description' => 'Ejemplo sintético para controles locales.',
                    'content' => 'Revisa el enunciado, verifica la coherencia clínica y la mejor respuesta y comprueba la respuesta y sus distractores según los criterios de la plataforma.',
                    'ai_engine' => $engine, 'status' => 'active', 'is_active' => true, 'review_outcome' => 'approved']);
                $prompt->owner_id = $validator->id;
                $prompt->save();
                $prompts[$engine] = $prompt;
            }
            foreach ([
                ['gemini', 'En revisión', 'pending_review', null],
                ['chatgpt', 'A mejorar', 'pending_review', 'needs_improvement'],
                ['gemini', 'Rechazado', 'rejected', 'rejected'],
                ['chatgpt', 'Fallo técnico', 'pending_review', 'validation_failed'],
            ] as [$engine, $label, $status, $outcome]) {
                $prompt = $prompts[$engine]->replicate();
                $prompt->name = 'MED-QA · '.$label.' · '.$engine;
                $prompt->status = $status;
                $prompt->review_outcome = $outcome;
                $prompt->is_active = false;
                $prompt->review_feedback = 'Escenario simulado: '.$label;
                $prompt->last_validation_error = $outcome === 'validation_failed' ? 'Fallo de prueba.' : null;
                $prompt->submitted_at = now();
                $prompt->save();
            }
            foreach ($rows as $row) {
                $reviewed = in_array($row['status'], ['aprobado','necesita_correccion','rechazado_permanentemente'], true);
                $question = Question::create([
                    'stem' => $row['stem'], 'tema' => $row['exam'].' · '.$row['topic'],
                    'bibliography' => $row['bibliography'],
                    'author_id' => $author->id, 'career_id' => $author->career_id, 'status' => $row['status'],
                    'assigned_validator_id' => ($reviewed || $row['status'] === 'en_revision_humana') ? $validator->id : null,
                    'grado_dificultad' => 'mediana', 'poder_discriminacion' => 'moderado',
                    // Vectores sintéticos identificados como tales, exclusivos del ensayo.
                    'embedding_vector' => in_array($row['code'], ['MED-QA-08','MED-QA-16'], true) ? [1, 0] : null,
                    'validation_report' => ['source_code' => $row['code']] + (in_array($row['code'], ['MED-QA-08','MED-QA-16'], true)
                        ? ['originality_evidence' => ['embedding' => ['sha256' => hash('sha256', $row['stem']), 'model' => 'demo-qa-sintetico']]] : []),
                    'revision_feedback' => $reviewed ? 'Decisión simulada para probar la interfaz.' : null,
                ]);
                foreach ($row['options'] as $opt) {
                    $question->options()->create(['option_text' => $opt['text'], 'is_correct' => $opt['correct'], 'argumentation' => $opt['reason']]);
                }
                $runs = match ($row['scenario']) {
                    'gemini','chatgpt' => [$row['scenario'] => true],
                    'ambos' => ['gemini' => true, 'chatgpt' => true],
                    'fallo_gemini' => ['gemini' => false],
                    'parcial' => ['gemini' => true, 'chatgpt' => false],
                    default => [],
                };
                foreach ($runs as $engine => $ok) {
                    $run = $question->validations()->create([
                        'validator_id' => $operators[$engine]->id, 'prompt_id' => $prompts[$engine]->id,
                        'ai_engine' => $engine, 'status' => $ok ? 'completado' : 'failed',
                        'failure_reason' => $ok ? null : 'MED-QA: fallo de transporte simulado.',
                    ]);
                    if ($ok) {
                        foreach ($criteria as $criterion) {
                            $run->responses()->create(['criterion_id' => $criterion->id, 'response' => 'si', 'comment' => 'MED-QA: evaluación simulada.']);
                        }
                    }
                }
                if ($reviewed) {
                    $human = $question->validations()->create(['validator_id' => $validator->id, 'status' => 'completado']);
                    foreach ($criteria as $criterion) {
                        $answer = match ($row['status']) {
                            'aprobado' => 'si', 'necesita_correccion' => 'adecuar', default => 'no',
                        };
                        $human->responses()->create(['criterion_id' => $criterion->id, 'response' => $answer, 'comment' => 'MED-QA: revisión humana simulada.']);
                        if ($answer !== 'si') {
                            DB::table('validation_disagreements')->insert([
                                'question_id' => $question->id, 'criterion_id' => $criterion->id,
                                'human_validator_id' => $validator->id, 'ai_engine' => $row['scenario'],
                                'ai_response' => 'si', 'human_response' => $answer, 'created_at' => now(), 'updated_at' => now(),
                            ]);
                        }
                    }
                }
            }
            $this->info('Lote preparado: 15 casos clínicos y 2 copias para originalidad y 6 prompts de demostración.');
        });
        return self::SUCCESS;
    }
}
