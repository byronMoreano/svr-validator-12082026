<?php

namespace Database\Seeders;

use App\Services\ParameterService;
use Illuminate\Database\Seeder;

class ParametrizationSeeder extends Seeder
{
    public function run(): void
    {
        $parameters = app(
            ParameterService::class
        );

        /*
        |--------------------------------------------------------------------------
        | IA - General
        |--------------------------------------------------------------------------
        */

        $parameters->set(
            key: 'ai.validator.email',
            value: 'ai@svr.com',
            type: 'string',
            category: 'ai',
            description:
                'Correo del usuario técnico que representa al validador de IA.'
        );

        $parameters->set(
            key: 'ai.validator.name',
            value: 'AI Validator',
            type: 'string',
            category: 'ai',
            description:
                'Nombre del usuario técnico utilizado por las validaciones automáticas.'
        );

        $parameters->set(
            key: 'ai.default_engine',
            value: 'chatgpt',
            type: 'string',
            category: 'ai',
            description:
                'Motor de IA utilizado por defecto.'
        );

        /*
        |--------------------------------------------------------------------------
        | OpenAI
        |--------------------------------------------------------------------------
        */

        $parameters->set(
            key: 'ai.chatgpt.model',
            value: 'gpt-4o',
            type: 'string',
            category: 'ai.chatgpt',
            description:
                'Modelo de OpenAI utilizado para validar preguntas.'
        );

        /*
        |--------------------------------------------------------------------------
        | Gemini
        |--------------------------------------------------------------------------
        */

        $parameters->set(
            key: 'ai.gemini.model',
            value: 'gemini-3.6-flash',
            type: 'string',
            category: 'ai.gemini',
            description:
                'Modelo Gemini utilizado para validar preguntas.'
        );

        /*
        |--------------------------------------------------------------------------
        | Cola
        |--------------------------------------------------------------------------
        */

        $parameters->set(
            key: 'ai.queue',
            value: 'high',
            type: 'string',
            category: 'queue',
            description:
                'Cola utilizada para Jobs de validación de IA.'
        );

        $parameters->set(
            key: 'ai.timeout',
            value: 600,
            type: 'integer',
            category: 'queue',
            description:
                'Timeout máximo en segundos para Jobs de IA.'
        );

        $parameters->set(
            key: 'ai.max_attempts',
            value: 10,
            type: 'integer',
            category: 'queue',
            description:
                'Número máximo de intentos de los Jobs de IA.'
        );

        $parameters->set(
            key: 'ai.backoff',
            value: [
                60,
                300,
                600,
                900,
            ],
            type: 'json',
            category: 'queue',
            description:
                'Tiempos de espera entre reintentos de Jobs de IA.'
        );

        /*
        |--------------------------------------------------------------------------
        | Validación
        |--------------------------------------------------------------------------
        */

        $parameters->set(
            key: 'validation.notifications.enabled',
            value: true,
            type: 'boolean',
            category: 'validation',
            description:
                'Activa o desactiva las notificaciones del flujo de validación.'
        );

        $parameters->set(
            key: 'validation.file.max_prompts',
            value: 10,
            type: 'integer',
            category: 'validation',
            description:
                'Número máximo de prompts permitidos en una ejecución desde archivos.'
        );

        $parameters->set(
            key: 'validation.file.max_size_kb',
            value: 1024,
            type: 'integer',
            category: 'validation',
            description:
                'Tamaño máximo de archivo de prompt en KB.'
        );

        /*
        |--------------------------------------------------------------------------
        | Batch
        |--------------------------------------------------------------------------
        */

        $parameters->set(
            key: 'batch.max_questions',
            value: 500,
            type: 'integer',
            category: 'batch',
            description:
                'Máximo de preguntas admitidas en un lote.'
        );
    }
}