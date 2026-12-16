<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Models\QuestionImage;
use App\Services\QuestionImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class QuestionImageController extends Controller
{
    use \Illuminate\Foundation\Auth\Access\AuthorizesRequests;

    public function store(
        Request $request,
        Question $question,
        QuestionImageService $service
    ): RedirectResponse {
        $this->authorize('update', $question);

        $validated = $request->validate([
            'media' => [
                'nullable',
                'file',
                'max:' . ((int) config('medical_imaging.max_file_mb', 256) * 1024),
            ],

            /* Compatibilidad con el formulario anterior. */
            'image' => [
                'nullable',
                'file',
                'max:' . ((int) config('medical_imaging.max_file_mb', 256) * 1024),
            ],

            'alt_text' => [
                'nullable',
                'string',
                'max:500',
            ],

            'caption' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'modality' => [
                'nullable',
                'string',
                'max:20',
            ],

            'sort_order' => [
                'nullable',
                'integer',
                'min:1',
                'max:65000',
            ],
        ]);

        $file = $request->file('media')
            ?? $request->file('image');

        if (!$file) {
            return back()->withErrors([
                'media' => 'Debe seleccionar un archivo.',
            ]);
        }

        try {
            $service->storeStemImage(
                $question,
                $file,
                $validated['alt_text'] ?? null,
                $validated['caption'] ?? null,
                $validated['sort_order'] ?? null,
                [
                    'modality' => $validated['modality'] ?? null,
                    'source' => 'question_image_controller',
                ]
            );
        } catch (\RuntimeException $e) {
            report($e);

            return back()->withErrors([
                'media' => 'No se pudo procesar el archivo. Compruebe el formato y el contenido. Si persiste, avise al administrador.',
            ]);
        }

        return back()->with(
            'status',
            'Medio del enunciado sanitizado y registrado correctamente.'
        );
    }

    public function destroy(
        Question $question,
        QuestionImage $image,
        QuestionImageService $service
    ): RedirectResponse {
        $this->authorize('update', $question);

        abort_unless(
            $image->question_id === $question->id,
            404
        );

        $service->delete($image);

        return back()->with(
            'status',
            'Medio del enunciado eliminado correctamente.'
        );
    }

    /**
     * Sirve el archivo sanitizado de forma protegida.
     *
     * El nombre original enviado por el usuario nunca se expone ni se guarda.
     */
    public function file(
        Question $question,
        QuestionImage $image
    ): BinaryFileResponse {
        $this->authorize('view', $question);

        abort_unless(
            $image->question_id === $question->id,
            404
        );

        abort_unless(
            $image->is_anonymized === true,
            423,
            'Medio bloqueado hasta completar la sanitización automática.'
        );

        $absolute = Storage::disk($image->disk)->path($image->path);

        abort_unless(is_file($absolute), 404);

        $safeName = 'medical-media-'
            . $image->id
            . '.'
            . ($image->extension ?: 'bin');

        return response()->file(
            $absolute,
            [
                'Content-Type' => $image->mime_type
                    ?: 'application/octet-stream',
                'Content-Disposition' => 'inline; filename="'
                    . $safeName
                    . '"',
                'Cache-Control' => 'private, max-age=3600',
                'X-Content-Type-Options' => 'nosniff',
                'Referrer-Policy' => 'no-referrer',
                'X-Frame-Options' => 'SAMEORIGIN',
            ]
        );
    }

    /**
     * Sirve la vista previa sanitizada de TIFF o video, cuando exista.
     */
    public function preview(
        Question $question,
        QuestionImage $image
    ): BinaryFileResponse {
        $this->authorize('view', $question);

        abort_unless(
            $image->question_id === $question->id,
            404
        );

        abort_unless(
            $image->is_anonymized === true,
            423,
            'Medio bloqueado hasta completar la sanitización automática.'
        );

        abort_unless(
            $image->preview_disk && $image->preview_path,
            404
        );

        $absolute = Storage::disk($image->preview_disk)
            ->path($image->preview_path);

        abort_unless(is_file($absolute), 404);

        $mime = str_ends_with(strtolower($absolute), '.mp4')
            ? 'video/mp4'
            : 'image/png';

        return response()->file(
            $absolute,
            [
                'Content-Type' => $mime,
                'Content-Disposition' => 'inline',
                'Cache-Control' => 'private, max-age=3600',
                'X-Content-Type-Options' => 'nosniff',
                'Referrer-Policy' => 'no-referrer',
                'X-Frame-Options' => 'SAMEORIGIN',
            ]
        );
    }
}
