<?php

namespace App\Services;

use App\Models\Question;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use JsonException;
use Throwable;

class ValidationParserService
{
    public function __construct(
        private readonly ParameterService $parameters
    ) {
    }

    /**
     * Procesa y persiste la respuesta de un motor de IA.
     */
    public function saveAiValidation(
        Question $question,
        string $jsonResponse,
        string $engineName,
        ?int $promptId = null
    ): bool {
        try {
            $cleanedJson = $this->cleanJsonResponse(
                $jsonResponse
            );

            if ($cleanedJson === '') {
                throw new InvalidArgumentException(
                    'La respuesta de IA no contiene JSON reconocible.'
                );
            }

            $data = $this->decodeJson(
                $cleanedJson
            );

            $responses = $this->extractResponses(
                $data
            );

            if ($responses === []) {
                throw new InvalidArgumentException(
                    'La respuesta de IA no contiene evaluaciones.'
                );
            }

            $aiValidator = $this->getOrCreateAiValidator();

            DB::transaction(
                function () use (
                    $question,
                    $responses,
                    $aiValidator,
                    $engineName,
                    $promptId
                ): void {
                    $validation = $question
                        ->validations()
                        ->create([
                            'validator_id' => $aiValidator->id,
                            'status' => 'completado',
                            'ai_engine' => $engineName,
                            'prompt_id' => $promptId,
                        ]);

                    $createdResponses = 0;

                    foreach ($responses as $responseItem) {
                        if (! is_array($responseItem)) {
                            continue;
                        }

                        $mappedData = $this->mapResponseItem(
                            $responseItem
                        );

                        if ($mappedData['criterion_id'] === null) {
                            throw new InvalidArgumentException(
                                'Una evaluación no contiene criterion_id.'
                            );
                        }

                        if ($mappedData['response'] === null) {
                            throw new InvalidArgumentException(
                                'Una evaluación no contiene response.'
                            );
                        }

                        $validation
                            ->responses()
                            ->create($mappedData);

                        $createdResponses++;
                    }

                    if ($createdResponses === 0) {
                        throw new InvalidArgumentException(
                            'No se creó ninguna respuesta de validación.'
                        );
                    }

                    Log::info(
                        'Validación de IA almacenada.',
                        [
                            'question_id' => $question->id,
                            'validation_id' => $validation->id,
                            'engine' => $engineName,
                            'prompt_id' => $promptId,
                            'responses_count' => $createdResponses,
                        ]
                    );
                }
            );

            return true;
        } catch (Throwable $exception) {
            Log::error(
                'Error procesando respuesta de validación IA.',
                [
                    'question_id' => $question->id,
                    'engine' => $engineName,
                    'prompt_id' => $promptId,
                    'exception_class' => $exception::class,
                    'exception_message' => $exception->getMessage(),
                    'response_length' => mb_strlen($jsonResponse),
                ]
            );

            return false;
        }
    }

    /**
     * Obtiene o crea el usuario técnico utilizado por las validaciones IA.
     */
    private function getOrCreateAiValidator(): User
    {
        $email = $this->parameters->string(
            'ai.validator.email',
            'ai@svr.com'
        );

        $name = $this->parameters->string(
            'ai.validator.name',
            'AI Validator'
        );

        if ($email === null || trim($email) === '') {
            throw new InvalidArgumentException(
                'El parámetro ai.validator.email no puede estar vacío.'
            );
        }

        if ($name === null || trim($name) === '') {
            $name = 'AI Validator';
        }

        return User::query()->firstOrCreate(
            [
                'email' => trim($email),
            ],
            [
                'name' => trim($name),
                'password' => Hash::make(
                    str()->random(40)
                ),
                'role' => 'validador',
            ]
        );
    }

    /**
     * Decodifica JSON y realiza una reparación básica si es necesario.
     *
     * @return array<mixed>
     */
    private function decodeJson(
        string $cleanedJson
    ): array {
        try {
            $decoded = json_decode(
                $cleanedJson,
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            if (! is_array($decoded)) {
                throw new InvalidArgumentException(
                    'El JSON no contiene un objeto o array.'
                );
            }

            return $decoded;
        } catch (JsonException $originalException) {
            $repairedJson = $this->repairJson(
                $cleanedJson
            );

            try {
                $decoded = json_decode(
                    $repairedJson,
                    true,
                    512,
                    JSON_THROW_ON_ERROR
                );

                if (! is_array($decoded)) {
                    throw new InvalidArgumentException(
                        'El JSON reparado no contiene una estructura válida.'
                    );
                }

                Log::warning(
                    'Fue necesario reparar una respuesta JSON de IA.'
                );

                return $decoded;
            } catch (JsonException $repairException) {
                throw new JsonException(
                    'No fue posible interpretar la respuesta JSON: '
                    . $repairException->getMessage(),
                    $repairException->getCode(),
                    $originalException
                );
            }
        }
    }

    /**
     * Extrae las respuestas del wrapper utilizado por el motor.
     *
     * @param array<mixed> $data
     * @return array<int, mixed>
     */
    private function extractResponses(
        array $data
    ): array {
        $responses = $data['evaluacion']
            ?? $data['criterios']
            ?? $data;

        if (! is_array($responses)) {
            throw new InvalidArgumentException(
                'El JSON no contiene una colección iterable.'
            );
        }

        if (
            $responses !== []
            && $this->looksLikeSingleResponse($responses)
        ) {
            return [$responses];
        }

        return array_values($responses);
    }

    /**
     * Determina si el array representa una única evaluación.
     */
    private function looksLikeSingleResponse(
        array $responses
    ): bool {
        $keys = array_change_key_case(
            $responses,
            CASE_LOWER
        );

        return array_key_exists('criterion_id', $keys)
            || array_key_exists('id', $keys)
            || array_key_exists('response', $keys)
            || array_key_exists('cumple', $keys)
            || array_key_exists('valor', $keys);
    }

    /**
     * Extrae únicamente el JSON de una respuesta textual.
     */
    public function cleanJsonResponse(
        string $response
    ): string {
        $response = trim($response);

        if ($response === '') {
            return '';
        }

        $response = preg_replace(
            '/^```(?:json)?\s*/i',
            '',
            $response
        ) ?? $response;

        $response = preg_replace(
            '/\s*```$/',
            '',
            $response
        ) ?? $response;

        $response = trim($response);

        $arrayStart = strpos($response, '[');
        $objectStart = strpos($response, '{');

        if (
            $arrayStart === false
            && $objectStart === false
        ) {
            return '';
        }

        if ($arrayStart === false) {
            $startPosition = $objectStart;
            $closingCharacter = '}';
        } elseif ($objectStart === false) {
            $startPosition = $arrayStart;
            $closingCharacter = ']';
        } elseif ($arrayStart < $objectStart) {
            $startPosition = $arrayStart;
            $closingCharacter = ']';
        } else {
            $startPosition = $objectStart;
            $closingCharacter = '}';
        }

        $endPosition = strrpos(
            $response,
            $closingCharacter
        );

        if (
            $endPosition === false
            || $endPosition < $startPosition
        ) {
            return '';
        }

        return trim(
            substr(
                $response,
                $startPosition,
                $endPosition - $startPosition + 1
            )
        );
    }

    /**
     * Reparaciones JSON simples.
     */
    private function repairJson(
        string $jsonString
    ): string {
        $jsonString = preg_replace(
            '/^\xEF\xBB\xBF/',
            '',
            $jsonString
        ) ?? $jsonString;

        $jsonString = preg_replace(
            '/,\s*([}\]])/',
            '$1',
            $jsonString
        ) ?? $jsonString;

        $jsonString = preg_replace(
            '/}\s*{/',
            '},{',
            $jsonString
        ) ?? $jsonString;

        $jsonString = preg_replace(
            '/}\s*"/',
            '},"',
            $jsonString
        ) ?? $jsonString;

        return trim($jsonString);
    }

    /**
     * Mapea una evaluación IA al formato ValidationResponse.
     */
    private function mapResponseItem(
        array $item
    ): array {
        $itemLowercase = array_change_key_case(
            $item,
            CASE_LOWER
        );

        return [
            'criterion_id' =>
                $itemLowercase['criterion_id']
                ?? $itemLowercase['id']
                ?? null,

            'response' =>
                $this->normalizeResponseValue(
                    $itemLowercase['response']
                    ?? $itemLowercase['cumple']
                    ?? $itemLowercase['valor']
                    ?? $itemLowercase['cumplido']
                    ?? null
                ),

            'comment' =>
                $itemLowercase['comment']
                ?? $itemLowercase['comentario']
                ?? $itemLowercase['justificacion']
                ?? $itemLowercase['descripcion']
                ?? null,
        ];
    }

    /**
     * Normaliza el valor al ENUM utilizado por la BD.
     */
    private function normalizeResponseValue(
        mixed $value
    ): ?string {
        if ($value === null) {
            return null;
        }

        if (is_bool($value)) {
            return $value ? 'si' : 'no';
        }

        $normalized = mb_strtolower(
            trim((string) $value)
        );

        $normalized = str_replace(
            ['í', 'á', 'é', 'ó', 'ú'],
            ['i', 'a', 'e', 'o', 'u'],
            $normalized
        );

        return match ($normalized) {
            'cumple',
            'si',
            'yes',
            'true',
            'verdadero' => 'si',

            'no cumple',
            'no',
            'false',
            'falso' => 'no',

            'adecuar',
            'parcial',
            'parcialmente cumple',
            'no aplica',
            'n/a',
            'na' => 'adecuar',

            default => 'adecuar',
        };
    }
}