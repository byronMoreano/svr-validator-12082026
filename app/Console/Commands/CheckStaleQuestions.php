<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Question;
use App\Notifications\StaleQuestionNotification;
use Illuminate\Support\Facades\Cache;

class CheckStaleQuestions extends Command
{
    protected $signature = 'app:check-stale-questions';
    protected $description = 'Recuerda al autor sus borradores sin actividad durante 72 horas.';

    public function handle(): int
    {
        $cutoff = now()->subHours(72);
        $count = 0;
        $drafts = Question::where('status', 'borrador')
            ->whereRaw('COALESCE(updated_at, created_at) <= ?', [$cutoff])
            ->with('author')->lazyById();

        foreach ($drafts as $question) {
            if (!$question->author?->activo) {
                continue;
            }

            // Evitar avisos repetidos incluso si se solapan dos ejecuciones.
            $key = 'svr:stale:'.$question->id.':'.($question->updated_at ?? $question->created_at)->timestamp;
            if (!Cache::add($key, true, now()->addHours(72))) {
                continue;
            }
            try {
                $question->author->notify(new StaleQuestionNotification($question));
                ++$count;
            } catch (\Throwable $e) {
                Cache::forget($key);
                throw $e;
            }
        }

        $this->info("Recordatorios enviados: $count");
        return self::SUCCESS;
    }
}
