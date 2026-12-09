<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Privacidad irreversible de datos históricos.
     *
     * - elimina nombres originales de archivo ya almacenados;
     * - marca como NO sanitizados los registros históricos sin estado;
     * - elimina metadata histórica de esos registros porque puede contener
     *   información no controlada por la nueva capa de privacidad.
     *
     * Los archivos físicos históricos NO se consideran seguros hasta ejecutar:
     * php artisan questions:media-sanitize
     */
    public function up(): void
    {
        DB::table('question_images')
            ->update([
                'original_name' => null,
            ]);

        DB::table('question_images')
            ->whereNull('is_anonymized')
            ->update([
                'is_anonymized' => false,
                'metadata' => null,
            ]);

        DB::table('question_images')
            ->where('is_anonymized', false)
            ->update([
                'metadata' => null,
            ]);
    }

    /**
     * No restaura PHI/nombres eliminados. La anonimización es intencionalmente
     * irreversible.
     */
    public function down(): void
    {
        // Sin rollback de datos sensibles eliminados.
    }
};
