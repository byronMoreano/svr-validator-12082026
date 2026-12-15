<?php

namespace App\Console\Commands;

use App\Models\Career;
use App\Models\Option;
use App\Models\Question;
use App\Models\User;
use App\Services\QuestionImageService;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class ImportEhepQuestions extends Command
{
    protected $signature = 'questions:import-ehep
                            {file : Ruta al archivo CSV}
                            {--author_id= : ID del usuario autor}
                            {--career_id= : ID de la carrera}
                            {--status=borrador : Estado inicial}
                            {--images-dir= : Carpeta base de medios referidos en el CSV}
                            {--replace : Reemplaza una pregunta existente con el mismo ID de origen}
                            {--dry-run : Valida sin guardar datos}';

    protected $description =
        'Importa preguntas EHEP/CACES con imágenes, DICOM, NIfTI y video en el enunciado.';

    private const ALLOWED_STATUSES = [
        'borrador', 'en_validacion_ai', 'revisado_por_ai',
        'error_validacion_ai', 'en_revision_humana',
        'necesita_correccion', 'aprobado',
        'en_validacion_comparativa', 'revisado_comparativo',
        'fallo_comparativo', 'rechazado', 'activo',
        'pendiente_de_revision', 'rechazado_permanentemente',
    ];

    private const REQUIRED_COLUMNS = [
        'ID', 'Componente', 'Subcomponente', 'Tema', 'Dificultad',
        'Nivel_cognitivo', 'Enunciado', 'A', 'B', 'C', 'D',
        'Correcta', 'Justificacion', 'Bibliografia',
        'Fuente_estructura_CACES',
    ];

    public function handle(QuestionImageService $mediaService): int
    {
        try {
            $csvFile = $this->resolveFilePath((string) $this->argument('file'));
            $authorId = $this->requirePositiveIntegerOption('author_id');
            $careerId = $this->requirePositiveIntegerOption('career_id');
            $status = trim((string) $this->option('status'));
            $replace = (bool) $this->option('replace');
            $dryRun = (bool) $this->option('dry-run');
            $mediaDir = $this->resolveMediaDirectory(
                $csvFile,
                $this->option('images-dir')
            );

            $this->validateStatus($status);
            $this->validateAuthor($authorId);
            $this->validateCareer($careerId);

            $rows = $this->readCsv($csvFile);

            $created = 0;
            $replaced = 0;
            $skipped = 0;
            $mediaCount = 0;
            $errors = [];

            foreach ($rows as $index => $row) {
                $lineNumber = $index + 2;

                try {
                    $normalized = $this->validateAndNormalizeRow(
                        $row,
                        $lineNumber,
                        $mediaDir
                    );

                    if ($dryRun) {
                        foreach ($normalized['media_groups'] as $group) {
                            foreach ($group['files'] as $item) {
                                $this->makeUploadedFile($item['source']);
                            }
                        }

                        $created++;
                        $mediaCount += array_sum(array_map(
                            fn ($group) => count($group['files']),
                            $normalized['media_groups']
                        ));
                        continue;
                    }

                    $storedPhysical = [];

                    try {
                        $result = DB::transaction(function () use (
                            $normalized,
                            $authorId,
                            $careerId,
                            $status,
                            $replace,
                            $mediaService,
                            &$storedPhysical
                        ): array {
                            if (DB::getDriverName() === 'pgsql') {
                                DB::select('select pg_advisory_xact_lock(481101217, hashtext(?))', [$normalized['code']]);
                            }
                            $existing = Question::query()
                                ->where('validation_report->source_code', $normalized['code'])
                                ->orWhere('code', $normalized['code'])
                                ->lockForUpdate()
                                ->first();

                            if ($existing && !$replace) {
                                return ['result' => 'skipped', 'media' => 0];
                            }

                            if ($existing) {
                                $existing->options()->delete();
                                $question = $existing;
                                $resultName = 'replaced';
                            } else {
                                $question = new Question();
                                $resultName = 'created';
                            }

                            $question->fill([
                                'author_id' => $authorId,
                                'career_id' => $careerId,
                                'assigned_validator_id' => null,
                                'tema' => $normalized['tema'],
                                'stem' => $normalized['stem'],
                                'bibliography' => $normalized['bibliography'],
                                'grado_dificultad' => $normalized['difficulty'],
                                'status' => $status,
                                'revision_feedback' => null,
                                'content_hash' => $normalized['content_hash'],
                                'embedding_vector' => null,
                                'validation_report' => [
                                    'import_source' => 'csv',
                                    'source_code' => $normalized['code'],
                                    'component' => $normalized['component'],
                                    'subcomponent' => $normalized['subcomponent'],
                                    'cognitive_level' => $normalized['cognitive_level'],
                                    'caces_structure_source' => $normalized['caces_source'],
                                    'medical_media_count' => array_sum(array_map(
                                        fn ($group) => count($group['files']),
                                        $normalized['media_groups']
                                    )),
                                    'imported_via' => 'questions:import-ehep',
                                ],
                            ]);
                            $question->save();

                            foreach ($normalized['options'] as $option) {
                                Option::query()->create([
                                    'question_id' => $question->id,
                                    'option_text' => $option['text'],
                                    'is_correct' => $option['is_correct'],
                                    'argumentation' => $option['is_correct']
                                        ? $normalized['justification']
                                        : null,
                                ]);
                            }

                            $stored = 0;
                            foreach ($normalized['media_groups'] as $group) {
                                $uploaded = array_map(
                                    fn ($item) => $this->makeUploadedFile($item['source']),
                                    $group['files']
                                );

                                $first = $group['files'][0];
                                $saved = $mediaService->storeStemMediaBatch(
                                    $question,
                                    $uploaded,
                                    $first['alt_text'],
                                    $first['caption'],
                                    $first['modality'],
                                            $group['is_series'],
                                    null,
                                    [
                                        'source' => 'questions:import-ehep',
                                        'csv_group' => $group['key'],
                                    ]
                                );

                                $storedPhysical = array_merge($storedPhysical, $saved);
                                $stored += count($saved);
                            }

                            return ['result' => $resultName, 'media' => $stored];
                        });
                    } catch (Throwable $e) {
                        $mediaService->cleanupPhysicalFiles($storedPhysical);
                        throw $e;
                    }

                    match ($result['result']) {
                        'created' => $created++,
                        'replaced' => $replaced++,
                        'skipped' => $skipped++,
                        default => null,
                    };

                    $mediaCount += $result['media'];
                } catch (Throwable $e) {
                    $errors[] = [
                        'line' => $lineNumber,
                        'code' => $row['ID'] ?? 'N/A',
                        'error' => $e->getMessage(),
                    ];
                }
            }

            $this->table(
                ['Resultado', 'Cantidad'],
                [
                    [$dryRun ? 'Válidas' : 'Creadas', $created],
                    ['Reemplazadas', $replaced],
                    ['Omitidas', $skipped],
                    ['Medios detectados/guardados', $mediaCount],
                    ['Con error', count($errors)],
                ]
            );

            if ($errors !== []) {
                $this->table(
                    ['Línea', 'Código', 'Error'],
                    array_map(
                        fn ($error) => [$error['line'], $error['code'], $error['error']],
                        $errors
                    )
                );
                return self::FAILURE;
            }

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }
    }

    private function validateAndNormalizeRow(
        array $row,
        int $lineNumber,
        string $mediaDir
    ): array {
        $code = trim($row['ID'] ?? '');
        $stem = trim($row['Enunciado'] ?? '');
        $correct = strtoupper(trim($row['Correcta'] ?? ''));

        if ($code === '') throw new RuntimeException("Línea {$lineNumber}: ID vacío.");
        if ($stem === '') throw new RuntimeException("Línea {$lineNumber}: Enunciado vacío.");
        if (!in_array($correct, ['A', 'B', 'C', 'D'], true)) {
            throw new RuntimeException("Línea {$lineNumber}: Correcta debe ser A, B, C o D.");
        }

        $options = [];
        foreach (['A', 'B', 'C', 'D'] as $letter) {
            $text = trim($row[$letter] ?? '');
            if ($text === '') {
                throw new RuntimeException("Línea {$lineNumber}: opción {$letter} vacía.");
            }
            $options[] = [
                'letter' => $letter,
                'text' => $text,
                'is_correct' => $letter === $correct,
            ];
        }

        $tema = trim($row['Tema'] ?? '')
            ?: trim($row['Subcomponente'] ?? '')
            ?: trim($row['Componente'] ?? '');

        $bibliography = trim($row['Bibliografia'] ?? '');
        $justification = trim($row['Justificacion'] ?? '');
        $mediaGroups = $this->extractMediaGroups($row, $mediaDir, $lineNumber);

        $hashParts = [
            $stem,
            ...array_column($options, 'text'),
            $correct,
            $bibliography,
        ];

        foreach ($mediaGroups as $group) {
            foreach ($group['files'] as $item) {
                $hashParts[] = hash_file('sha256', $item['source']) ?: '';
            }
        }

        return [
            'csv_file' => (string) $this->argument('file'),
            'code' => $code,
            'component' => trim($row['Componente'] ?? ''),
            'subcomponent' => trim($row['Subcomponente'] ?? ''),
            'tema' => $tema,
            'difficulty' => $this->normalizeDifficulty(trim($row['Dificultad'] ?? '')),
            'cognitive_level' => trim($row['Nivel_cognitivo'] ?? ''),
            'stem' => $stem,
            'bibliography' => $bibliography !== '' ? $bibliography : null,
            'justification' => $justification !== '' ? $justification : null,
            'caces_source' => trim($row['Fuente_estructura_CACES'] ?? ''),
            'options' => $options,
            'media_groups' => array_values($mediaGroups),
            'content_hash' => hash('sha256', implode('|', $hashParts)),
        ];
    }

    /**
     * Soporta el formato nuevo Media_N_* y, sin eliminar compatibilidad,
     * el formato anterior Imagen_N_*.
     */
    private function extractMediaGroups(array $row, string $mediaDir, int $lineNumber): array
    {
        $items = [];

        foreach ($row as $column => $value) {
            if (!preg_match('/^(Media|Imagen)_(\d+)$/', $column, $matches)) {
                continue;
            }

            $prefix = $matches[1];
            $number = (int) $matches[2];
            $filename = trim((string) $value);
            if ($filename === '') continue;

            $source = $this->resolveMediaPath($filename, $mediaDir);
            $groupKey = trim((string) ($row["{$prefix}_{$number}_Grupo"] ?? ''));
            if ($groupKey === '') $groupKey = "individual-{$number}";

            $items[$groupKey] ??= [
                'key' => $groupKey,
                'is_series' => !str_starts_with($groupKey, 'individual-'),
                'files' => [],
            ];

            $items[$groupKey]['files'][] = [
                'source' => $source,
                'alt_text' => trim((string) ($row["{$prefix}_{$number}_Alt"] ?? '')) ?: null,
                'caption' => trim((string) ($row["{$prefix}_{$number}_Pie"] ?? '')) ?: null,
                'modality' => trim((string) ($row["{$prefix}_{$number}_Modalidad"] ?? 'AUTO')) ?: 'AUTO',
            ];
        }

        return $items;
    }

    private function makeUploadedFile(string $path): UploadedFile
    {
        return new UploadedFile(
            $path,
            basename($path),
            mime_content_type($path) ?: 'application/octet-stream',
            null,
            true
        );
    }

    private function resolveFilePath(string $file): string
    {
        foreach ([$file, base_path($file), storage_path('app/' . ltrim($file, '/\\'))] as $candidate) {
            if (is_file($candidate) && is_readable($candidate)) {
                return realpath($candidate) ?: $candidate;
            }
        }
        throw new RuntimeException("No se encontró el CSV: {$file}");
    }

    private function resolveMediaDirectory(string $csvFile, mixed $option): string
    {
        $raw = trim((string) ($option ?? ''));
        if ($raw === '') return dirname($csvFile);
        foreach ([$raw, base_path($raw), storage_path('app/' . ltrim($raw, '/\\'))] as $candidate) {
            if (is_dir($candidate)) return realpath($candidate) ?: $candidate;
        }
        throw new RuntimeException("No existe --images-dir={$raw}");
    }

    private function resolveMediaPath(string $filename, string $dir): string
    {
        $candidate = is_file($filename)
            ? $filename
            : rtrim($dir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . ltrim($filename, '/\\');
        if (!is_file($candidate) || !is_readable($candidate)) {
            throw new RuntimeException("No se encontró el medio: {$filename}");
        }
        return realpath($candidate) ?: $candidate;
    }

    private function requirePositiveIntegerOption(string $name): int
    {
        $raw = $this->option($name);
        if (filter_var($raw, FILTER_VALIDATE_INT) === false || (int) $raw <= 0) {
            throw new RuntimeException("--{$name} debe ser un entero positivo.");
        }
        return (int) $raw;
    }

    private function validateStatus(string $status): void
    {
        if (!in_array($status, self::ALLOWED_STATUSES, true)) {
            throw new RuntimeException('Estado inválido: ' . $status);
        }
    }

    private function validateAuthor(int $authorId): void
    {
        if (!User::query()->whereKey($authorId)->exists()) {
            throw new RuntimeException("No existe author_id={$authorId}.");
        }
    }

    private function validateCareer(int $careerId): void
    {
        if (!Career::query()->whereKey($careerId)->exists()) {
            throw new RuntimeException("No existe career_id={$careerId}.");
        }
    }

    private function readCsv(string $file): array
    {
        $handle = fopen($file, 'rb');
        if ($handle === false) throw new RuntimeException('No fue posible abrir el CSV.');

        try {
            $header = fgetcsv($handle);
            if ($header === false) throw new RuntimeException('El CSV está vacío.');
            $header = array_map(fn ($value) => $this->stripBom(trim((string) $value)), $header);

            $missing = array_values(array_diff(self::REQUIRED_COLUMNS, $header));
            if ($missing !== []) {
                throw new RuntimeException('Faltan columnas obligatorias: ' . implode(', ', $missing));
            }

            $rows = [];
            while (($data = fgetcsv($handle)) !== false) {
                if (count(array_filter($data, fn ($value) => trim((string) $value) !== '')) === 0) continue;
                if (count($data) !== count($header)) {
                    throw new RuntimeException('Existe una fila con número de columnas distinto al encabezado.');
                }
                $row = array_combine($header, $data);
                if ($row === false) throw new RuntimeException('No fue posible asociar la fila con sus columnas.');
                $rows[] = array_map(fn ($value) => trim((string) $value), $row);
            }
            return $rows;
        } finally {
            fclose($handle);
        }
    }

    private function normalizeDifficulty(string $difficulty): string
    {
        $normalized = Str::of($difficulty)->lower()->ascii()->replace([' ', '-'], '_')->toString();
        return match ($normalized) {
            'muy_facil' => 'muy_facil',
            'facil' => 'facil',
            'media', 'medio', 'mediana', 'moderada', 'moderado' => 'mediana',
            'dificil' => 'dificil',
            'muy_dificil' => 'muy_dificil',
            default => throw new RuntimeException("Dificultad no reconocida: {$difficulty}"),
        };
    }

    private function stripBom(string $value): string
    {
        return preg_replace('/^\xEF\xBB\xBF/', '', $value) ?? $value;
    }
}
