<?php

namespace App\Http\Controllers;

use App\Models\Career;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class QuestionManagementController extends Controller
{
    use AuthorizesRequests;

    /*
    |--------------------------------------------------------------------------
    | Validador global
    |--------------------------------------------------------------------------
    */

    private const GLOBAL_VALIDATOR_CAREER_ID = 999999;

    /**
     * Gestión de preguntas.
     */
    public function index(
        Request $request
    ): View {
        $this->authorize(
            'viewAny',
            Question::class
        );

        $user = Auth::user();

        /*
        |--------------------------------------------------------------------------
        | Autores
        |--------------------------------------------------------------------------
        */

        $authors = User::query()
            ->whereIn(
                'role',
                [
                    'autor',
                    'administrador',
                ]
            )
            ->orderBy('name')
            ->pluck(
                'name',
                'id'
            );

        /*
        |--------------------------------------------------------------------------
        | Carreras activas
        |--------------------------------------------------------------------------
        */

        $careers = Career::query()
            ->where(
                'is_active',
                true
            )
            ->orderBy('name')
            ->pluck(
                'name',
                'id'
            );

        /*
        |--------------------------------------------------------------------------
        | Estados
        |--------------------------------------------------------------------------
        */

        $statuses = [
            'borrador' =>
                'Borrador',

            'en_validacion_ai' =>
                'En validación IA',

            'en_validacion_comparativa' =>
                'En validación comparativa',

            'revisado_por_ai' =>
                'Revisado por IA',

            'revisado_comparativo' =>
                'Revisado comparativo',

            'en_revision_humana' =>
                'En revisión humana',

            'necesita_correccion' =>
                'Necesita corrección',

            'aprobado' =>
                'Aprobado',

            'rechazado' =>
                'Rechazado',

            'error_validacion_ai' =>
                'Error de validación IA',

            'fallo_comparativo' =>
                'Fallo comparativo',

            'rechazado_permanentemente' =>
                'Rechazado permanentemente',
        ];

        /*
        |--------------------------------------------------------------------------
        | Filtros
        |--------------------------------------------------------------------------
        */

        $validated = $request->validate([
            'filter_author' => [
                'nullable',
                'integer',
            ],

            'filter_status' => [
                'nullable',
                'string',
                Rule::in(
                    array_keys(
                        $statuses
                    )
                ),
            ],

            'filter_career' => [
                'nullable',
                'integer',
            ],

            'filter_date_from' => [
                'nullable',
                'date',
            ],

            'filter_date_to' => [
                'nullable',
                'date',
                'after_or_equal:filter_date_from',
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | Consulta base
        |--------------------------------------------------------------------------
        */

        $query = Question::query()
            ->with([
                'author',
                'career',
                'assignedValidator',
            ]);

        /*
        |--------------------------------------------------------------------------
        | Administrador
        |--------------------------------------------------------------------------
        */

        if (
            $user->role ===
            'administrador'
        ) {
            /*
             * Sin restricción general.
             */
        }

        /*
        |--------------------------------------------------------------------------
        | Autor
        |--------------------------------------------------------------------------
        */

        elseif (
            $user->role ===
            'autor'
        ) {
            $query->where(
                'author_id',
                $user->id
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Validador
        |--------------------------------------------------------------------------
        */

        elseif (
            $user->role ===
            'validador'
        ) {
            /*
             * Global.
             */
            if (
                (int) $user->career_id ===
                self::GLOBAL_VALIDATOR_CAREER_ID
            ) {
                /*
                 * Puede ver preguntas de
                 * todas las carreras activas.
                 */
                $query->whereHas(
                    'career',
                    function ($careerQuery): void {
                        $careerQuery->where(
                            'is_active',
                            true
                        );
                    }
                );
            } else {

                /*
                 * Validador normal.
                 */
                $query
                    ->where(
                        'career_id',
                        $user->career_id
                    )
                    ->where(
                        'assigned_validator_id',
                        $user->id
                    );
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Filtros
        |--------------------------------------------------------------------------
        */

        if (
            !empty(
                $validated[
                    'filter_author'
                ]
            )
        ) {
            $query->where(
                'author_id',
                $validated[
                    'filter_author'
                ]
            );
        }

        if (
            !empty(
                $validated[
                    'filter_status'
                ]
            )
        ) {
            $query->where(
                'status',
                $validated[
                    'filter_status'
                ]
            );
        }

        if (
            !empty(
                $validated[
                    'filter_career'
                ]
            )
        ) {
            $query->where(
                'career_id',
                $validated[
                    'filter_career'
                ]
            );
        }

        if (
            !empty(
                $validated[
                    'filter_date_from'
                ]
            )
        ) {
            $query->whereDate(
                'created_at',
                '>=',
                $validated[
                    'filter_date_from'
                ]
            );
        }

        if (
            !empty(
                $validated[
                    'filter_date_to'
                ]
            )
        ) {
            $query->whereDate(
                'created_at',
                '<=',
                $validated[
                    'filter_date_to'
                ]
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Resultado
        |--------------------------------------------------------------------------
        */

        $questions = $query
            ->orderByDesc(
                'updated_at'
            )
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view(
            'admin.questions.index',
            [
                'questions' =>
                    $questions,

                'authors' =>
                    $authors,

                'careers' =>
                    $careers,

                'statuses' =>
                    $statuses,

                'filters' =>
                    $validated,
            ]
        );
    }
}