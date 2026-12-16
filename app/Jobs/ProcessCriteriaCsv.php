<?php
namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\Criterion;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Storage;
use League\Csv\Reader;

class ProcessCriteriaCsv implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public string $filePath, public int $userId) {}

    public static function parse(string $content): array
    {
        $csv = Reader::createFromString($content);
        $csv->setEscape('');
        if (str_contains(strtok($content, "\r\n") ?: '', ';')) {
            $csv->setDelimiter(';');
        }

        $header = array_map('trim', $csv->first());
        if (array_diff(['text', 'category'], $header)
            || count(array_unique($header)) !== count($header)) {
            throw ValidationException::withMessages(['criteria_file' => 'Fila 1. Se requieren las columnas text y category sin repetir.']);
        }

        $rows = [];
        $errors = [];
        foreach ($csv as $offset => $fields) {
            if ($offset === 0) {
                continue;
            }
            $line = $offset + 1;
            $row = count($header) === count($fields) ? array_combine($header, array_map('trim', $fields)) : [];
            $text = $row['text'] ?? '';
            $category = strtolower($row['category'] ?? '');
            $order = ($row['sort_order'] ?? '') === '' ? 0 : $row['sort_order'];
            if (! $row) {
                $errors[] = "Fila $line. Número incorrecto de columnas.";
            } elseif ($text === '' || !mb_check_encoding($text, 'UTF-8') || mb_strlen($text) > 500 || str_contains($text, "\0")) {
                $errors[] = "Fila $line. Se requiere texto UTF-8 de 1 a 500 caracteres.";
            } elseif (!in_array($category, ['formulacion', 'argumentacion', 'bibliografia', 'opciones'], true)) {
                $errors[] = "Fila $line. Categoría inválida. Use formulacion, argumentacion, bibliografia u opciones.";
            } elseif (filter_var($order, FILTER_VALIDATE_INT, ['options' => ['min_range' => -2147483648, 'max_range' => 2147483647]]) === false) {
                $errors[] = "Fila $line. El orden debe ser entero.";
            } else {
                $rows[$text] = ['text' => $text, 'category' => $category, 'is_active' => true, 'sort_order' => (int) $order];
            }
            if (count($errors) >= 20) {
                break;
            }
        }
        if ($errors || !$rows) {
            throw ValidationException::withMessages(['criteria_file' => $errors ?: ['El CSV no contiene criterios.']]);
        }

        return $rows;
    }

    public function handle(): void
    {
        $content = Storage::get($this->filePath);
        if ($content === null) {
            throw new \RuntimeException('No se pudo leer el archivo de criterios.');
        }
        $rows = self::parse($content);
        DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                Criterion::updateOrCreate(['text' => $row['text']], $row);
            }
        }, 3);
        Storage::delete($this->filePath);
    }
}
