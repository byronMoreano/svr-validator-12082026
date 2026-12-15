<?php

namespace App\Services;

use App\Models\Question;
use RuntimeException;

class QuestionOriginality
{
    public function assess(Question $question): array
    {
        $limits = [];
        foreach (['semantic_similarity', 'lexical_similarity', 'deep_plagiarism'] as $name) {
            $value = config("validation.{$name}_threshold");
            if (!is_numeric($value) || (float) $value < 0 || (float) $value > 1) {
                throw new RuntimeException("Umbral fuera del intervalo 0–1: {$name}.");
            }
            $limits[$name] = (float) $value;
        }

        $stem = (string) $question->stem;
        $vector = $this->embedding($question, $stem);
        $evidence = data_get($question->validation_report, 'originality_evidence.plagiarism');
        $external = ($evidence['sha256'] ?? null) === hash('sha256', $stem) ? $evidence : null;
        $blocked = $external !== null && (float) $external['percent'] / 100 >= $limits['deep_plagiarism'];
        $matches = [];
        $hits = $compared = $semantic = 0;
        $bank = Question::query()->where('career_id', $question->career_id)
            ->whereIn('status', ['aprobado', 'activo'])->where('id', '<>', $question->id)
            ->select(['id', 'code', 'stem', 'embedding_vector', 'validation_report']);

        foreach ($bank->lazyById(100) as $other) {
            $otherStem = (string) $other->stem;
            $lex = EmbeddingService::lexicalSimilarity($stem, $otherStem);
            $cos = null;
            $otherVector = $this->embedding($other, $otherStem);
            if ($vector && $otherVector && $vector['model'] === $otherVector['model']
                && count($vector['values']) === count($otherVector['values'])) {
                $cos = EmbeddingService::cosineSimilarity($vector['values'], $otherVector['values']);
                $semantic++;
            }
            $compared++;
            $semanticHit = $cos !== null && $cos >= $limits['semantic_similarity'];
            $lexicalHit = $lex >= $limits['lexical_similarity'];
            if ($semanticHit || $lexicalHit) {
                $both = $semanticHit && $lexicalHit;
                $blocked = $blocked || $both;
                $hits++;
                // Conservar un ejemplo que explique el bloqueo incluso en bancos grandes.
                $match = ['code' => $other->code, 'id' => $other->id, 'lexical' => $lex,
                    'semantic' => $cos, 'both' => $both];
                if (count($matches) < 10) {
                    $matches[] = $match;
                } elseif ($both && !in_array(true, array_column($matches, 'both'), true)) {
                    $matches[9] = $match;
                }
            }
        }

        return [
            'level' => $blocked ? 'bloqueado' : ($hits ? 'marcado' : 'sin_alerta'),
            'limits' => $limits, 'compared' => $compared, 'semantic_compared' => $semantic,
            'matches' => $matches, 'hits' => $hits, 'external' => $external,
        ];
    }

    private function embedding(Question $question, string $stem): ?array
    {
        $meta = data_get($question->validation_report, 'originality_evidence.embedding');
        if (($meta['sha256'] ?? null) !== hash('sha256', $stem) || empty($meta['model'])
            || empty($question->embedding_vector)) {
            return null;
        }
        return ['model' => $meta['model'], 'values' => $question->embedding_vector];
    }

    public function approvalError(array $assessment, ?string $feedback): ?string
    {
        return match ($assessment['level']) {
            'bloqueado' => 'Aprobación bloqueada por originalidad. Revise la evidencia y elija corregir o rechazar.',
            'marcado' => trim((string) $feedback) === ''
                ? 'Justifique en Comentarios por qué procede aprobar la coincidencia.' : null,
            default => null,
        };
    }
}
