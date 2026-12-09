<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('question_images', function (Blueprint $table) {
            $table->string('media_type', 30)
                ->default('image')
                ->after('context');

            $table->string('modality', 20)
                ->nullable()
                ->after('media_type');

            $table->string('extension', 20)
                ->nullable()
                ->after('mime_type');

            $table->uuid('group_key')
                ->nullable()
                ->after('extension');

            $table->string('preview_disk', 50)
                ->nullable()
                ->after('path');

            $table->string('preview_path', 500)
                ->nullable()
                ->after('preview_disk');

            $table->unsignedInteger('frame_count')
                ->nullable()
                ->after('size_bytes');

            $table->string('study_instance_uid', 128)
                ->nullable()
                ->after('frame_count');

            $table->string('series_instance_uid', 128)
                ->nullable()
                ->after('study_instance_uid');

            $table->string('sop_instance_uid', 128)
                ->nullable()
                ->after('series_instance_uid');

            $table->boolean('is_anonymized')
                ->nullable()
                ->after('sop_instance_uid');

            $table->index(
                ['question_id', 'media_type', 'group_key'],
                'question_images_question_media_group_idx'
            );

            $table->index(
                ['question_id', 'modality'],
                'question_images_question_modality_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::table('question_images', function (Blueprint $table) {
            $table->dropIndex('question_images_question_media_group_idx');
            $table->dropIndex('question_images_question_modality_idx');

            $table->dropColumn([
                'media_type',
                'modality',
                'extension',
                'group_key',
                'preview_disk',
                'preview_path',
                'frame_count',
                'study_instance_uid',
                'series_instance_uid',
                'sop_instance_uid',
                'is_anonymized',
            ]);
        });
    }
};
