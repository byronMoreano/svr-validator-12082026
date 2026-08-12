<?php

use App\Services\ParameterService;

if (! function_exists('parameter')) {
    /**
     * Obtiene un parámetro dinámico del sistema.
     */
    function parameter(
        string $key,
        mixed $default = null
    ): mixed {
        return app(
            ParameterService::class
        )->get(
            $key,
            $default
        );
    }
}