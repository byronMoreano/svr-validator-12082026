<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Validation extends Model
{
    use HasFactory;

    protected $fillable = [
        'question_id',
        'validator_id',
        'ai_engine',
        'status',
        'failure_reason',
        'prompt_id',
    ];

    /*
    |--------------------------------------------------------------------------
    | RELACIONES
    |--------------------------------------------------------------------------
    */

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'validator_id'
        );
    }

    /**
     * Prompt utilizado durante la validación.
     */
    public function prompt(): BelongsTo
    {
        return $this->belongsTo(Prompt::class);
    }

    public function responses(): HasMany
    {
        return $this->hasMany(
            ValidationResponse::class
        );
    }
}