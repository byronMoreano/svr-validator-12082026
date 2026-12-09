<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class QuestionAssignmentController extends Controller
{
    private const ASSIGNABLE_STATUSES = [
        'revisado_por_ai',
        'revisado_comparativo',
        'en_revision_humana',
    ];

    /**
     * Asigna o reasigna una pregunta
     * a un validador humano.
     */
    public function assign(
        Request $request,
        Question $question
    ): RedirectResponse {
        /*
        |--------------------------------------------------------------------------
        | La ruta ya está protegida por role:administrador.
        |--------------------------------------------------------------------------
        */

        if (
            ! in_array(
                $question->status,
                self::ASSIGNABLE_STATUSES,
                true
            )
        ) {
            return back()->with(
                'error',
                'La pregunta no se encuentra en un estado que permita asignación humana.'
            );
        }

        $validated = $request->validate([
            'validator_id' => [
                'required',
                'integer',

                Rule::exists(
                    'users',
                    'id'
                )->where(
                    function ($query) {
                        $query->where(
                            'role',
                            'validador'
                        );

                        /*
                         * Tu proyecto tiene el campo activo.
                         */
                        $query->where(
                            'activo',
                            true
                        );
                    }
                ),
            ],
        ]);

        $previousValidatorId =
            $question
                ->assigned_validator_id;

        $validator = User::query()
            ->findOrFail(
                $validated['validator_id']
            );

        $question->update([
            'assigned_validator_id' =>
                $validator->id,

            /*
             * Una vez asignada entra
             * formalmente en revisión humana.
             */
            'status' =>
                'en_revision_humana',
        ]);

        logger()->info(
            'Pregunta asignada/reasignada a validador',
            [
                'question_id' =>
                    $question->id,

                'previous_validator_id' =>
                    $previousValidatorId,

                'new_validator_id' =>
                    $validator->id,

                'administrator_id' =>
                    auth()->id(),
            ]
        );

        return back()->with(
            'status',
            "Pregunta asignada a {$validator->name}."
        );
    }
}