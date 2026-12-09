<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prompts', function (Blueprint $table) {
            $table->boolean('safety_passed')
                ->nullable()
                ->after('quality_label');

            $table->foreignId('last_decided_by')
                ->nullable()
                ->after('safety_passed')
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('last_decided_at')
                ->nullable()
                ->after('last_decided_by');

            $table->text('manual_decision_reason')
                ->nullable()
                ->after('last_decided_at');
        });

        Schema::create('prompt_audits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prompt_id')
                ->constrained('prompts')
                ->cascadeOnDelete();
            $table->foreignId('actor_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('action', 60);
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40)->nullable();
            $table->string('from_outcome', 40)->nullable();
            $table->string('to_outcome', 40)->nullable();
            $table->text('reason')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['prompt_id', 'created_at'], 'prompt_audits_prompt_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prompt_audits');

        Schema::table('prompts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('last_decided_by');
            $table->dropColumn([
                'safety_passed',
                'last_decided_at',
                'manual_decision_reason',
            ]);
        });
    }
};
