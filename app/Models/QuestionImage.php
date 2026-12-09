<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuestionImage extends Model
{
    use HasFactory;

    protected $fillable = [
        'question_id',
        'context',
        'media_type',
        'modality',
        'disk',
        'path',
        'preview_disk',
        'preview_path',
        'original_name',
        'mime_type',
        'extension',
        'group_key',
        'size_bytes',
        'frame_count',
        'study_instance_uid',
        'series_instance_uid',
        'sop_instance_uid',
        'is_anonymized',
        'alt_text',
        'caption',
        'sort_order',
        'sha256',
        'metadata',
    ];

    protected $casts = [
        'size_bytes' => 'integer',
        'frame_count' => 'integer',
        'is_anonymized' => 'boolean',
        'sort_order' => 'integer',
        'metadata' => 'array',
    ];

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    /**
     * URL protegida del archivo original.
     */
    public function getUrlAttribute(): string
    {
        return route('questions.images.file', [
            'question' => $this->question_id,
            'image' => $this->id,
        ]);
    }

    /**
     * URL protegida de la vista previa convertida, cuando exista.
     */
    public function getPreviewUrlAttribute(): ?string
    {
        if (!$this->preview_path) {
            return null;
        }

        return route('questions.images.preview', [
            'question' => $this->question_id,
            'image' => $this->id,
        ]);
    }

    public function isDicom(): bool
    {
        return $this->media_type === 'dicom';
    }

    public function isNifti(): bool
    {
        return $this->media_type === 'nifti';
    }

    public function isVideo(): bool
    {
        return $this->media_type === 'video';
    }

    public function isRasterImage(): bool
    {
        return $this->media_type === 'image';
    }
}
