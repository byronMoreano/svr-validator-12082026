<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Prompt extends Model
{
    use HasFactory;

    public const STATUS_PENDING_REVIEW = 'pending_review';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_REJECTED = 'rejected';

    public const OUTCOME_APPROVED = 'approved';
    public const OUTCOME_NEEDS_IMPROVEMENT = 'needs_improvement';
    public const OUTCOME_REJECTED = 'rejected';
    public const OUTCOME_VALIDATION_FAILED = 'validation_failed';

    protected $fillable = [
        'name',
        'description',
        'ai_engine',
        'content',
        'is_active',
        'status',
        'review_feedback',
        'review_outcome',
        'quality_scores',
        'quality_score',
        'quality_label',
        'safety_passed',
        'last_decided_by',
        'last_decided_at',
        'manual_decision_reason',
        'validation_attempts',
        'last_validation_at',
        'last_validation_error',
        'submitted_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'validation_attempts' => 'integer',
        'quality_scores' => 'array',
        'quality_score' => 'float',
        'safety_passed' => 'boolean',
        'last_decided_at' => 'datetime',
        'last_validation_at' => 'datetime',
        'submitted_at' => 'datetime',
    ];

    /**
     * Usuario que propuso el prompt.
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function lastDecisionMaker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_decided_by');
    }

    public function audits(): HasMany
    {
        return $this->hasMany(PromptAudit::class)->latest('created_at');
    }

    public function validations(): HasMany
    {
        return $this->hasMany(Validation::class);
    }

    /**
     * Indica si el propietario puede corregir y reenviar la propuesta.
     */
    public function canBeRevisedByOwner(): bool
    {
        return ! $this->is_active
            && in_array($this->status, [
                self::STATUS_PENDING_REVIEW,
                self::STATUS_REJECTED,
            ], true);
    }
}
