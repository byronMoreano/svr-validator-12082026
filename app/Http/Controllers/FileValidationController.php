<?php

namespace App\Http\Controllers;

use App\Exceptions\QuestionAlreadyProcessingException;
use App\Jobs\FinalizeQuestionValidationJob;
use App\Jobs\ValidateQuestionJob;
use App\Models\Prompt;
use App\Models\Question;
use App\Services\ParameterService;
use Illuminate\Bus\Batch;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class FileValidationController extends Controller
{
    use AuthorizesRequests;

    /**
     * Estados que indican procesamiento activo.
     */
    private const PROCESSING_STATUSES = [
        'en_validacion_ai',
        'en_validacion_comparativa',
    ];

    /**
     * Estados desde los cuales puede iniciarse
     * una validación desde archivo.
     */
    private const ELIGIBLE_STATUSES = [
        'borrador',
        'necesita_correccion',
        'fallo_comparativo',
    ];

    /**
     * Motores permitidos en esta funcionalidad.
     */
    private const ALLOWED_ENGINES = [
        'chatgpt',
        'gemini',
    ];

    /**
     * Muestra la pantalla de validación mediante
     * uno o varios archivos TXT.
     */
    public function create(): View
    {
        $user = Auth::user();

        $userQuestions = $user
            ->questions()
            ->whereIn(
                'status',
                self::ELIGIBLE_STATUSES
            )
            ->latest()
            ->get();

        return view(
            'validation.from-file.create',
            [
                'questions' => $userQuestions,
            ]
        );
    }

    /**
     * Ejecuta una pregunta contra uno o varios
     * prompts cargados desde archivos TXT.
     */
    public function store(
        Request $request,
        ParameterService $parameters
    ): RedirectResponse {
        /*
        |--------------------------------------------------------------------------
        | Parametrización
        |--------------------------------------------------------------------------
        */

        $maxPrompts = max(
            1,
            $parameters->integer(
                'validation.file.max_prompts',
                10
            )
        );

        $maxFileSizeKb = max(
            1,
            $parameters->integer(
                'validation.file.max_size_kb',
                1024
            )
        );

        $queueName = trim(
            $parameters->string(
                'ai.queue',
                'high'
            )
        );

        if ($queueName === '') {
            $queueName = 'high';
        }

        /*
        |--------------------------------------------------------------------------
        | Validación HTTP
        |--------------------------------------------------------------------------
        */

        $validated = $request->validate([
            'question_id' => [
                'required',
                'integer',

                Rule::exists(
                    'questions',
                    'id'
                )->where(
                    'author_id',
                    Auth::id()
                ),
            ],

            'ai_engine' => [
                'required',
                'string',
                Rule::in(
                    self::ALLOWED_ENGINES
                ),
            ],

            'prompt_file' => [
                'nullable',
                'required_without:prompt_files',
                'file',
                'mimes:txt',
                'max:' . $maxFileSizeKb,
            ],

            'prompt_files' => [
                'nullable',
                'required_without:prompt_file',
                'array',
                'max:' . $maxPrompts,
            ],

            'prompt_files.*' => [
                'file',
                'mimes:txt',
                'max:' . $maxFileSizeKb,
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | Question
        |--------------------------------------------------------------------------
        */

        $question = Question::query()
            ->findOrFail(
                $validated['question_id']
            );

        $this->authorize(
            'submit',
            $question
        );

        $engine =
            strtolower(
                trim(
                    $validated['ai_engine']
                )
            );

        try {
            /*
            |--------------------------------------------------------------------------
            | Consolidar archivos
            |--------------------------------------------------------------------------
            */

            $files = collect();

            if (
                $request->hasFile(
                    'prompt_file'
                )
            ) {
                $files->push(
                    $request->file(
                        'prompt_file'
                    )
                );
            }

            if (
                $request->hasFile(
                    'prompt_files'
                )
            ) {
                foreach (
                    $request->file(
                        'prompt_files'
                    ) as $file
                ) {
                    $files->push(
                        $file
                    );
                }
            }

            if ($files->isEmpty()) {
                return back()
                    ->withInput()
                    ->with(
                        'error',
                        'Debes subir al menos un archivo de prompt.'
                    );
            }

            /*
             * Protección adicional.
             *
             * Evita superar el límite incluso si el request
             * combina prompt_file + prompt_files.
             */

            if (
                $files->count()
                > $maxPrompts
            ) {
                return back()
                    ->withInput()
                    ->with(
                        'error',
                        "Solo puedes procesar hasta {$maxPrompts} prompts por ejecución."
                    );
            }

            /*
            |--------------------------------------------------------------------------
            | Determinar tipo de ejecución
            |--------------------------------------------------------------------------
            |
            | Un prompt:
            |   el Job puede finalizar directamente.
            |
            | Varios prompts:
            |   ningún Job hijo puede finalizar la Question.
            |   el Batch será responsable de hacerlo.
            */

            $multiplePrompts =
                $files->count() > 1;

            /*
            |--------------------------------------------------------------------------
            | Crear prompts + reservar Question
            |--------------------------------------------------------------------------
            */

            $result = DB::transaction(
                function () use (
                    $question,
                    $engine,
                    $files,
                    $multiplePrompts
                ): array {
                    /*
                    |--------------------------------------------------------------------------
                    | Bloqueo
                    |--------------------------------------------------------------------------
                    */

                    $lockedQuestion =
                        Question::query()
                            ->lockForUpdate()
                            ->findOrFail(
                                $question->id
                            );

                    /*
                    |--------------------------------------------------------------------------
                    | Evitar doble procesamiento
                    |--------------------------------------------------------------------------
                    */

                    if (
                        in_array(
                            $lockedQuestion->status,
                            self::PROCESSING_STATUSES,
                            true
                        )
                    ) {
                        throw new QuestionAlreadyProcessingException();
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Validar estado
                    |--------------------------------------------------------------------------
                    */

                    if (
                        ! in_array(
                            $lockedQuestion->status,
                            self::ELIGIBLE_STATUSES,
                            true
                        )
                    ) {
                        throw new RuntimeException(
                            'La pregunta no puede iniciar validación '
                            . "desde el estado '{$lockedQuestion->status}'."
                        );
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Reservar
                    |--------------------------------------------------------------------------
                    */

                    $lockedQuestion->update([
                        'status' =>
                            'en_validacion_ai',
                    ]);

                    $jobs = [];

                    $promptIds = [];

                    /*
                    |--------------------------------------------------------------------------
                    | Crear prompts temporales
                    |--------------------------------------------------------------------------
                    */

                    foreach (
                        $files as $file
                    ) {
                        $content =
                            $file->get();

                        if (
                            ! is_string(
                                $content
                            )
                            || trim(
                                $content
                            ) === ''
                        ) {
                            throw new RuntimeException(
                                'El archivo '
                                . $file
                                    ->getClientOriginalName()
                                . ' está vacío.'
                            );
                        }

                        /*
                         * Nombre único con microsegundos + identificador
                         * aleatorio para evitar colisiones cuando varios
                         * archivos se crean en el mismo segundo.
                         */

                        $prompt = Prompt::query()
                            ->create([
                                'name' =>
                                    'Temporal - '
                                    . now()->format(
                                        'Ymd-His-u'
                                    )
                                    . ' - '
                                    . bin2hex(
                                        random_bytes(3)
                                    )
                                    . ' - '
                                    . $file
                                        ->getClientOriginalName(),

                                'description' =>
                                    'Prompt temporal cargado para '
                                    . 'validación experimental de '
                                    . "la pregunta #{$lockedQuestion->id}.",

                                'ai_engine' =>
                                    $engine,

                                'content' =>
                                    $content,

                                'status' =>
                                    'active',

                                'is_active' =>
                                    true,
                            ]);

                        $promptIds[] =
                            $prompt->id;

                        /*
                        |--------------------------------------------------------------------------
                        | Job
                        |--------------------------------------------------------------------------
                        |
                        | IMPORTANTE:
                        |
                        | varios prompts:
                        |      deferFinalization = true
                        |
                        | un prompt:
                        |      deferFinalization = false
                        */

                        $jobs[] =
                            new ValidateQuestionJob(
                                questionId:
                                    $lockedQuestion->id,

                                engine:
                                    $engine,

                                promptId:
                                    $prompt->id,

                                deferFinalization:
                                    $multiplePrompts
                            );
                    }

                    return [
                        'question_id' =>
                            $lockedQuestion->id,

                        'jobs' =>
                            $jobs,

                        'prompt_ids' =>
                            $promptIds,
                    ];
                }
            );

            /*
            |--------------------------------------------------------------------------
            | Resultado transacción
            |--------------------------------------------------------------------------
            */

            $questionId =
                (int) $result[
                    'question_id'
                ];

            /**
             * @var array<int, ValidateQuestionJob> $jobs
             */
            $jobs =
                $result['jobs'];

            /*
            |--------------------------------------------------------------------------
            | Un solo prompt
            |--------------------------------------------------------------------------
            */

            if (
                count($jobs) === 1
            ) {
                dispatch(
                    $jobs[0]
                )->onQueue(
                    $queueName
                );

                $batchId = null;
            } else {
                /*
                |--------------------------------------------------------------------------
                | Varios prompts para la MISMA Question
                |--------------------------------------------------------------------------
                |
                | Todos los hijos tienen:
                |
                | deferFinalization = true
                |
                | Por tanto:
                |
                | Prompt A ─┐
                | Prompt B ─┼─ guardar solamente
                | Prompt C ─┘
                |     ↓
                | Batch::then()
                |     ↓
                | FinalizeQuestionValidationJob
                */

                $engineName =
                    $engine;

                $batch = Bus::batch(
                    $jobs
                )
                    ->name(
                        'Prueba de prompts - Pregunta #'
                        . $questionId
                    )
                    ->onQueue(
                        $queueName
                    )

                    /*
                    |--------------------------------------------------------------------------
                    | Éxito total
                    |--------------------------------------------------------------------------
                    */

                    ->then(
                        function (
                            Batch $batch
                        ) use (
                            $questionId,
                            $engineName
                        ): void {
                            FinalizeQuestionValidationJob::dispatch(
                                questionId:
                                    $questionId,

                                engineName:
                                    $engineName,

                                successful:
                                    true,

                                finalStatus:
                                    'revisado_por_ai',

                                errorMessage:
                                    null
                            );
                        }
                    )

                    /*
                    |--------------------------------------------------------------------------
                    | Fallo
                    |--------------------------------------------------------------------------
                    |
                    | No usamos allowFailures().
                    |
                    | Si falla cualquiera de las validaciones,
                    | el conjunto de prompts no se considera
                    | completamente validado.
                    */

                    ->catch(
                        function (
                            Batch $batch,
                            Throwable $exception
                        ) use (
                            $questionId,
                            $engineName
                        ): void {
                            FinalizeQuestionValidationJob::dispatch(
                                questionId:
                                    $questionId,

                                engineName:
                                    $engineName,

                                successful:
                                    false,

                                finalStatus:
                                    null,

                                errorMessage:
                                    $exception
                                        ->getMessage()
                            );
                        }
                    )
                    ->dispatch();

                $batchId =
                    $batch->id;
            }

            /*
            |--------------------------------------------------------------------------
            | Log
            |--------------------------------------------------------------------------
            */

            Log::info(
                'Validación desde archivo despachada.',
                [
                    'question_id' =>
                        $questionId,

                    'engine' =>
                        $engine,

                    'jobs_count' =>
                        count($jobs),

                    'batch_id' =>
                        $batchId,

                    'multi_prompt' =>
                        $multiplePrompts,
                ]
            );

            /*
            |--------------------------------------------------------------------------
            | Redirect
            |--------------------------------------------------------------------------
            */

            $lockedQuestion =
                Question::query()
                    ->findOrFail(
                        $questionId
                    );

            return redirect()
                ->route(
                    'questions.progress',
                    $lockedQuestion
                )
                ->with(
                    'status',
                    count($jobs) === 1
                        ? 'Se inició una validación utilizando el prompt cargado.'
                        : 'Se iniciaron '
                            . count($jobs)
                            . ' validaciones para comparar los prompts cargados.'
                );
        } catch (
            QuestionAlreadyProcessingException $exception
        ) {
            return back()
                ->withInput()
                ->with(
                    'error',
                    $exception->getMessage()
                );
        } catch (Throwable $exception) {
            report(
                $exception
            );

            Log::error(
                'Error iniciando validación desde archivo.',
                [
                    'question_id' =>
                        $question->id,

                    'engine' =>
                        $engine,

                    'error' =>
                        $exception->getMessage(),
                ]
            );

            /*
            |--------------------------------------------------------------------------
            | Recuperación defensiva
            |--------------------------------------------------------------------------
            |
            | Esto únicamente cubre errores producidos durante
            | preparación/despacho.
            |
            | Los fallos posteriores de Jobs son manejados por:
            |
            | - ValidateQuestionJob::failed()
            | - Batch::catch()
            | - FinalizeQuestionValidationJob
            */

            try {
                Question::query()
                    ->whereKey(
                        $question->id
                    )
                    ->whereIn(
                        'status',
                        self::PROCESSING_STATUSES
                    )
                    ->update([
                        'status' =>
                            'borrador',
                    ]);
            } catch (
                Throwable $rollbackException
            ) {
                Log::critical(
                    'No se pudo restaurar la pregunta después '
                    . 'de un fallo en FileValidationController.',
                    [
                        'question_id' =>
                            $question->id,

                        'rollback_error' =>
                            $rollbackException
                                ->getMessage(),
                    ]
                );
            }

            return back()
                ->withInput()
                ->with(
                    'error',
                    'No fue posible iniciar las validaciones desde archivo.'
                );
        }
    }
}
