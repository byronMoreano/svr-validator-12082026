<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table) {

            $table->foreignId('validator_id')
                ->nullable()
                ->after('assigned_validator_id')
                ->constrained('users')
                ->nullOnDelete();

            $table->string('tema', 255)
                ->nullable()
                ->after('career_id');

            $table->text('revision_feedback')
                ->nullable()
                ->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {

            $table->dropForeign([
                'validator_id'
            ]);

            $table->dropColumn([
                'validator_id',
                'tema',
                'revision_feedback',
            ]);
        });
    }
};