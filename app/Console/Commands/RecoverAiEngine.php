<?php

namespace App\Console\Commands;

use App\Models\Question;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use SplFileObject;

class RecoverAiEngine extends Command
{
    protected $signature = 'svr:motores-fallidos {--aplicar : Guardar las coincidencias verificadas}';
    protected $description = 'Identifica motores de errores anteriores con los registros locales de Laravel';

    public function handle(): int
    {
        $rows = Question::where('status', 'error_validacion_ai')->get()->keyBy('id');
        $matches = [];
        $marker = 'Pregunta movida a error_validacion_ai. ';
        if ($rows->isEmpty()) {
            $this->info('Sin errores de validación IA.');
            return self::SUCCESS;
        }
        foreach (glob(storage_path('logs/laravel*.log')) ?: [] as $path) {
            if (!is_readable($path)) {
                continue;
            }
            foreach (new SplFileObject($path) as $line) {
                if (!$line || !str_contains($line, $marker)
                    || !preg_match('/^\[(\d{4}-\d\d-\d\d \d\d:\d\d:\d\d)\]/', $line, $time)) {
                    continue;
                }
                $data = json_decode(trim(explode($marker, $line, 2)[1]), true);
                if (!is_array($data) || !is_numeric($data['question_id'] ?? null)
                    || !is_string($data['message'] ?? null)
                    || !in_array($data['engine'] ?? null, ['gemini','chatgpt'], true)) {
                    continue;
                }
                $q = $rows->get((int) $data['question_id']);
                if (!$q || !$q->updated_at || !$q->revision_feedback
                    || mb_substr($data['message'], 0, 2000) !== $q->revision_feedback
                    || abs($q->updated_at->getTimestamp() - strtotime($time[1])) > 5) {
                    continue;
                }
                $matches[$q->id][$data['engine']] = true;
            }
        }

        $saved = 0;
        foreach ($rows as $row) {
            $engines = array_keys($matches[$row->id] ?? []);
            $stored = isset($row->validation_report['failed_ai_engine']);
            $verified = !$stored && count($engines) === 1;
            $engine = $verified ? $engines[0] : $row->failedAiEngine();
            $source = $stored ? 'registro' : ($verified ? 'log' : ($engine ? 'mensaje' : 'sin evidencia'));
            $this->line("#{$row->id} {$row->code} | ".($engine ?? 'Sin identificar')." | $source");
            if (!$verified || !$this->option('aplicar')) {
                continue;
            }
            $saved += DB::transaction(function () use ($row, $engine) {
                $current = Question::lockForUpdate()->find($row->id);
                if (!$current || $current->status !== 'error_validacion_ai'
                    || $current->revision_feedback !== $row->revision_feedback
                    || $current->getRawOriginal('updated_at') !== $row->getRawOriginal('updated_at')
                    || isset($current->validation_report['failed_ai_engine'])) {
                    return 0;
                }
                $current->timestamps = false;
                $current->validation_report = array_replace($current->validation_report ?? [], [
                    'failed_ai_engine' => $engine,
                ]);
                return (int) $current->saveQuietly();
            });
        }
        $this->info('Motores guardados desde el log: '.$saved);
        return self::SUCCESS;
    }
}
