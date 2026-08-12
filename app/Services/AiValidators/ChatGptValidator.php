<?php

namespace App\Services\AiValidators;

use App\Contracts\AiValidatorInterface;
use App\Models\Question;
use App\Services\ParameterService;
use App\Services\PromptBuilderService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use OpenAI\Client as OpenAIClient;
use RuntimeException;

class ChatGptValidator implements AiValidatorInterface
{
    public function __construct(
        private readonly OpenAIClient $client,
        private readonly PromptBuilderService $promptBuilder,
        private readonly ParameterService $parameters
    ) {
    }

    public function validate(
        Question $question,
        ?int $promptId,
        Collection $criteriaBatch
    ): string {
        if ($criteriaBatch->isEmpty()) {
            throw new RuntimeException(
                'ChatGptValidator recibió una colección de criterios vacía.'
            );
        }

        $model = $this->parameters->string(
            'ai.chatgpt.model',
            'gpt-4o'
        );

        if ($model === null || trim($model) === '') {
            throw new RuntimeException(
                'El parámetro ai.chatgpt.model está vacío.'
            );
        }

        Log::info(
            'Ejecutando ChatGptValidator.',
            [
                'question_id' => $question->id,
                'prompt_id' => $promptId,
                'criteria_count' => $criteriaBatch->count(),
                'model' => $model,
            ]
        );

        $messages = $this->promptBuilder
            ->buildForChatGpt(
                $question,
                $promptId,
                $criteriaBatch
            );

        $response = $this->client
            ->chat()
            ->create([
                'model' => trim($model),

                'response_format' => [
                    'type' => 'json_object',
                ],

                'messages' => $messages,
            ]);

        $content =
            $response->choices[0]
                ->message
                ->content
            ?? null;

        if (
            ! is_string($content)
            || trim($content) === ''
        ) {
            throw new RuntimeException(
                "ChatGPT devolvió una respuesta vacía "
                . "para la pregunta #{$question->id}."
            );
        }

        Log::info(
            'ChatGptValidator obtuvo respuesta.',
            [
                'question_id' => $question->id,
                'model' => $model,
                'response_length' => mb_strlen($content),
            ]
        );

        return trim($content);
    }
}