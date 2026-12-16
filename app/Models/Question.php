<?php

namespace App\Models;

use App\Services\QuestionCodeGeneratorService;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;

class Question extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'author_id',
        'career_id',
        'assigned_validator_id',
        'tema',
        'stem',
        'bibliography',
        'grado_dificultad',
        'poder_discriminacion',
        'status',
        'revision_feedback',
        'content_hash',
        'embedding_vector',
        'validation_report',
        'corregido_administrador',
        'comentario_administrador',
    ];

    protected $casts = [
        'embedding_vector' => 'array',
        'validation_report' => 'array',
        'corregido_administrador' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (Question $question): void {
            if ($question->author_id === null) {
                return;
            }
            $author = User::query()->lockForUpdate()->findOrFail($question->author_id);
            $question->career_id ??= $author->career_id;
            $question->code = app(QuestionCodeGeneratorService::class)
                ->generateForNewQuestion($author, $question->career_id);
        });
    }

    /** Solo identifica el intento fallido. Una validación anterior pudo usar otro motor. */
    public function failedAiEngine(): ?string
    {
        if ($this->status !== 'error_validacion_ai') {
            return null;
        }

        $engine = $this->validation_report['failed_ai_engine'] ?? null;
        if ($engine !== null) {
            return in_array($engine, ['chatgpt', 'gemini'], true) ? $engine : null;
        }

        // Compatibilidad con errores anteriores que identifican expresamente al proveedor.
        $message = (string) $this->revision_feedback;
        $gemini = preg_match('/\b(?:gemini|generativelanguage\.googleapis\.com)\b/i', $message) === 1;
        $chatgpt = preg_match('/\b(?:chatgpt|openai|gpt-\d)/i', $message) === 1;
        if ($gemini === $chatgpt) {
            return null;
        }

        return $gemini ? 'gemini' : 'chatgpt';
    }

    public function options(): HasMany
    {
        return $this->hasMany(Option::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function career(): BelongsTo
    {
        return $this->belongsTo(Career::class);
    }

    public function assignedValidator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_validator_id');
    }

    public function validations(): HasMany
    {
        return $this->hasMany(Validation::class);
    }

    public function editVersion(): string
    {
        // El ID de revisión distingue incluso guardados en el mismo segundo.
        return hash('sha256', implode('|', [
            $this->getKey(), $this->status, $this->code, $this->getRawOriginal('stem'),
            $this->revisions()->reorder()->max('id') ?? 0,
        ]));
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(QuestionRevision::class)->latest();
    }

    /**
     * Todas las imágenes asociadas a la pregunta.
     */
    public function images(): HasMany
    {
        return $this->hasMany(QuestionImage::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Imágenes que forman parte del enunciado.
     */
    public function stemImages(): HasMany
    {
        return $this->hasMany(QuestionImage::class)
            ->where('context', 'stem')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function correctOption(): ?Option
    {
        return $this->options()
            ->where('is_correct', true)
            ->first();
    }

    protected function stem(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) =>
                $value ? Crypt::decryptString($value) : null,

            set: fn (?string $value) =>
                $value ? Crypt::encryptString($value) : null,
        );
    }

    protected function bibliography(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) =>
                $value ? Crypt::decryptString($value) : null,

            set: fn (?string $value) =>
                $value ? Crypt::encryptString($value) : null,
        );
    }
}
