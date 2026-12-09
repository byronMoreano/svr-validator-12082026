<?php

namespace App\Providers;

use Gemini;
use Gemini\Client as GeminiClient;
use Illuminate\Support\ServiceProvider;
use OpenAI\Client as OpenAIClient;
use OpenAI\Factory as OpenAIFactory;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        /*
        |--------------------------------------------------------------------------
        | OpenAI Client
        |--------------------------------------------------------------------------
        |
        | La API Key debe definirse en:
        |
        | .env
        | OPENAI_API_KEY=sk-proj-...
        |
        | Y ser expuesta mediante:
        |
        | config/openai.php
        |
        */

        $this->app->singleton(
            OpenAIClient::class,
            function (): OpenAIClient {
                $apiKey = trim(
                    (string) config('openai.api_key')
                );

                if ($apiKey === '') {
                    throw new RuntimeException(
                        'OPENAI_API_KEY no está configurada.'
                    );
                }

                return (new OpenAIFactory())
                    ->withApiKey($apiKey)
                    ->make();
            }
        );

        /*
        |--------------------------------------------------------------------------
        | Gemini Client
        |--------------------------------------------------------------------------
        |
        | La API Key debe definirse en:
        |
        | .env
        | GEMINI_API_KEY=...
        |
        | Y ser expuesta mediante:
        |
        | config/gemini.php
        |
        */

        $this->app->singleton(
            GeminiClient::class,
            function (): GeminiClient {
                $apiKey = trim(
                    (string) config('gemini.api_key')
                );

                if ($apiKey === '') {
                    throw new RuntimeException(
                        'GEMINI_API_KEY no está configurada.'
                    );
                }

                return Gemini::client($apiKey);
            }
        );


    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}