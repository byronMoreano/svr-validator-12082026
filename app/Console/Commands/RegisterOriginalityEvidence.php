<?php

namespace App\Console\Commands;

use App\Models\Question;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class RegisterOriginalityEvidence extends Command
{
    protected $signature = 'originalidad:evidencia {pregunta : ID del reactivo} {archivo : Informe JSON local}';
    protected $description = 'Registra evidencia de originalidad verificada y vinculada al enunciado por SHA-256';

    public function handle(): int
    {
        $path = $this->argument('archivo');
        if (!is_file($path) || !is_readable($path)) {
            $this->error('No se pudo leer el informe JSON.');
            return self::FAILURE;
        }
        try {
            $data = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
            $input = Validator::make(is_array($data) ? $data : [], [
                'sha256' => ['required', 'regex:/^[a-f0-9]{64}$/'],
                'embedding' => ['required_without:plagiarism', 'array:model,values'],
                'embedding.model' => ['required_with:embedding', 'string', 'max:150'],
                'embedding.values' => ['required_with:embedding', 'array', 'list', 'min:1', 'max:8192'],
                'embedding.values.*' => ['required', 'numeric', 'between:-1,1'],
                'plagiarism' => ['required_without:embedding', 'array:percent,reference'],
                'plagiarism.percent' => ['required_with:plagiarism', 'numeric', 'between:0,100'],
                'plagiarism.reference' => ['required_with:plagiarism', 'string', 'max:500'],
            ])->validate();
            DB::transaction(function () use ($input) {
                $q = Question::query()->lockForUpdate()->findOrFail($this->argument('pregunta'));
                if ($input['sha256'] !== hash('sha256', (string) $q->stem)) {
                    throw new \InvalidArgumentException('El informe corresponde a otro enunciado.');
                }
                $report = $q->validation_report ?? [];
                foreach (['embedding', 'plagiarism'] as $type) {
                    if (!isset($input[$type])) {
                        continue;
                    }
                    $entry = $input[$type];
                    if ($type === 'embedding') {
                        $values = array_map('floatval', $entry['values']);
                        if (!array_filter($values)) {
                            throw new \InvalidArgumentException('Vector de magnitud cero.');
                        }
                        $q->embedding_vector = $values;
                        unset($entry['values']);
                    }
                    $report['originality_evidence'][$type] = $entry + [
                        'sha256' => $input['sha256'], 'registered_at' => now()->toIso8601String(),
                    ];
                }
                $q->validation_report = $report;
                $q->save();
            });
        } catch (ValidationException $e) {
            $this->error(implode(' ', $e->validator->errors()->all()));
            return self::FAILURE;
        } catch (\JsonException|\InvalidArgumentException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }
        $this->info('Evidencia registrada.');
        return self::SUCCESS;
    }
}
