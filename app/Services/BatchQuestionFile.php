<?php

namespace App\Services;

use Generator;
use InvalidArgumentException;
use League\Csv\Reader;

final class BatchQuestionFile
{
    private const COLUMNS = ['stem', 'opcion_a', 'opcion_b', 'opcion_c', 'opcion_d', 'correcta'];

    /** Admite el CSV del formulario y los TSV históricos del trabajador. */
    public static function records(string $path): Generator
    {
        $csv = Reader::createFromPath($path, 'r');
        $csv->setEscape('');
        $first = $csv->first();
        $line = $first[0] ?? '';
        $csv->setDelimiter(str_contains($line, "\t") ? "\t" : (str_contains($line, ';') ? ';' : ','));
        $header = array_map(static fn ($v) => strtolower(trim((string) $v)), $csv->first());
        $indexed = in_array('respuesta_correcta_idx', $header, true);
        $aliases = ['enunciado' => 'stem', 'bibliografia' => 'bibliography', 'respuesta_correcta_idx' => 'correcta'];
        foreach (['a','b','c','d'] as $i => $letter) {
            $aliases['opcion'.($i+1)] = 'opcion_'.$letter;
            $aliases['argumentacion'.($i+1)] = 'argumentacion_'.$letter;
        }
        $header = array_map(static fn ($key) => $aliases[$key] ?? $key, $header);
        if (array_diff(self::COLUMNS, $header) || count(array_unique($header)) !== count($header)) {
            throw new InvalidArgumentException('Fila 1. Revise las cabeceras de la plantilla de validación por lote.');
        }

        $found = false;
        foreach ($csv as $offset => $fields) {
            if (!$offset) {
                continue;
            }
            $line = $offset + 1;
            $fields = array_map(static fn ($value) => trim((string) $value), $fields);
            if (!array_filter($fields, 'strlen')) {
                continue;
            }
            if (count($fields) !== count($header) || !mb_check_encoding($fields, 'UTF-8')) {
                throw new InvalidArgumentException("Fila $line. Revise el número de columnas y la codificación UTF-8.");
            }
            $row = array_combine($header, $fields);
            foreach (self::COLUMNS as $column) {
                if ($row[$column] === '') {
                    throw new InvalidArgumentException("Fila $line. Falta el valor de $column.");
                }
            }
            $answer = strtoupper($row['correcta']);
            if ($indexed && !in_array($answer, ['0', '1', '2', '3'], true)) {
                throw new InvalidArgumentException("Fila $line. La respuesta debe ser un índice de 0 a 3.");
            }
            $row['correcta'] = $indexed ? 'ABCD'[(int) $answer] : $answer;
            if (!in_array($row['correcta'], ['A', 'B', 'C', 'D'], true)) {
                throw new InvalidArgumentException("Fila $line. La respuesta debe ser A, B, C o D.");
            }
            $found = true;
            yield $line => $row;
        }
        if (!$found) {
            throw new InvalidArgumentException('El archivo no contiene reactivos.');
        }
    }
}
