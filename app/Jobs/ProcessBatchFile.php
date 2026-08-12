<?php

namespace App\Jobs;

use App\Models\Question;
use App\Models\User;
use App\Notifications\BatchValidationComplete;
use App\Notifications\BatchValidationFailed;
use Illuminate\Bus\Batch;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use League\Csv\Reader;
use RuntimeException;
use Throwable;

class ProcessBatchFile implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;
    use Batchable;

    public int $tries = 3;

    public int $timeout = 600;

    public bool $failOnTimeout = true;

    private const SUPPORTED_ENGINES = [
        'chatgpt',
        'gemini',
    ];

    private const REQUIRED_HEADERS = [
        'stem',
        'opcion_a',
        'opcion_b',
        'opcion_c',
        'opcion_d',
        'correcta',
    ];

    public function __construct(
        public string $filePath,
        public ?int $userId,
        public string $aiEngineName,
        public ?int $prompt_id = null
    ) {
        $this->onQueue('high');
    }

    public function handle(): void
    {
        $user = User::query()->find($this->userId);

        if ($user === null) {
            Log::error('Usuario no encontrado para procesamiento Batch.', [
                'user_id' => $this->userId,
                'file_path' => $this->filePath,
            ]);

            $this->deleteSourceFile();

            return;
        }

        try {
            $engine = $this->normalizeEngine(
                $this->aiEngineName
            );

            if (! Storage::exists($this->filePath)) {
                throw new RuntimeException(
                    "El archivo {$this->filePath} no existe."
                );
            }

            $absolutePath = Storage::path(
                $this->filePath
            );

            $csv = Reader::createFromPath(
                $absolutePath,
                'r'
            );

            /*
            |--------------------------------------------------------------------------
            | En realidad estamos procesando TSV
            |--------------------------------------------------------------------------
            */

            $csv->setDelimiter("\t");

            $csv->setHeaderOffset(0);

            $this->validateHeaders(
                $csv->getHeader()
            );

            $jobs = [];

            $createdQuestions = 0;

            $rowNumber = 1;

            foreach ($csv->getRecords() as $record) {
                $rowNumber++;

                if ($this->isEmptyRecord($record)) {
                    continue;
                }

                try {
                    $question = $this->createQuestionFromRecord(
                        record: $record,
                        rowNumber: $rowNumber
                    );

                    /*
                    |--------------------------------------------------------------------------
                    | Batch masivo
                    |--------------------------------------------------------------------------
                    |
                    | Cada Job representa una pregunta independiente.
                    | Por eso deferFinalization debe ser FALSE.
                    */

                    $jobs[] = new ValidateQuestionJob(
                        questionId: $question->id,
                        engine: $engine,
                        promptId: $this->prompt_id,
                        deferFinalization: false
                    );

                    $createdQuestions++;
                } catch (Throwable $rowException) {
                    Log::error(
                        'No se pudo importar una fila del archivo Batch.',
                        [
                            'file_path' => $this->filePath,
                            'row_number' => $rowNumber,
                            'exception_class' => $rowException::class,
                            'exception_message' => $rowException->getMessage(),
                        ]
                    );

                    /*
                     * Continuamos con las demás filas.
                     */
                    continue;
                }
            }

            if ($jobs === []) {
                throw new RuntimeException(
                    'El archivo no produjo ninguna pregunta válida para procesar.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Datos escalares para callbacks serializados
            |--------------------------------------------------------------------------
            */

            $userId = $user->id;

            $filePath = $this->filePath;

            $batch = Bus::batch($jobs)
                ->name(
                    "Validación masiva - {$filePath}"
                )
                ->onQueue('high')

                /*
                |--------------------------------------------------------------------------
                | Todos los Jobs terminaron
                |--------------------------------------------------------------------------
                */

                ->then(
                    function (Batch $batch) use ($userId): void {
                        $recipient = User::query()->find(
                            $userId
                        );

                        if ($recipient !== null) {
                            $recipient->notify(
                                new BatchValidationComplete(
                                    $batch
                                )
                            );
                        }
                    }
                )

                /*
                |--------------------------------------------------------------------------
                | Algún Job falló
                |--------------------------------------------------------------------------
                */

                ->catch(
                    function (
                        Batch $batch,
                        Throwable $exception
                    ) use ($userId): void {
                        $recipient = User::query()->find(
                            $userId
                        );

                        if ($recipient !== null) {
                            $recipient->notify(
                                new BatchValidationFailed(
                                    $batch,
                                    $exception
                                )
                            );
                        }
                    }
                )

                /*
                |--------------------------------------------------------------------------
                | Limpieza
                |--------------------------------------------------------------------------
                */

                ->finally(
                    function (Batch $batch) use ($filePath): void {
                        Storage::delete(
                            $filePath
                        );

                        Log::info(
                            'Batch de validación masiva finalizado.',
                            [
                                'batch_id' => $batch->id,
                                'file_path' => $filePath,
                                'total_jobs' => $batch->totalJobs,
                                'failed_jobs' => $batch->failedJobs,
                            ]
                        );
                    }
                )

                /*
                |--------------------------------------------------------------------------
                | Permitir fallos parciales
                |--------------------------------------------------------------------------
                */

                ->allowFailures()
                ->dispatch();

            Log::info(
                'Batch masivo despachado.',
                [
                    'batch_id' => $batch->id,
                    'file_path' => $this->filePath,
                    'user_id' => $user->id,
                    'engine' => $engine,
                    'questions_created' => $createdQuestions,
                    'jobs_count' => count($jobs),
                    'prompt_id' => $this->prompt_id,
                ]
            );
        } catch (Throwable $exception) {
            Log::error(
                'Error procesando archivo de validación masiva.',
                [
                    'file_path' => $this->filePath,
                    'user_id' => $this->userId,
                    'engine' => $this->aiEngineName,
                    'exception_class' => $exception::class,
                    'exception_message' => $exception->getMessage(),
                ]
            );

            $this->deleteSourceFile();

            throw $exception;
        }
    }

    /**
     * Crea una pregunta y todas sus opciones dentro de una transacción.
     */
    private function createQuestionFromRecord(
        array $record,
        int $rowNumber
    ): Question {
        return DB::transaction(
            function () use (
                $record,
                $rowNumber
            ): Question {
                $stem = trim(
                    (string) ($record['stem'] ?? '')
                );

                if ($stem === '') {
                    throw new InvalidArgumentException(
                        "Fila {$rowNumber}: el campo stem está vacío."
                    );
                }

                $correctAnswer = strtoupper(
                    trim(
                        (string) (
                            $record['correcta']
                            ?? ''
                        )
                    )
                );

                if (
                    ! in_array(
                        $correctAnswer,
                        ['A', 'B', 'C', 'D'],
                        true
                    )
                ) {
                    throw new InvalidArgumentException(
                        "Fila {$rowNumber}: 'correcta' debe ser A, B, C o D."
                    );
                }

                $optionTexts = [
                    'A' => trim(
                        (string) ($record['opcion_a'] ?? '')
                    ),

                    'B' => trim(
                        (string) ($record['opcion_b'] ?? '')
                    ),

                    'C' => trim(
                        (string) ($record['opcion_c'] ?? '')
                    ),

                    'D' => trim(
                        (string) ($record['opcion_d'] ?? '')
                    ),
                ];

                foreach (
                    $optionTexts as $letter => $text
                ) {
                    if ($text === '') {
                        throw new InvalidArgumentException(
                            "Fila {$rowNumber}: la opción {$letter} está vacía."
                        );
                    }
                }

                $questionData = [
                    'author_id' => $this->userId,

                    'status' => 'en_validacion_ai',

                    'stem' => $stem,

                    'bibliography' =>
                        isset($record['bibliography'])
                        && trim(
                            (string) $record['bibliography']
                        ) !== ''
                            ? trim(
                                (string) $record['bibliography']
                            )
                            : null,
                ];

                /*
                |--------------------------------------------------------------------------
                | Campos opcionales
                |--------------------------------------------------------------------------
                */

                if (
                    isset($record['grado_dificultad'])
                    && trim(
                        (string) $record['grado_dificultad']
                    ) !== ''
                ) {
                    $questionData['grado_dificultad'] =
                        trim(
                            (string) $record['grado_dificultad']
                        );
                }

                if (
                    isset($record['poder_discriminacion'])
                    && trim(
                        (string) $record['poder_discriminacion']
                    ) !== ''
                ) {
                    $questionData['poder_discriminacion'] =
                        trim(
                            (string) $record['poder_discriminacion']
                        );
                }

                $question = Question::query()->create(
                    $questionData
                );

                foreach (
                    $optionTexts as $letter => $text
                ) {
                    $argumentationKey =
                        'argumentacion_'
                        . strtolower($letter);

                    $question
                        ->options()
                        ->create([
                            /*
                            |--------------------------------------------------------------------------
                            | CORRECCIÓN CONFIRMADA
                            |--------------------------------------------------------------------------
                            |
                            | La columna real es option_text.
                            */

                            'option_text' => $text,

                            'is_correct' =>
                                $correctAnswer === $letter,

                            'argumentation' =>
                                isset(
                                    $record[$argumentationKey]
                                )
                                && trim(
                                    (string) $record[$argumentationKey]
                                ) !== ''
                                    ? trim(
                                        (string) $record[
                                            $argumentationKey
                                        ]
                                    )
                                    : null,
                        ]);
                }

                return $question;
            }
        );
    }

    /**
     * Comprueba que el TSV contiene las columnas mínimas.
     *
     * @param array<int, string> $headers
     */
    private function validateHeaders(
        array $headers
    ): void {
        $normalizedHeaders = array_map(
            static fn (string $header): string =>
                mb_strtolower(
                    trim($header)
                ),
            $headers
        );

        $missingHeaders = array_diff(
            self::REQUIRED_HEADERS,
            $normalizedHeaders
        );

        if ($missingHeaders !== []) {
            throw new InvalidArgumentException(
                'El archivo no contiene las columnas requeridas: '
                . implode(
                    ', ',
                    $missingHeaders
                )
            );
        }
    }

    /**
     * Determina si una fila está completamente vacía.
     */
    private function isEmptyRecord(
        array $record
    ): bool {
        foreach ($record as $value) {
            if (
                $value !== null
                && trim((string) $value) !== ''
            ) {
                return false;
            }
        }

        return true;
    }

    /**
     * Normaliza y valida el motor recibido.
     */
    private function normalizeEngine(
        string $engine
    ): string {
        return match (
            mb_strtolower(trim($engine))
        ) {
            'chatgpt',
            'openai',
            'gpt' => 'chatgpt',

            'gemini',
            'google gemini' => 'gemini',

            default => throw new InvalidArgumentException(
                "Motor de IA no soportado para carga masiva: {$engine}."
            ),
        };
    }

    /**
     * Elimina de forma segura el archivo fuente.
     */
    private function deleteSourceFile(): void
    {
        try {
            if (
                Storage::exists(
                    $this->filePath
                )
            ) {
                Storage::delete(
                    $this->filePath
                );
            }
        } catch (Throwable $exception) {
            Log::error(
                'No se pudo eliminar el archivo temporal.',
                [
                    'file_path' => $this->filePath,
                    'exception_message' =>
                        $exception->getMessage(),
                ]
            );
        }
    }

    /**
     * Estrategia de reintentos del Job importador.
     *
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [
            60,
            300,
        ];
    }
}