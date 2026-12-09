<?php

namespace App\Console\Commands;

use App\Models\QuestionImage;
use App\Services\QuestionImageService;
use Illuminate\Console\Command;
use Throwable;

class SanitizeExistingQuestionMedia extends Command
{
    protected $signature = 'questions:media-sanitize
                            {--question= : Limita la sanitización a un question_id}
                            {--dry-run : Solo informa qué medios serían procesados}';

    protected $description = 'Sanitiza automáticamente medios médicos históricos que aún no tienen privacidad verificada.';

    public function handle(
        QuestionImageService $service
    ): int {
        $query = QuestionImage::query()
            ->where(function ($query): void {
                $query->whereNull('is_anonymized')
                    ->orWhere('is_anonymized', false);
            })
            ->orderBy('question_id')
            ->orderBy('group_key')
            ->orderBy('sort_order')
            ->orderBy('id');

        if ($this->option('question')) {
            $query->where(
                'question_id',
                (int) $this->option('question')
            );
        }

        $items = $query->get();

        if ($items->isEmpty()) {
            $this->info('No existen medios pendientes de sanitización.');
            return self::SUCCESS;
        }

        $groups = $items->groupBy(
            fn (QuestionImage $media): string =>
                $media->question_id
                . '|'
                . ($media->group_key ?: 'media-' . $media->id)
        );

        $this->info(
            'Medios pendientes: '
            . $items->count()
            . ' en '
            . $groups->count()
            . ' grupo(s).'
        );

        if ($this->option('dry-run')) {
            foreach ($groups as $group) {
                $first = $group->first();

                $this->line(
                    'Question #'
                    . $first->question_id
                    . ' | '
                    . strtoupper($first->media_type ?: 'image')
                    . ' | '
                    . $group->count()
                    . ' archivo(s)'
                );
            }

            return self::SUCCESS;
        }

        $processed = 0;
        $failed = 0;

        foreach ($groups as $group) {
            $first = $group->first();

            try {
                $count = $service->resanitizeExistingMedia($group);
                $processed += $count;

                $this->info(
                    'OK Question #'
                    . $first->question_id
                    . ': '
                    . $count
                    . ' medio(s) sanitizado(s).'
                );
            } catch (Throwable $e) {
                $failed += $group->count();

                $this->error(
                    'ERROR Question #'
                    . $first->question_id
                    . ': '
                    . $e->getMessage()
                );
            }
        }

        $this->newLine();
        $this->line("Procesados: {$processed}");
        $this->line("Fallidos/bloqueados: {$failed}");

        if ($failed > 0) {
            $this->warn(
                'Los medios fallidos permanecen bloqueados para visualización hasta que sean sanitizados o sustituidos.'
            );

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
