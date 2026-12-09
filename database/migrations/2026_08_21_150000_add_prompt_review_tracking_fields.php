<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Agrega trazabilidad sin sustituir ni eliminar los estados históricos.
     */
    public function up(): void
    {
        Schema::table('prompts', function (Blueprint $table) {
            $table->string('review_outcome', 40)
                ->nullable()
                ->after('review_feedback')
                ->index();

            $table->unsignedInteger('validation_attempts')
                ->default(0)
                ->after('review_outcome');

            $table->timestamp('last_validation_at')
                ->nullable()
                ->after('validation_attempts');

            $table->text('last_validation_error')
                ->nullable()
                ->after('last_validation_at');

            $table->timestamp('submitted_at')
                ->nullable()
                ->after('last_validation_error');
        });
    }

    /**
     * Permite revertir únicamente los campos agregados por esta migración.
     */
    public function down(): void
    {
        Schema::table('prompts', function (Blueprint $table) {
            $table->dropIndex(['review_outcome']);
            $table->dropColumn([
                'review_outcome',
                'validation_attempts',
                'last_validation_at',
                'last_validation_error',
                'submitted_at',
            ]);
        });
    }
};
