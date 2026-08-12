<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('validations', function (Blueprint $table) {
            $table->foreignId('prompt_id')
                ->nullable()
                ->after('ai_engine')
                ->constrained('prompts')
                ->nullOnDelete();

            $table->index(
                ['question_id', 'ai_engine', 'prompt_id'],
                'validations_question_engine_prompt_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::table('validations', function (Blueprint $table) {
            $table->dropIndex('validations_question_engine_prompt_idx');
            $table->dropConstrainedForeignId('prompt_id');
        });
    }
};