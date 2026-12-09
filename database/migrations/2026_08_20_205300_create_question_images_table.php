<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('question_images', function (Blueprint $table) {
            $table->id();

            $table->foreignId('question_id')
                ->constrained('questions')
                ->cascadeOnDelete();

            /*
             * Contexto visual.
             * En la primera versión solo usamos "stem" porque la imagen
             * debe formar parte del enunciado.
             */
            $table->string('context', 30)->default('stem');

            /*
             * Disco y ruta gestionados por Laravel Storage.
             * Ejemplo:
             * disk = public
             * path = questions/125/images/uuid.png
             */
            $table->string('disk', 50)->default('public');
            $table->string('path', 500);

            /*
             * Datos originales del archivo.
             */
            $table->string('original_name', 255)->nullable();
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();

            /*
             * Información necesaria para accesibilidad y lectura académica.
             */
            $table->string('alt_text', 500)->nullable();
            $table->text('caption')->nullable();

            /*
             * Permite varias imágenes dentro del enunciado y conservar
             * un orden explícito.
             */
            $table->unsignedSmallInteger('sort_order')->default(1);

            /*
             * SHA-256 para control de integridad y detección de duplicados.
             */
            $table->char('sha256', 64)->nullable();

            /*
             * Espacio extensible para metadatos técnicos o clínicos:
             * modalidad, orientación, fuente, resolución, etc.
             */
            $table->json('metadata')->nullable();

            $table->timestamps();

            $table->index(
                ['question_id', 'context', 'sort_order'],
                'question_images_question_context_order_idx'
            );

            $table->index(
                ['question_id', 'sha256'],
                'question_images_question_sha_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('question_images');
    }
};
