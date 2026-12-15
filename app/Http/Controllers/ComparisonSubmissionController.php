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
use Throwable;

class ComparisonSubmissionController extends Controller
{
    use AuthorizesRequests;

    /**
     * Estados desde los cuales una pregunta puede iniciar
     * una nueva validación comparativa.
     */
    private const ELIGIBLE_STATUSES = [
        'borrador',
        'necesita_correccion',
        'fallo_comparativo',
    ];

    /**
     * Estados que indican que la pregunta ya está siendo procesada.
     */
    private const PROCESSING_STATUSES = [
        'en_validacion_ai',
        'en_validacion_comparativa',
    ];

    /**
     * Inicia una validación comparativa.
     *
     * La creación del Batch ChatGPT + Gemini NO se realiza aquí.
     * ValidateQuestionJob es el único responsable de orquestar
     * la ejecución comparativa.
     */
    public function __invoke(
        Request $request,
        Question $question
    ): RedirectResponse {
        $this->authorize(
            'submit',
            $question
        );

        $reserved = false;
        try {
            DB::transaction(
                function () use ($question, &$reserved): void {
                    /*
                    |--------------------------------------------------------------------------
                    | Bloqueo pesimista
                    |--------------------------------------------------------------------------
                    |
                    | Evita que dos requests simultáneos puedan iniciar
                    | dos validaciones sobre la misma pregunta.
                    */

                    $lockedQuestion = Question::query()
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
                    | Validar estado origen
                    |--------------------------------------------------------------------------
                    */

                    if (
                        ! in_array(
                            $lockedQuestion->status,
                            self::ELIGIBLE_STATUSES,
                            true
                        )
                    ) {
                        throw new \RuntimeException(
                            'La pregunta no puede iniciar una validación '
                            . "comparativa desde el estado '{$lockedQuestion->status}'."
                        );
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Reservar pregunta
                    |--------------------------------------------------------------------------
                    */

                    $lockedQuestion->update([
                        'status' => 'en_validacion_comparativa',
                    ]);
                    $reserved = true;

                    /*
                    |--------------------------------------------------------------------------
                    | Despachar UN ÚNICO orquestador
                    |--------------------------------------------------------------------------
                    |
                    | ValidateQuestionJob recibirá "comparative".
                    |
                    | Internamente:
                    |
                    | comparative
                    |      ↓
                    | Bus::batch()
                    |   ├── ChatGPT defer=true
                    |   └── Gemini  defer=true
                    |      ↓
                    | then()
                    |      ↓
                    | FinalizeQuestionValidationJob
                    */

                    ValidateQuestionJob::dispatch(
                        questionId: $lockedQuestion->id,
                        engine: 'comparative',
                        promptId: null,
                        deferFinalization: false
                    )->afterCommit();
                }
            );
        } catch (
            QuestionAlreadyProcessingException $exception
        ) {
            return back()
                ->with(
                    'error',
                    $exception->getMessage()
                );
        } catch (Throwable $exception) {
            report($exception);

            Log::error(
                'No fue posible iniciar la validación comparativa.',
                [
                    'question_id' => $question->id,
                    'error' => $exception->getMessage(),
                ]
            );

            /*
             * La transacción revierte automáticamente el cambio
             * de estado si el fallo ocurrió antes del commit.
             */

            if ($reserved) {
                Question::whereKey($question->id)->where('status', 'en_validacion_comparativa')
                    ->update(['status' => 'fallo_comparativo', 'revision_feedback' => 'No se pudo iniciar la comparación.']);
            }

            return back()
                ->with(
                    'error',
                    'No se pudo iniciar el proceso de validación comparativa.'
                );
        }

        return redirect()
            ->route(
                'questions.progress',
                $question
            )
            ->with(
                'status',
                'Validación comparativa iniciada correctamente.'
            );
    }
}