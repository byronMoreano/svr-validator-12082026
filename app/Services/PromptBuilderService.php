<?php

namespace App\Services;

use App\Models\Prompt;
use App\Models\Question;
use Illuminate\Support\Collection;
use RuntimeException;

/**
 * Construye los prompts enviados a los motores de IA.
 *
 * Responsabilidades:
 *
 * - Obtener la plantilla desde BD o utilizar una por defecto.
 * - Inyectar la pregunta.
 * - Inyectar únicamente el lote de criterios recibido.
 * - Construir el formato específico requerido por cada proveedor.
 *
 * Este servicio no llama directamente a ninguna API de IA.
 */
class PromptBuilderService
{
    /**
     * Construye el prompt textual utilizado por Gemini.
     */
    public function buildForGemini(
        Question $question,
        ?int $promptId,
        Collection $criteriaBatch
    ): string {
        if ($criteriaBatch->isEmpty()) {
            throw new RuntimeException(
                'No se puede construir el prompt de Gemini sin criterios.'
            );
        }

        $promptContent = $this->getPromptContent(
            promptId: $promptId,
            engine: 'gemini'
        );

        $strictFormat = <<<'JSON'
[
  {
    "criterion_id": 1,
    "response": "si",
    "comment": "Justificación breve y específica."
  }
]
JSON;

        $promptContent = str_replace(
            '{{FORMATO_ESTRICTO}}',
            $strictFormat,
            $promptContent
        );

        return $this->replaceVariables(
            content: $promptContent,
            question: $question,
            criteriaBatch: $criteriaBatch
        );
    }

    /**
     * Construye los mensajes enviados al endpoint Chat Completions de OpenAI.
     *
     * @return array<int, array{role:string, content:string}>
     */
    public function buildForChatGpt(
        Question $question,
        ?int $promptId,
        Collection $criteriaBatch
    ): array {
        if ($criteriaBatch->isEmpty()) {
            throw new RuntimeException(
                'No se puede construir el prompt de ChatGPT sin criterios.'
            );
        }

        $promptContent = $this->getPromptContent(
            promptId: $promptId,
            engine: 'chatgpt'
        );

        /*
        |--------------------------------------------------------------------------
        | IMPORTANTE
        |--------------------------------------------------------------------------
        |
        | ChatGPT está configurado actualmente con:
        |
        | response_format => ['type' => 'json_object']
        |
        | Por ello es preferible solicitar un OBJETO JSON en la raíz en lugar
        | de un array JSON puro.
        */

        $strictFormat = <<<'JSON'
{
  "evaluacion": [
    {
      "criterion_id": 1,
      "response": "si",
      "comment": "Justificación breve y específica."
    }
  ]
}
JSON;

        $promptContent = str_replace(
            '{{FORMATO_ESTRICTO}}',
            $strictFormat,
            $promptContent
        );

        $finalPromptText = $this->replaceVariables(
            content: $promptContent,
            question: $question,
            criteriaBatch: $criteriaBatch
        );

        return [
            [
                'role' => 'system',
                'content' =>
                    'Eres un validador académico experto y riguroso. '
                    . 'Analiza exclusivamente la información proporcionada. '
                    . 'Debes devolver únicamente JSON válido y no debes incluir '
                    . 'Markdown, bloques ```json```, explicaciones externas ni '
                    . 'texto antes o después del JSON.',
            ],
            [
                'role' => 'user',
                'content' => $finalPromptText,
            ],
        ];
    }

    /**
     * Obtiene la plantilla de prompt solicitada.
     *
     * Si no se proporciona un prompt válido, utiliza la plantilla por defecto.
     */
    private function getPromptContent(
        ?int $promptId,
        string $engine
    ): string {
        if ($promptId !== null) {
            $promptModel = Prompt::query()->find($promptId);

            if ($promptModel !== null) {
                return $promptModel->content;
            }
        }

        return $this->defaultPrompt($engine);
    }

    /**
     * Plantilla por defecto.
     */
    private function defaultPrompt(string $engine): string
    {
        return <<<PROMPT
ROL:
Eres un evaluador académico experto responsable de revisar la calidad técnica,
pedagógica y académica de una pregunta de opción múltiple.

TAREA:
Evalúa exclusivamente la pregunta contenida en:

{{PREGUNTA_JSON}}

contra TODOS los criterios proporcionados en:

{{CRITERIOS}}

INSTRUCCIONES:
1. Evalúa cada criterio exactamente una vez.
2. Utiliza el "criterion_id" recibido.
3. No inventes criterios adicionales.
4. No omitas ningún criterio.
5. El valor "response" debe ser exclusivamente:
   - "si"
   - "no"
   - "adecuar"
6. "comment" debe justificar brevemente la decisión.
7. No incluyas Markdown.
8. No incluyas comentarios fuera de la estructura JSON.
9. No incluyas texto introductorio ni conclusiones adicionales.
10. Devuelve JSON válido.

FORMATO OBLIGATORIO:

{{FORMATO_ESTRICTO}}

Motor solicitado: {$engine}
PROMPT;
    }

    /**
     * Sustituye las variables dinámicas de la plantilla.
     */
    private function replaceVariables(
        string $content,
        Question $question,
        Collection $criteriaBatch
    ): string {
        $variables = [
            '{{PREGUNTA_JSON}}' => $this->formatQuestionAsJson($question),
            '{{CRITERIOS}}' => $this->formatCriteria($criteriaBatch),
        ];

        return str_replace(
            array_keys($variables),
            array_values($variables),
            $content
        );
    }

    /**
     * Convierte los criterios en texto estructurado y compacto.
     */
    private function formatCriteria(Collection $criteria): string
    {
        return $criteria
            ->map(
                fn ($criterion): string =>
                    "- criterion_id: {$criterion->id}\n"
                    . "  criterio: {$criterion->text}"
            )
            ->implode("\n");
    }

    /**
     * Convierte la pregunta y sus opciones a JSON legible.
     */
    private function formatQuestionAsJson(Question $question): string
    {
        /*
        |--------------------------------------------------------------------------
        | Evitar consultas N+1 innecesarias
        |--------------------------------------------------------------------------
        */

        if (! $question->relationLoaded('options')) {
            $question->load('options');
        }

        $payload = [
            'id' => $question->id,
            'codigo' => $question->code,
            'tema' => $question->tema,
            'enunciado' => $question->stem,

            'opciones' => $question->options
                ->map(
                    fn ($option): array => [
                        'id' => $option->id,
                        'texto' => $option->option_text,
                        'es_correcta' => (bool) $option->is_correct,
                    ]
                )
                ->values()
                ->all(),

            'bibliografia' => $question->bibliography,

            'grado_dificultad' => $question->grado_dificultad,

            'poder_discriminacion' => $question->poder_discriminacion,
        ];

        $json = json_encode(
            $payload,
            JSON_PRETTY_PRINT
            | JSON_UNESCAPED_UNICODE
            | JSON_UNESCAPED_SLASHES
            | JSON_THROW_ON_ERROR
        );

        return $json;
    }
}