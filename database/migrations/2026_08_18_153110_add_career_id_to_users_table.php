<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ejecutar la migración.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {

            /*
            |--------------------------------------------------------------------------
            | Carrera del usuario
            |--------------------------------------------------------------------------
            |
            | Para los validadores indica en qué carrera están habilitados
            | para realizar validación humana.
            |
            */

            $table
                ->foreignId('career_id')
                ->nullable()
                ->after('role')
                ->constrained('careers')
                ->nullOnDelete();

            /*
             * Índice útil para búsqueda aleatoria:
             *
             * role + career_id + activo
             */
            $table->index(
                [
                    'role',
                    'career_id',
                    'activo',
                ],
                'users_validator_career_idx'
            );
        });
    }

    /**
     * Revertir la migración.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {

            $table->dropIndex(
                'users_validator_career_idx'
            );

            $table->dropConstrainedForeignId(
                'career_id'
            );
        });
    }
};
