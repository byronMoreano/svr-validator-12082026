<?php

namespace App\Services;

use App\Models\Prompt;
use App\Models\Question;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class ValidatorDashboardFilters
{
    public const QUESTIONS = [
        'pending_to_validate' => 'Preguntas a validar',
        'total_reviewed' => 'Revisadas',
        'approved' => 'Aprobadas',
        'rejected' => 'Rechazadas',
        'to_improve' => 'A mejorar',
        'other_reviewed' => 'Otras revisadas',
    ];

    public const PROMPTS = [
        'total_submitted' => 'Entregados',
        'approved' => 'Aprobados',
        'rejected' => 'Rechazados',
        'to_improve' => 'A mejorar',
        'pending' => 'En revisión',
        'failed' => 'Fallo técnico',
    ];

    public static function questions(User $user, string $filter): Builder
    {
        abort_unless(isset(self::QUESTIONS[$filter]), 404);
        $query = Question::query();
        if ($filter === 'pending_to_validate') {
            return $query->where('assigned_validator_id', $user->id)->whereIn('status', ['pendiente_de_revision', 'en_revision_humana']);
        }

        $query->where(function (Builder $reviewed) use ($user) {
            $reviewed->whereHas('validations', fn (Builder $q) => $q->where('validator_id', $user->id))
                ->orWhere('validation_report->originality_review->reviewer_id', $user->id);
        });
        $groups = [
            'approved' => ['aprobado', 'activo'],
            'rejected' => ['rechazado', 'rechazado_permanentemente'],
            'to_improve' => ['necesita_correccion', 'fallo_comparativo'],
        ];

        return match ($filter) {
            'total_reviewed' => $query,
            'other_reviewed' => $query->whereNotIn('status', array_merge(...array_values($groups))),
            default => $query->whereIn('status', $groups[$filter]),
        };
    }

    public static function prompts(User $user, string $filter): Builder
    {
        abort_unless(isset(self::PROMPTS[$filter]), 404);
        $query = Prompt::query()->where('owner_id', $user->id);
        return match ($filter) {
            'total_submitted' => $query,
            'approved' => $query->where('status', Prompt::STATUS_ACTIVE),
            'rejected' => $query->where(fn (Builder $q) => $q->where('review_outcome', Prompt::OUTCOME_REJECTED)
                ->orWhere(fn (Builder $old) => $old->whereNull('review_outcome')->where('status', Prompt::STATUS_REJECTED))),
            'to_improve' => $query->where('review_outcome', Prompt::OUTCOME_NEEDS_IMPROVEMENT),
            'failed' => $query->where('review_outcome', Prompt::OUTCOME_VALIDATION_FAILED),
            'pending' => $query->where('status', '<>', Prompt::STATUS_ACTIVE)
                ->where(fn (Builder $q) => $q->whereNotIn('review_outcome', [
                    Prompt::OUTCOME_REJECTED, Prompt::OUTCOME_NEEDS_IMPROVEMENT, Prompt::OUTCOME_VALIDATION_FAILED,
                ])->orWhere(fn (Builder $old) => $old->whereNull('review_outcome')->where('status', '<>', Prompt::STATUS_REJECTED))),
        };
    }
}
