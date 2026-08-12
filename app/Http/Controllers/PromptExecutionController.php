<?php

namespace App\Http\Controllers;

use App\Exceptions\QuestionAlreadyProcessingException;
use App\Jobs\ValidateQuestionJob;
use App\Models\Prompt;
use App\Models\Question;
use App\Services\ParameterService;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

class PromptExecutionController extends Controller
{
    use AuthorizesRequests;

    /**
     * Estados desde los cuales puede iniciarse
     * una validación individual.
     */
    private const ELIGIBLE_STATUSES = [
        'borrador',
        'necesita_correccion',
        'fallo_comparativo',
    ];

    /**
     * Estados de procesamiento.
     */
    private const PROCESSING_STATUSES = [
        'en_validacion_ai',
        'en_validacion_comparativa',
    ];

    /**
     * Motores permitidos.
     */
    private const ALLOWED_ENGINES = [
        'chatgpt',
        'gemini',
    ];

    /**
     * Muestra el formulario para ejecutar un prompt.
     */
    public function create(): View
    {
        $questions = Auth::user()
            ->questions()
            ->whereIn(
                'status',
                self::ELIGIBLE_STATUSES
            )
            ->latest()
            ->get();

        $prompts = Prompt::query()
            ->where(
                'status',
                'active'
            )
            ->where(
                'is_active',
                true
            )
            ->whereIn(
                'ai_engine',
                self::ALLOWED_ENGINES,
                'and',
                true
            )
            ->orderBy(
                'name','asc'
            )
            ->get();

        return view(
            'prompt-execution.create',
            compact(
                'questions',
                'prompts'
            )
        );
    }

    /**
     * Ejecuta una pregunta con un prompt almacenado.
     */
    public function store(
        Request $request,
        ParameterService $parameters
    ): RedirectResponse {
        /*
        |--------------------------------------------------------------------------
        | Validación
        |--------------------------------------------------------------------------
        */

        $validated =
            $request->validate([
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

                'prompt_id' => [
                    'required',
                    'integer',

                    Rule::exists(
                        'prompts',
                        'id'
                    )
                        ->where(
                            'status',
                            'active'
                        )
                        ->where(
                            'is_active',
                            true
                        ),
                ],
            ]);

        /*
        |--------------------------------------------------------------------------
        | Modelos
        |--------------------------------------------------------------------------
        */

        $question =
            Question::query()
                ->findOrFail(
                    $validated[
                        'question_id'
                    ]
                );

        $this->authorize(
            'submit',
            $question
        );

        $prompt =
            Prompt::query()
                ->whereKey(
                    $validated[
                        'prompt_id'
                    ]
                )
                ->where(
                    'status',
                    'active'
                )
                ->where(
                    'is_active',
                    true
                )
                ->firstOrFail();

        $engineName =
            strtolower(
                trim(
                    (string)
                    $prompt->ai_engine
                )
            );

        /*
        |--------------------------------------------------------------------------
        | Validación defensiva del motor
        |--------------------------------------------------------------------------
        */

        if (
            ! in_array(
                $engineName,
                self::ALLOWED_ENGINES,
                true
            )
        ) {
            return back()
                ->withInput()
                ->with(
                    'error',
                    "El motor '{$engineName}' configurado en el prompt no es válido."
                );
        }

        /*
        |--------------------------------------------------------------------------
        | Cola parametrizada
        |--------------------------------------------------------------------------
        */

        $queueName =
            trim(
                $parameters->string(
                    'ai.queue',
                    'high'
                )
            );

        if (
            $queueName === ''
        ) {
            $queueName =
                'high';
        }

        try {
            DB::transaction(
                function () use (
                    $question,
                    $prompt,
                    $engineName,
                    $queueName
                ): void {
                    /*
                    |--------------------------------------------------------------------------
                    | Bloquear Question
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
                    | Ya está siendo procesada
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
                    | Estado permitido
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
                    | Reservar Question
                    |--------------------------------------------------------------------------
                    */

                    $lockedQuestion->update([
                        'status' =>
                            'en_validacion_ai',
                    ]);

                    /*
                    |--------------------------------------------------------------------------
                    | Despachar
                    |--------------------------------------------------------------------------
                    |
                    | Este flujo representa:
                    |
                    | 1 Question
                    | 1 Prompt
                    | 1 Engine
                    |
                    | Por eso:
                    |
                    | deferFinalization = false
                    */

                    ValidateQuestionJob::dispatch(
                        questionId:
                            $lockedQuestion->id,

                        engine:
                            $engineName,

                        promptId:
                            $prompt->id,

                        deferFinalization:
                            false
                    )
                        ->onQueue(
                            $queueName
                        )
                        ->afterCommit();
                }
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
                'No fue posible ejecutar el prompt.',
                [
                    'question_id' =>
                        $question->id,

                    'prompt_id' =>
                        $prompt->id,

                    'engine' =>
                        $engineName,

                    'error' =>
                        $exception->getMessage(),
                ]
            );

            /*
             * Si la excepción ocurre dentro de la transacción,
             * Laravel revierte el cambio de estado automáticamente.
             */

            return back()
                ->withInput()
                ->with(
                    'error',
                    'No se pudo iniciar el proceso de validación.'
                );
        }

        return redirect()
            ->route(
                'questions.progress',
                $question
            )
            ->with(
                'status',
                "La pregunta #{$question->id} fue enviada a validación "
                . "con el prompt '{$prompt->name}'."
            );
    }
}