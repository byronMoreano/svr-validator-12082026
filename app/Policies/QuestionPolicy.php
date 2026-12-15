<?php

namespace App\Policies;

use App\Models\Question;
use App\Models\User;

class QuestionPolicy
{
    /*
    |--------------------------------------------------------------------------
    | Validador global
    |--------------------------------------------------------------------------
    |
    | Un usuario:
    |
    | role      = validador
    | career_id = 999999
    |
    | puede revisar preguntas pertenecientes a cualquier carrera activa.
    |
    */

    private const GLOBAL_VALIDATOR_CAREER_ID = 999999;

    /*
    |--------------------------------------------------------------------------
    | Estados editables por el autor
    |--------------------------------------------------------------------------
    */

    private const AUTHOR_EDITABLE_STATUSES = [
        'borrador',
        'necesita_correccion',
        'error_validacion_ai',
        'fallo_comparativo',
    ];

    /*
    |--------------------------------------------------------------------------
    | Estados disponibles para revisión humana
    |--------------------------------------------------------------------------
    */

    private const HUMAN_REVIEW_STATUSES = [
        'revisado_por_ai',
        'revisado_comparativo',
        'pendiente_de_revision',
        'en_revision_humana',
    ];

    /*
    |--------------------------------------------------------------------------
    | Estados asignables
    |--------------------------------------------------------------------------
    */

    private const ASSIGNABLE_STATUSES = [
        'revisado_por_ai',
        'revisado_comparativo',
        'pendiente_de_revision',
        'en_revision_humana',
    ];

    /**
     * Ver listado.
     */
    public function viewAny(User $user): bool
    {
        return in_array(
            $user->role,
            [
                'autor',
                'validador',
                'administrador',
            ],
            true
        );
    }

    /**
     * Ver una pregunta.
     */
    public function view(
        User $user,
        Question $question
    ): bool {
        /*
         * Administrador.
         */
        if ($user->role === 'administrador') {
            return true;
        }

        /*
         * Autor.
         */
        if ($user->role === 'autor') {
            return
                (int) $question->author_id ===
                (int) $user->id;
        }

        /*
         * Validador.
         */
        if ($user->role === 'validador') {

            /*
             * Validador global.
             */
            if (
                (int) $user->career_id ===
                self::GLOBAL_VALIDATOR_CAREER_ID
            ) {
                return $this->questionBelongsToActiveCareer(
                    $question
                );
            }

            /*
             * Validador normal:
             *
             * - debe tener la pregunta asignada;
             * - debe pertenecer a su carrera.
             */
            return
                (int) $question->assigned_validator_id ===
                    (int) $user->id
                &&
                (int) $question->career_id ===
                    (int) $user->career_id;
        }

        return false;
    }

    /**
     * Crear.
     */
    public function create(User $user): bool
    {
        return $user->role === 'autor';
    }

    /**
     * Actualizar contenido.
     */
    public function update(
        User $user,
        Question $question
    ): bool {
        if ($user->role === 'administrador') {
            return $question->status === 'borrador';
        }

        if ($user->role !== 'autor') {
            return false;
        }

        if (
            (int) $question->author_id !==
            (int) $user->id
        ) {
            return false;
        }

        return in_array(
            $question->status,
            self::AUTHOR_EDITABLE_STATUSES,
            true
        );
    }

    /**
     * Eliminar.
     */
    public function delete(
        User $user,
        Question $question
    ): bool {
        return
            $user->role === 'autor'
            &&
            (int) $question->author_id ===
                (int) $user->id
            &&
            $question->status === 'borrador';
    }

    /**
     * Restaurar.
     */
    public function restore(
        User $user,
        Question $question
    ): bool {
        return false;
    }

    /**
     * Eliminación definitiva.
     */
    public function forceDelete(
        User $user,
        Question $question
    ): bool {
        return false;
    }

    /**
     * Enviar a IA.
     */
    public function submit(
        User $user,
        Question $question
    ): bool {
        if ($user->role !== 'autor') {
            return false;
        }

        if (
            (int) $question->author_id !==
            (int) $user->id
        ) {
            return false;
        }

        return in_array(
            $question->status,
            self::AUTHOR_EDITABLE_STATUSES,
            true
        );
    }

    /**
     * Alias utilizado por código anterior.
     */
    public function submitForValidation(
        User $user,
        Question $question
    ): bool {
        return $this->submit(
            $user,
            $question
        );
    }

    /**
     * Asignar/reasignar validador.
     *
     * Solamente administrador.
     */
    public function assignValidator(
        User $user,
        Question $question
    ): bool {
        return
            $user->role === 'administrador'
            &&
            in_array(
                $question->status,
                self::ASSIGNABLE_STATUSES,
                true
            );
    }

    /**
     * Revisión humana.
     */
    public function review(
        User $user,
        Question $question
    ): bool {
        /*
         * Primero la pregunta debe estar
         * en estado revisable.
         */
        if (
            !in_array(
                $question->status,
                self::HUMAN_REVIEW_STATUSES,
                true
            )
        ) {
            return false;
        }

        /*
         * La carrera debe estar activa.
         */
        if (
            !$this->questionBelongsToActiveCareer(
                $question
            )
        ) {
            return false;
        }

        /*
         * Administrador.
         */
        if ($user->role === 'administrador') {
            return true;
        }

        /*
         * Solo validadores.
         */
        if ($user->role !== 'validador') {
            return false;
        }

        /*
        |--------------------------------------------------------------------------
        | Validador global
        |--------------------------------------------------------------------------
        */

        if (
            (int) $user->career_id ===
            self::GLOBAL_VALIDATOR_CAREER_ID
        ) {
            return true;
        }

        /*
        |--------------------------------------------------------------------------
        | Validador normal
        |--------------------------------------------------------------------------
        */

        return
            $question->assigned_validator_id !== null
            &&
            (int) $question->assigned_validator_id ===
                (int) $user->id
            &&
            (int) $question->career_id ===
                (int) $user->career_id;
    }

    /**
     * Determina si la pregunta pertenece
     * a una carrera activa.
     */
    private function questionBelongsToActiveCareer(
        Question $question
    ): bool {
        /*
         * Evitamos depender de que la relación
         * ya haya sido cargada.
         */

        return $question
            ->career()
            ->where(
                'is_active',
                true
            )
            ->exists();
    }
}