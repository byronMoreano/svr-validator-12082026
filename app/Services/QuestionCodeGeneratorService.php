<?php

namespace App\Services;

use App\Models\Question;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class QuestionCodeGeneratorService
{
    /** El bloqueo debe durar hasta insertar el reactivo, dentro de la misma transacción. */
    public function generateForNewQuestion(User $author, ?int $careerId = null): string
    {
        $initials = $this->generateInitials($author->name);
        $careerId ??= $author->career_id ?? 0;
        $questions = Question::where('author_id', $author->getKey());

        if (DB::getDriverName() === 'pgsql') {
            // Serializar autores con las mismas iniciales y carrera, incluso si son personas distintas.
            DB::select('select pg_advisory_xact_lock(481101216, hashtext(?))', ["$initials-$careerId"]);
            $stats = $questions->selectRaw(
                "count(*) as total, max(substring(code from ?)::bigint) as highest",
                ['^[^-]+-([0-9]{1,18})-[0-9]+[.][0-9]{8}_[0-9]{2}_[0-9]{2}_[0-9]{2}$']
            )->first();
            $sequence = max((int) $stats->total, (int) $stats->highest);
        } else {
            $sequence = 0;
            $total = 0;
            foreach ($questions->select('code')->cursor() as $previous) {
                ++$total;
                if (preg_match('/^[^-]+-([0-9]{1,18})-[0-9]+[.][0-9]{8}_[0-9]{2}_[0-9]{2}_[0-9]{2}$/', (string) $previous->code, $m)) {
                    $sequence = max($sequence, (int) $m[1]);
                }
            }
            $sequence = max($sequence, $total);
        }

        $createdAt = now();
        do {
            ++$sequence;
            $code = $this->formatCode($initials, $sequence, $careerId, $createdAt);
        } while (Question::where('code', $code)->exists());

        return $code;
    }

    public function formatCode(string $initials, int $sequence, int $careerId, \DateTimeInterface $createdAt): string
    {
        return "{$initials}-{$sequence}-{$careerId}.".$createdAt->format('dmY_H_i_s');
    }

    public function updateTimestamp(string $existingCode): string
    {
        if (!str_contains($existingCode, '.')) {
            return $existingCode;
        }

        $mainPart = explode('.', $existingCode, 2)[0];
        $candidate = $mainPart.'.'.now()->format('dmY_H_i_s');
        if ($candidate !== $existingCode && Question::where('code', $candidate)->exists()) {
            return $existingCode;
        }

        return $candidate;
    }

    public function generateInitials(string $name): string
    {
        $initials = '';
        foreach (preg_split('/\\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            if (preg_match('/[\\p{L}\\p{N}]/u', $word, $match)) {
                $initials .= mb_strtoupper($match[0], 'UTF-8');
            }
        }
        return $initials !== '' ? $initials : 'AUT';
    }
}
