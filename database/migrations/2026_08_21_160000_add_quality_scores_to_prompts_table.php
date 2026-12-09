<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Conserva el desglose y la calificación calculada de la meta-validación.
     */
    public function up(): void
    {
        Schema::table('prompts', function (Blueprint $table) {
            $table->json('quality_scores')
                ->nullable()
                ->after('review_outcome');

            $table->decimal('quality_score', 5, 2)
                ->nullable()
                ->after('quality_scores')
                ->index();

            $table->string('quality_label', 30)
                ->nullable()
                ->after('quality_score');
        });
    }

    /**
     * Revierte únicamente las columnas agregadas por esta migración.
     */
    public function down(): void
    {
        Schema::table('prompts', function (Blueprint $table) {
            $table->dropIndex(['quality_score']);
            $table->dropColumn([
                'quality_scores',
                'quality_score',
                'quality_label',
            ]);
        });
    }
};
