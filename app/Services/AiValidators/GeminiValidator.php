<?php

namespace App\Services\AiValidators;

use App\Contracts\AiValidatorInterface;
use App\Models\Question;
use App\Services\ParameterService;
use App\Services\PromptBuilderService;
use Gemini\Client as GeminiClient;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class GeminiValidator implements AiValidatorInterface
{
    public function __construct(
        private readonly GeminiClient $client,
        private readonly PromptBuilderService $promptBuilder,
        private readonly ParameterService $parameters
    ) {
    }

    public function validate(
        Question $question,
        ?int $promptId,
        Collection $criteriaChunk
    ): string {
        if ($criteriaChunk->isEmpty()) {
            throw new RuntimeException(
                'GeminiValidator recibió una colección de criterios vacía.'
            );
        }

        $modelName = $this->parameters->string(
            'ai.gemini.model',
            'gemini-3.6-flash'
        );

        if (
            $modelName === null
            || trim($modelName) === ''
        ) {
            throw new RuntimeException(
                'El parámetro ai.gemini.model está vacío.'
            );
        }

        Log::info(
            'Ejecutando GeminiValidator.',
            [
                'question_id' => $question->id,
                'prompt_id' => $promptId,
                'criteria_count' => $criteriaChunk->count(),
                'model' => $modelName,
            ]
        );

        $prompt = $this->promptBuilder
            ->buildForGemini(
                $question,
                $promptId,
                $criteriaChunk
            );

        $model = $this->client
            ->generativeModel(
                trim($modelName)
            );

        $result = $model
            ->generateContent(
                $prompt
            );

        $response = $result->text();

        if (
            ! is_string($response)
            || trim($response) === ''
        ) {
            throw new RuntimeException(
                "Gemini devolvió una respuesta vacía "
                . "para la pregunta #{$question->id}."
            );
        }

        Log::info(
            'GeminiValidator obtuvo respuesta.',
            [
                'question_id' => $question->id,
                'model' => $modelName,
                'response_length' => mb_strlen($response),
            ]
        );

        return trim($response);
    }
}