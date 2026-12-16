<?php

namespace App\Http\Controllers;

use App\Exceptions\QuestionAlreadyProcessingException;
use App\Jobs\ValidateQuestionJob;
use App\Models\Question;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Throwable;

class QuestionSubmissionController extends Controller
{
    use AuthorizesRequests;

    private const PROCESSING_STATUSES = [
        'en_validacion_ai',
        'en_validacion_comparativa',
    ];

    private const ALLOWED_ENGINES = [
        'chatgpt',
        'gemini',
        'comparative',
    ];

    public function __invoke(
        Request $request,
        Question $question
    ): RedirectResponse {
        /*
        |--------------------------------------------------------------------------
        | Autorización
        |--------------------------------------------------------------------------
        */

        $this->authorize(
            'submit',
            $question
        );

        /*
        |--------------------------------------------------------------------------
        | Entrada
        |--------------------------------------------------------------------------
        */

        $validated = $request->validate([
            'prompt_id' => [
                'nullable',
                'integer',
                Rule::exists('prompts', 'id')->where('status', 'active')->where('is_active', true),
            ],

            'ai_engine' => [
                'required',
                'string',
                Rule::in(
                    self::ALLOWED_ENGINES
                ),
            ],
        ]);

        $engine =
            $validated['ai_engine'];

        $promptId =
            $validated['prompt_id']
            ?? null;

        $reserved = false;
        try {
            DB::transaction(
                function () use (
                    &$reserved,
                    $question,
                    $engine,
                    $promptId
                ): void {
                    /*
                    |--------------------------------------------------------------------------
                    | Bloqueo pesimista
                    |--------------------------------------------------------------------------
                    */

                    /** @var Question $lockedQuestion */
                    $lockedQuestion = Question::query()
                        ->lockForUpdate()
                        ->findOrFail($question->id);

                    /*
                    |--------------------------------------------------------------------------
                    | Protección contra doble clic / doble request
                    |--------------------------------------------------------------------------
                    */

                    if (
                        in_array(
                            $lockedQuestion->status,
                            self::PROCESSING_STATUSES,
                            true
                        )
                    ) {
                        throw new QuestionAlreadyProcessingException(
                            "La pregunta #{$lockedQuestion->id} "
                            . 'ya está siendo procesada.'
                        );
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Estado inicial
                    |--------------------------------------------------------------------------
                    */

                    $this->authorize('submit', $lockedQuestion);
                    $targetStatus =
                        $engine === 'comparative'
                            ? 'en_validacion_comparativa'
                            : 'en_validacion_ai';

                    $lockedQuestion->update(['status' => $targetStatus]);
                    $reserved = true;

                    /*
                    |--------------------------------------------------------------------------
                    | ÚNICO punto de entrada a validación IA
                    |--------------------------------------------------------------------------
                    */

                    ValidateQuestionJob::dispatch(
                        questionId:
                            $lockedQuestion->id,

                        engine:
                            $engine,

                        promptId:
                            $promptId,

                        deferFinalization:
                            false
                    )->afterCommit();

                    Log::info(
                        'Pregunta enviada a validación IA.',
                        [
                            'question_id' =>
                                $lockedQuestion->id,

                            'engine' =>
                                $engine,

                            'prompt_id' =>
                                $promptId,

                            'status' =>
                                $targetStatus,
                        ]
                    );
                }
            );
        } catch (
            QuestionAlreadyProcessingException $exception
        ) {
            Log::warning(
                'Intento duplicado de envío a validación.',
                [
                    'question_id' =>
                        $question->id,

                    'engine' =>
                        $engine,
                ]
            );

            return back()->with(
                'error',
                $exception->getMessage()
            );
        } catch (Throwable $exception) {
            Log::error(
                'No se pudo enviar la pregunta a validación IA.',
                [
                    'question_id' =>
                        $question->id,

                    'engine' =>
                        $engine,

                    'prompt_id' =>
                        $promptId,

                    'exception_class' =>
                        $exception::class,

                    'exception_message' =>
                        $exception->getMessage(),
                ]
            );

            /*
            |--------------------------------------------------------------------------
            | Recuperación defensiva
            |--------------------------------------------------------------------------
            */

            // No devolver a borrador una decisión definitiva por una solicitud desactualizada.
            if ($reserved) {
                Question::whereKey($question->id)
                    ->where('status', $engine === 'comparative' ? 'en_validacion_comparativa' : 'en_validacion_ai')
                    ->update($engine === 'comparative'
                        ? ['status' => 'fallo_comparativo', 'revision_feedback' => 'No se pudo iniciar la comparación.']
                        : ['status' => 'borrador']);
            }

            return back()->with(
                'error',
                'No fue posible iniciar la validación de IA. '
                . 'Revise los registros del sistema.'
            );
        }

        return redirect()
            ->route(
                'questions.progress',
                $question
            )
            ->with(
                'status',
                'La pregunta fue enviada correctamente a validación de IA.'
            );
    }
}