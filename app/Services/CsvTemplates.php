<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class CsvTemplates
{
    private const HEADERS = [
        'criterios' => 'text,category,sort_order',
        'preguntas' => 'stem;bibliography;grado_dificultad;poder_discriminacion;opcion_1;argumentacion_1;opcion_2;argumentacion_2;opcion_3;argumentacion_3;opcion_4;argumentacion_4;respuesta_correcta;career_id',
    ];

    public static function download(string $type): StreamedResponse
    {
        $name = "plantilla_{$type}.csv";
        $path = "public/templates/{$name}";
        if (Storage::exists($path)) {
            return Storage::download($path, $name);
        }

        return response()->streamDownload(static function () use ($type) {
            echo self::HEADERS[$type] . "\r\n";
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
