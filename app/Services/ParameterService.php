<?php

namespace App\Services;

use App\Models\Parametrization;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class ParameterService
{
    private const CACHE_PREFIX = 'parametrization:';

    /**
     * Obtiene un parámetro y lo convierte según su tipo.
     */
    public function get(
        string $key,
        mixed $default = null
    ): mixed {
        return Cache::rememberForever(
            self::CACHE_PREFIX . $key,
            function () use ($key, $default) {
                $parameter = Parametrization::query()
                    ->where('key', $key)
                    ->where('is_active', true)
                    ->first();

                if ($parameter === null) {
                    return $default;
                }

                return $this->castValue(
                    $parameter->value,
                    $parameter->type
                );
            }
        );
    }

    /**
     * Obtiene un string.
     */
    public function string(
        string $key,
        ?string $default = null
    ): ?string {
        $value = $this->get(
            $key,
            $default
        );

        return $value !== null
            ? (string) $value
            : null;
    }

    /**
     * Obtiene un entero.
     */
    public function integer(
        string $key,
        int $default = 0
    ): int {
        return (int) $this->get(
            $key,
            $default
        );
    }

    /**
     * Obtiene un float.
     */
    public function float(
        string $key,
        float $default = 0.0
    ): float {
        return (float) $this->get(
            $key,
            $default
        );
    }

    /**
     * Obtiene un boolean.
     */
    public function boolean(
        string $key,
        bool $default = false
    ): bool {
        return (bool) $this->get(
            $key,
            $default
        );
    }

    /**
     * Obtiene un array JSON.
     */
    public function array(
        string $key,
        array $default = []
    ): array {
        $value = $this->get(
            $key,
            $default
        );

        return is_array($value)
            ? $value
            : $default;
    }

    /**
     * Crea o actualiza un parámetro.
     */
    public function set(
        string $key,
        mixed $value,
        string $type = 'string',
        string $category = 'general',
        ?string $description = null,
        bool $editable = true,
        bool $isActive = true
    ): Parametrization {
        $parameter = Parametrization::query()
            ->updateOrCreate(
                [
                    'key' => $key,
                ],
                [
                    'value' => $this->serializeValue(
                        $value,
                        $type
                    ),
                    'type' => $type,
                    'category' => $category,
                    'description' => $description,
                    'editable' => $editable,
                    'is_active' => $isActive,
                ]
            );

        $this->forget($key);

        Log::info(
            'Parámetro actualizado.',
            [
                'key' => $key,
                'category' => $category,
            ]
        );

        return $parameter;
    }

    /**
     * Invalida la caché de un parámetro.
     */
    public function forget(
        string $key
    ): void {
        Cache::forget(
            self::CACHE_PREFIX . $key
        );
    }

    /**
     * Limpia la caché de todos los parámetros.
     */
    public function clearAll(): void
    {
        Parametrization::query()
            ->pluck('key')
            ->each(
                fn (string $key) =>
                    $this->forget($key)
            );
    }

    /**
     * Convierte el valor almacenado al tipo solicitado.
     */
    private function castValue(
        mixed $value,
        string $type
    ): mixed {
        return match ($type) {
            'integer' => (int) $value,

            'float' => (float) $value,

            'boolean' => filter_var(
                $value,
                FILTER_VALIDATE_BOOLEAN
            ),

            'json' => $this->decodeJson(
                $value
            ),

            default => $value !== null
                ? (string) $value
                : null,
        };
    }

    /**
     * Serializa el valor antes de almacenarlo.
     */
    private function serializeValue(
        mixed $value,
        string $type
    ): ?string {
        if ($value === null) {
            return null;
        }

        return match ($type) {
            'boolean' => $value
                ? 'true'
                : 'false',

            'json' => json_encode(
                $value,
                JSON_UNESCAPED_UNICODE
                | JSON_UNESCAPED_SLASHES
                | JSON_THROW_ON_ERROR
            ),

            default => (string) $value,
        };
    }

    /**
     * Decodifica JSON de manera segura.
     */
    private function decodeJson(
        mixed $value
    ): array {
        if (
            $value === null
            || $value === ''
        ) {
            return [];
        }

        try {
            $decoded = json_decode(
                (string) $value,
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            return is_array($decoded)
                ? $decoded
                : [];
        } catch (\Throwable $exception) {
            Log::error(
                'Parámetro JSON inválido.',
                [
                    'value_length' =>
                        mb_strlen(
                            (string) $value
                        ),
                    'exception' =>
                        $exception->getMessage(),
                ]
            );

            return [];
        }
    }
}