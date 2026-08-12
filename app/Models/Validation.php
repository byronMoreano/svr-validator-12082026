<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Representa una sesión de validación realizada sobre una pregunta.
 *
 * La validación puede ser realizada por un usuario humano o por un
 * usuario técnico que representa un motor de IA.
 */
class Validacion_ extends Model
{
    use HasFactory;

    protected $fillable = [
        'question_id',
        'validator_id',
        'status',
        'ai_engine',
        'prompt_id',
    ];

    protected $casts = [
        'question_id' => 'integer',
        'validator_id' => 'integer',
        'prompt_id' => 'integer',
    ];

    /**
     * Pregunta validada.
     */
    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    /**
     * Usuario que realizó la validación.
     */
    public function validator(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'validator_id'
        );
    }

    /**
     * Prompt utilizado durante la validación.
     *
     * Puede ser NULL para validaciones históricas o manuales.
     */
    public function prompt(): BelongsTo
    {
        return $this->belongsTo(
            Prompt::class,
            'prompt_id'
        );
    }

    /**
     * Respuestas individuales a los criterios.
     */
    public function responses(): HasMany
    {
        return $this->hasMany(
            ValidationResponse::class
        );
    }
}