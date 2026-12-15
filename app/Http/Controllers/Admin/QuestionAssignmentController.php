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
        'pendiente_de_revision',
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

        if ($question->status === 'en_revision_humana' && (int) $previousValidatorId === (int) $validator->id) {
            return back()->with('error', 'El validador ya está revisando el reactivo.');
        }
        if (!in_array((int) $validator->career_id, [(int) $question->career_id, 999999], true)) {
            return back()->with('error', 'El validador no pertenece a esta carrera.');
        }
        $changed = Question::whereKey($question->id)->where('status', $question->status)
            ->where('assigned_validator_id', $previousValidatorId)
            ->whereHas('career', fn ($q) => $q->where('is_active', true))
            ->update(['assigned_validator_id' => $validator->id, 'status' => 'pendiente_de_revision']);
        abort_unless($changed, 409, 'La asignación cambió o la carrera está inactiva.');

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