<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parametrizations', function (Blueprint $table) {
            $table->id();

            $table->string('key', 150)->unique();

            $table->longText('value')->nullable();

            $table->enum('type', [
                'string',
                'integer',
                'float',
                'boolean',
                'json',
            ])->default('string');

            $table->string('category', 80)
                ->default('general')
                ->index();

            $table->text('description')->nullable();

            $table->boolean('editable')->default(true);

            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parametrizations');
    }
};