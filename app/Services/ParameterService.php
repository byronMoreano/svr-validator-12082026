<?php

namespace App\Services;

use App\Models\Parametrization;
use Illuminate\Support\Facades\Cache;

class ParameterService
{
    public function get(
        string $key,
        mixed $default = null
    ): mixed {
        return Cache::rememberForever(
            "parametrization.{$key}",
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

    public function string(
        string $key,
        ?string $default = null
    ): ?string {
        $value = $this->get($key, $default);

        if ($value === null) {
            return null;
        }

        return (string) $value;
    }

    public function integer(
        string $key,
        ?int $default = null
    ): ?int {
        $value = $this->get($key, $default);

        if ($value === null) {
            return null;
        }

        return (int) $value;
    }

    public function boolean(
        string $key,
        bool $default = false
    ): bool {
        $value = $this->get($key, $default);

        if (is_bool($value)) {
            return $value;
        }

        return filter_var(
            $value,
            FILTER_VALIDATE_BOOLEAN
        );
    }

    public function array(
        string $key,
        array $default = []
    ): array {
        $value = $this->get($key, $default);

        if (is_array($value)) {
            return $value;
        }

        if (is_string($value)) {
            $decoded = json_decode(
                $value,
                true
            );

            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return $default;
    }

    public function forget(
        string $key
    ): void {
        Cache::forget(
            "parametrization.{$key}"
        );
    }

    public function flush(): void
    {
        Cache::flush();
    }

    private function castValue(
        mixed $value,
        ?string $type
    ): mixed {
        return match (
            mb_strtolower(
                trim((string) $type)
            )
        ) {
            'integer',
            'int' =>
                (int) $value,

            'float',
            'double',
            'decimal' =>
                (float) $value,

            'boolean',
            'bool' =>
                filter_var(
                    $value,
                    FILTER_VALIDATE_BOOLEAN
                ),

            'array',
            'json' =>
                $this->decodeArray(
                    $value
                ),

            default =>
                $value,
        };
    }

    private function decodeArray(
        mixed $value
    ): array {
        if (is_array($value)) {
            return $value;
        }

        if (! is_string($value)) {
            return [];
        }

        $decoded = json_decode(
            $value,
            true
        );

        return is_array($decoded)
            ? $decoded
            : [];
    }
}