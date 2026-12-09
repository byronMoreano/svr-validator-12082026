<?php

namespace App\Services;

use App\Contracts\AiValidatorInterface;
use App\Services\AiValidators\ChatGptValidator;
use App\Services\AiValidators\GeminiValidator;
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;

/**
 * Resuelve el validador de IA correspondiente al motor solicitado.
 *
 * Responsabilidades:
 *
 * - Normalizar el nombre del motor recibido.
 * - Resolver la implementación desde el contenedor de Laravel.
 * - Garantizar que el servicio implementa AiValidatorInterface.
 * - Rechazar motores no soportados.
 *
 * La validación comparativa no se resuelve aquí, porque no representa
 * un proveedor individual. Esa orquestación pertenece a ValidateQuestionJob.
 */
class AiValidatorFactory
{
    /**
     * Motores individuales soportados por la aplicación.
     *
     * @var array<int, string>
     */
    private const SUPPORTED_ENGINES = [
        'chatgpt',
        'gemini',
    ];

    /**
     * Crea una nueva instancia de la fábrica.
     */
    public function __construct(
        private readonly Container $container
    ) {
    }

    /**
     * Resuelve el validador correspondiente al motor solicitado.
     *
     * @throws InvalidArgumentException
     */
    public function make(string $engineName): AiValidatorInterface
    {
        $normalizedEngine = $this->normalizeEngineName($engineName);

        $validatorClass = match ($normalizedEngine) {
            'chatgpt' => ChatGptValidator::class,
            'gemini' => GeminiValidator::class,

            default => throw new InvalidArgumentException(
                "Motor de IA no soportado: {$engineName}."
            ),
        };

        $validator = $this->container->make($validatorClass);

        if (! $validator instanceof AiValidatorInterface) {
            throw new InvalidArgumentException(
                "El servicio {$validatorClass} debe implementar "
                . AiValidatorInterface::class . '.'
            );
        }

        return $validator;
    }

    /**
     * Indica si un motor individual está soportado.
     */
    public function supports(string $engineName): bool
    {
        try {
            $normalizedEngine = $this->normalizeEngineName($engineName);

            return in_array(
                $normalizedEngine,
                self::SUPPORTED_ENGINES,
                true
            );
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    /**
     * Devuelve la lista de motores individuales soportados.
     *
     * @return array<int, string>
     */
    public function supportedEngines(): array
    {
        return self::SUPPORTED_ENGINES;
    }

    /**
     * Normaliza alias y variantes comunes del nombre del motor.
     *
     * @throws InvalidArgumentException
     */
    public function normalizeEngineName(string $engineName): string
    {
        $normalized = mb_strtolower(trim($engineName));

        if ($normalized === '') {
            throw new InvalidArgumentException(
                'El nombre del motor de IA no puede estar vacío.'
            );
        }

        return match ($normalized) {
            'chatgpt',
            'openai',
            'gpt',
            'gpt-4o',
            'gpt4o' => 'chatgpt',

            'gemini',
            'google gemini',
            'gemini-pro',
            'gemini-3.6-flash',
            'gemini-2.5-flash' => 'gemini',

            'comparative',
            'comparativo' => throw new InvalidArgumentException(
                'El motor comparative no representa un proveedor individual. '
                . 'Debe ser procesado por ValidateQuestionJob.'
            ),

            default => throw new InvalidArgumentException(
                "Motor de IA no soportado: {$engineName}."
            ),
        };
    }

    /**
     * Devuelve el nombre legible del motor.
     *
     * @throws InvalidArgumentException
     */
    public function displayName(string $engineName): string
    {
        return match ($this->normalizeEngineName($engineName)) {
            'chatgpt' => 'ChatGPT',
            'gemini' => 'Gemini',

            default => throw new InvalidArgumentException(
                "No existe un nombre visible para el motor: {$engineName}."
            ),
        };
    }
}
