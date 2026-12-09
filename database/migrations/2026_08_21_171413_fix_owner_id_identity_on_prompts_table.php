<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Corrige owner_id para que sea una clave foránea normal
     * y no una columna de identidad autogenerada.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement(
            'ALTER TABLE prompts
             ALTER COLUMN owner_id DROP IDENTITY IF EXISTS'
        );
    }

    /**
     * No se restaura GENERATED ALWAYS porque owner_id debe
     * almacenar el identificador del usuario propietario.
     */
    public function down(): void
    {
        // Sin reversión intencional: convertir owner_id nuevamente
        // en identidad rompería la relación con users.id.
    }
};