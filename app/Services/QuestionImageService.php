<?php

namespace App\Services;

use App\Models\Question;
use App\Models\QuestionImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class QuestionImageService
{
    private const RASTER_EXTENSIONS = [
        'jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp', 'tif', 'tiff',
    ];

    private const DICOM_EXTENSIONS = [
        'dcm', 'dicom',
    ];

    private const NIFTI_EXTENSIONS = [
        'nii', 'nii.gz',
    ];

    private const VIDEO_EXTENSIONS = [
        'mp4', 'webm', 'mov', 'm4v', 'avi', 'mpeg', 'mpg', 'mkv',
    ];

    public function __construct(
        private readonly MedicalMediaSanitizationService $sanitizer
    ) {
    }

    /**
     * Compatibilidad con el método original.
     *
     * El archivo SIEMPRE se sanitiza automáticamente antes de persistirse.
     */
    public function storeStemImage(
        Question $question,
        UploadedFile $file,
        ?string $altText = null,
        ?string $caption = null,
        ?int $sortOrder = null,
        array $metadata = []
    ): QuestionImage {
        $stored = $this->storeStemMediaBatch(
            $question,
            [$file],
            $altText,
            $caption,
            $metadata['modality'] ?? null,
            false,
            $sortOrder,
            $metadata
        );

        return $stored[0];
    }

    /**
     * Guarda imágenes, DICOM, NIfTI y video.
     *
     * No se confía en el archivo original ni en una declaración del usuario.
     * Cada archivo pasa primero por MedicalMediaSanitizationService.
     *
     * @param UploadedFile[] $files
     * @return QuestionImage[]
     */
    public function storeStemMediaBatch(
        Question $question,
        array $files,
        ?string $altText = null,
        ?string $caption = null,
        ?string $modality = null,
        bool $asSeries = false,
        ?int $startingSortOrder = null,
        array $metadata = []
    ): array {
        if ($files === []) {
            return [];
        }

        $validatedFiles = [];
        $classifications = [];

        foreach (array_values($files) as $file) {
            if (!$file instanceof UploadedFile) {
                throw new RuntimeException(
                    'Uno de los elementos recibidos no es un archivo válido.'
                );
            }

            $classification = $this->classifyAndValidate($file);

            if ($asSeries && $classification['media_type'] !== 'dicom') {
                throw new RuntimeException(
                    'La carga de serie DICOM únicamente admite archivos DICOM.'
                );
            }

            $validatedFiles[] = $file;
            $classifications[] = $classification;
        }

        $seriesGroupKey = $asSeries
            ? Str::uuid()->toString()
            : null;

        $nextOrder = $startingSortOrder
            ?? (((int) $question->images()
                ->where('context', 'stem')
                ->max('sort_order')) + 1);

        $created = [];
        $sanitizedResults = [];

        try {
            if ($asSeries) {
                $sanitizedResults = $this->sanitizer
                    ->sanitizeDicomSeries($validatedFiles);
            } else {
                foreach ($validatedFiles as $index => $file) {
                    $sanitizedResults[$index] = $this->sanitizer->sanitizeOne(
                        $file,
                        $classifications[$index]['media_type']
                    );
                }
            }

            if (count($sanitizedResults) !== count($validatedFiles)) {
                throw new RuntimeException(
                    'La sanitización automática devolvió una cantidad de archivos inconsistente.'
                );
            }

            $safeAltText = $this->sanitizer->sanitizeFreeText($altText);
            $safeCaption = $this->sanitizer->sanitizeFreeText($caption);

            foreach ($sanitizedResults as $index => $sanitized) {
                $groupKey = $seriesGroupKey
                    ?? Str::uuid()->toString();

                $created[] = $this->storeSanitizedOne(
                    $question,
                    $classifications[$index]['media_type'],
                    $sanitized,
                    $safeAltText,
                    $safeCaption,
                    $modality,
                    $groupKey,
                    $nextOrder + $index,
                    $metadata
                );
            }
        } catch (Throwable $e) {
            $this->cleanupPhysicalFiles($created);

            foreach ($created as $media) {
                if ($media->exists) {
                    $media->delete();
                }
            }

            throw $e;
        } finally {
            foreach ($sanitizedResults as $sanitized) {
                $this->cleanupTemporarySanitizedResult($sanitized);
            }
        }

        return $created;
    }

    /**
     * Guarda una carpeta/serie DICOM como un único grupo de visor.
     * Los UIDs se sustituyen automáticamente de forma coherente para toda la
     * serie; no se solicita ni se acepta confirmación de anonimización.
     *
     * @param UploadedFile[] $files
     * @return QuestionImage[]
     */
    public function storeStemDicomSeries(
        Question $question,
        array $files,
        ?string $altText = null,
        ?string $caption = null,
        ?string $modality = null,
        ?int $startingSortOrder = null,
        array $metadata = []
    ): array {
        return $this->storeStemMediaBatch(
            $question,
            $files,
            $altText,
            $caption,
            $modality,
            true,
            $startingSortOrder,
            array_merge($metadata, [
                'series_upload' => true,
            ])
        );
    }

    /**
     * Re-sanitiza medios existentes que fueron almacenados antes de activar
     * la privacidad obligatoria. Conserva el mismo registro y group_key, pero
     * reemplaza físicamente el archivo por una copia sanitizada.
     *
     * @param iterable<QuestionImage> $mediaItems
     */
    public function resanitizeExistingMedia(iterable $mediaItems): int
    {
        $items = collect($mediaItems)->values();

        if ($items->isEmpty()) {
            return 0;
        }

        $questionIds = $items->pluck('question_id')->unique();

        if ($questionIds->count() !== 1) {
            throw new RuntimeException(
                'La re-sanitización por lote solo admite medios de una misma pregunta.'
            );
        }

        $uploadedFiles = [];
        $sanitizedResults = [];
        $prepared = [];

        try {
            foreach ($items as $media) {
                $absolute = Storage::disk($media->disk)->path($media->path);

                if (!is_file($absolute)) {
                    throw new RuntimeException(
                        "No existe el archivo físico del medio #{$media->id}."
                    );
                }

                $extension = $media->extension
                    ?: strtolower(pathinfo($absolute, PATHINFO_EXTENSION))
                    ?: 'bin';

                $uploadedFiles[] = new UploadedFile(
                    $absolute,
                    'legacy-media.' . $extension,
                    $media->mime_type ?: null,
                    null,
                    true
                );
            }

            $allDicom = $items->every(
                fn (QuestionImage $media) => $media->media_type === 'dicom'
            );

            if ($allDicom && $items->count() > 1) {
                $sanitizedResults = $this->sanitizer
                    ->sanitizeDicomSeries($uploadedFiles);
            } else {
                foreach ($items as $index => $media) {
                    $mediaType = $media->media_type ?: 'image';
                    $sanitizedResults[$index] = $this->sanitizer->sanitizeOne(
                        $uploadedFiles[$index],
                        $mediaType
                    );
                }
            }

            if (count($sanitizedResults) !== $items->count()) {
                throw new RuntimeException(
                    'La re-sanitización produjo una cantidad inconsistente de archivos.'
                );
            }

            foreach ($items as $index => $media) {
                $prepared[$index] = $this->prepareExistingReplacement(
                    $media,
                    $sanitizedResults[$index]
                );
            }

            DB::transaction(function () use ($items, $prepared): void {
                foreach ($items as $index => $media) {
                    $media->update($prepared[$index]['attributes']);
                }
            });

            foreach ($prepared as $replacement) {
                $oldDisk = $replacement['old_disk'];
                $oldPath = $replacement['old_path'];
                $oldPreviewDisk = $replacement['old_preview_disk'];
                $oldPreviewPath = $replacement['old_preview_path'];

                if ($oldDisk && $oldPath) {
                    Storage::disk($oldDisk)->delete($oldPath);
                }

                if ($oldPreviewDisk && $oldPreviewPath) {
                    Storage::disk($oldPreviewDisk)->delete($oldPreviewPath);
                }
            }

            return $items->count();
        } catch (Throwable $e) {
            foreach ($prepared as $replacement) {
                if (!empty($replacement['new_disk']) && !empty($replacement['new_path'])) {
                    Storage::disk($replacement['new_disk'])
                        ->delete($replacement['new_path']);
                }

                if (!empty($replacement['new_preview_disk']) && !empty($replacement['new_preview_path'])) {
                    Storage::disk($replacement['new_preview_disk'])
                        ->delete($replacement['new_preview_path']);
                }
            }

            throw $e;
        } finally {
            foreach ($sanitizedResults as $sanitized) {
                $this->cleanupTemporarySanitizedResult($sanitized);
            }
        }
    }

    private function prepareExistingReplacement(
        QuestionImage $media,
        array $sanitized
    ): array {
        $disk = (string) config('medical_imaging.disk', 'local');
        $sourcePath = (string) ($sanitized['path'] ?? '');

        if ($sourcePath === '' || !is_file($sourcePath)) {
            throw new RuntimeException(
                "No existe la salida sanitizada para el medio #{$media->id}."
            );
        }

        $extension = preg_replace(
            '/[^a-z0-9.]+/i',
            '',
            (string) ($sanitized['extension'] ?? 'bin')
        ) ?: 'bin';

        $directory = "questions/{$media->question_id}/medical-media";
        $newPath = $this->putLocalFile(
            $disk,
            $directory . '/' . Str::uuid()->toString() . '.' . $extension,
            $sourcePath
        );

        $newPreviewDisk = null;
        $newPreviewPath = null;

        try {
            $temporaryPreview = $sanitized['preview_path'] ?? null;

            if ($temporaryPreview && is_file($temporaryPreview)) {
                $previewExtension = preg_replace(
                    '/[^a-z0-9.]+/i',
                    '',
                    (string) ($sanitized['preview_extension'] ?? 'bin')
                ) ?: 'bin';

                $newPreviewDisk = $disk;
                $newPreviewPath = $this->putLocalFile(
                    $disk,
                    $directory
                        . '/previews/'
                        . Str::uuid()->toString()
                        . '.'
                        . $previewExtension,
                    $temporaryPreview
                );
            }

            $privacyMetadata = is_array($sanitized['metadata'] ?? null)
                ? $sanitized['metadata']
                : [];

            $sha256 = hash_file('sha256', $sourcePath);

            if ($sha256 === false) {
                throw new RuntimeException(
                    "No fue posible calcular SHA-256 del medio #{$media->id}."
                );
            }

            $attributes = [
                'disk' => $disk,
                'path' => $newPath,
                'preview_disk' => $newPreviewDisk,
                'preview_path' => $newPreviewPath,
                'original_name' => null,
                'mime_type' => (string) ($sanitized['mime_type'] ?? 'application/octet-stream'),
                'extension' => $extension,
                'size_bytes' => (int) filesize($sourcePath),
                'frame_count' => $privacyMetadata['frame_count'] ?? null,
                'study_instance_uid' => $privacyMetadata['study_instance_uid'] ?? null,
                'series_instance_uid' => $privacyMetadata['series_instance_uid'] ?? null,
                'sop_instance_uid' => $privacyMetadata['sop_instance_uid'] ?? null,
                'modality' => $this->normalizeModality(
                    $privacyMetadata['modality'] ?? $media->modality
                ),
                'is_anonymized' => true,
                'alt_text' => $this->sanitizer->sanitizeFreeText($media->alt_text),
                'caption' => $this->sanitizer->sanitizeFreeText($media->caption),
                'sha256' => $sha256,
                'metadata' => array_merge(
                    [
                        'privacy_enforced' => true,
                        'raw_upload_persisted' => false,
                        'stored_original_filename' => false,
                        'resanitized_existing_media' => true,
                    ],
                    $privacyMetadata
                ),
            ];

            return [
                'attributes' => $attributes,
                'old_disk' => $media->disk,
                'old_path' => $media->path,
                'old_preview_disk' => $media->preview_disk,
                'old_preview_path' => $media->preview_path,
                'new_disk' => $disk,
                'new_path' => $newPath,
                'new_preview_disk' => $newPreviewDisk,
                'new_preview_path' => $newPreviewPath,
            ];
        } catch (Throwable $e) {
            Storage::disk($disk)->delete($newPath);

            if ($newPreviewDisk && $newPreviewPath) {
                Storage::disk($newPreviewDisk)->delete($newPreviewPath);
            }

            throw $e;
        }
    }

    public function delete(QuestionImage $image): void
    {
        $disk = $image->disk;
        $path = $image->path;
        $previewDisk = $image->preview_disk;
        $previewPath = $image->preview_path;

        DB::transaction(function () use ($image): void {
            $image->delete();
        });

        Storage::disk($disk)->delete($path);

        if ($previewDisk && $previewPath) {
            Storage::disk($previewDisk)->delete($previewPath);
        }
    }

    /**
     * Limpia exclusivamente archivos físicos. Útil cuando una transacción
     * exterior hace rollback de los registros Eloquent.
     *
     * @param iterable<QuestionImage> $mediaItems
     */
    public function cleanupPhysicalFiles(iterable $mediaItems): void
    {
        foreach ($mediaItems as $media) {
            if ($media->disk && $media->path) {
                Storage::disk($media->disk)->delete($media->path);
            }

            if ($media->preview_disk && $media->preview_path) {
                Storage::disk($media->preview_disk)
                    ->delete($media->preview_path);
            }
        }
    }

    /**
     * @return array{media_type:string, extension:string, mime_type:string, size_bytes:int}
     */
    private function classifyAndValidate(UploadedFile $file): array
    {
        if (!$file->isValid()) {
            throw new RuntimeException('El archivo recibido no es válido.');
        }

        $size = $file->getSize();
        $maxBytes = max(
            1,
            (int) config('medical_imaging.max_file_mb', 256)
        ) * 1024 * 1024;

        if ($size === false || $size <= 0) {
            throw new RuntimeException('El archivo está vacío o no puede leerse.');
        }

        if ($size > $maxBytes) {
            throw new RuntimeException(
                'El archivo supera el máximo configurado de '
                . config('medical_imaging.max_file_mb', 256)
                . ' MB.'
            );
        }

        $extension = $this->normalizedExtension(
            $file->getClientOriginalName()
        );

        $mime = strtolower((string) (
            $file->getMimeType()
            ?: 'application/octet-stream'
        ));

        if ($this->looksLikeDicom($file, $extension, $mime)) {
            return [
                'media_type' => 'dicom',
                'extension' => $extension ?: 'dcm',
                'mime_type' => 'application/dicom',
                'size_bytes' => (int) $size,
            ];
        }

        if ($this->looksLikeNifti($file, $extension)) {
            return [
                'media_type' => 'nifti',
                'extension' => $extension,
                'mime_type' => $extension === 'nii.gz'
                    ? 'application/gzip'
                    : 'application/octet-stream',
                'size_bytes' => (int) $size,
            ];
        }

        if (in_array($extension, self::RASTER_EXTENSIONS, true)) {
            if (!str_starts_with($mime, 'image/')) {
                throw new RuntimeException(
                    'El archivo no tiene una firma MIME de imagen válida.'
                );
            }

            return [
                'media_type' => 'image',
                'extension' => $extension,
                'mime_type' => $mime,
                'size_bytes' => (int) $size,
            ];
        }

        if (in_array($extension, self::VIDEO_EXTENSIONS, true)) {
            if (
                !str_starts_with($mime, 'video/')
                && !in_array($mime, [
                    'application/octet-stream',
                    'application/x-matroska',
                ], true)
            ) {
                throw new RuntimeException(
                    'El archivo no tiene una firma MIME de video reconocible.'
                );
            }

            return [
                'media_type' => 'video',
                'extension' => $extension,
                'mime_type' => $mime,
                'size_bytes' => (int) $size,
            ];
        }

        throw new RuntimeException(
            'Formato no admitido. Se permiten imágenes clínicas, DICOM, NIfTI y video médico compatible.'
        );
    }

    private function storeSanitizedOne(
        Question $question,
        string $mediaType,
        array $sanitized,
        ?string $altText,
        ?string $caption,
        ?string $modality,
        string $groupKey,
        int $sortOrder,
        array $metadata
    ): QuestionImage {
        $disk = (string) config('medical_imaging.disk', 'local');
        $sourcePath = (string) ($sanitized['path'] ?? '');

        if ($sourcePath === '' || !is_file($sourcePath)) {
            throw new RuntimeException(
                'La salida sanitizada no existe o no puede leerse.'
            );
        }

        $sha256 = hash_file('sha256', $sourcePath);

        if ($sha256 === false) {
            throw new RuntimeException(
                'No fue posible calcular SHA-256 del archivo sanitizado.'
            );
        }

        $duplicate = $question->images()
            ->where('sha256', $sha256)
            ->first();

        if ($duplicate) {
            return $duplicate;
        }

        $extension = preg_replace(
            '/[^a-z0-9.]+/i',
            '',
            (string) ($sanitized['extension'] ?? 'bin')
        ) ?: 'bin';

        $directory = "questions/{$question->id}/medical-media";
        $filename = Str::uuid()->toString() . '.' . $extension;
        $storedPath = $this->putLocalFile(
            $disk,
            $directory . '/' . $filename,
            $sourcePath
        );

        $previewDisk = null;
        $previewPath = null;

        try {
            $temporaryPreview = $sanitized['preview_path'] ?? null;

            if ($temporaryPreview && is_file($temporaryPreview)) {
                $previewExtension = preg_replace(
                    '/[^a-z0-9.]+/i',
                    '',
                    (string) ($sanitized['preview_extension'] ?? 'bin')
                ) ?: 'bin';

                $previewDisk = $disk;
                $previewPath = $this->putLocalFile(
                    $disk,
                    $directory
                        . '/previews/'
                        . Str::uuid()->toString()
                        . '.'
                        . $previewExtension,
                    $temporaryPreview
                );
            }

            $privacyMetadata = is_array($sanitized['metadata'] ?? null)
                ? $sanitized['metadata']
                : [];

            $safeMetadata = $this->safeMetadata($metadata);

            $detectedModality = $this->normalizeModality(
                $modality
                    ?: ($privacyMetadata['modality'] ?? null)
            );

            return QuestionImage::query()->create([
                'question_id' => $question->id,
                'context' => 'stem',
                'media_type' => $mediaType,
                'modality' => $detectedModality,
                'disk' => $disk,
                'path' => $storedPath,
                'preview_disk' => $previewDisk,
                'preview_path' => $previewPath,

                // Nunca conservar nombres de archivo enviados por el usuario.
                'original_name' => null,

                'mime_type' => (string) ($sanitized['mime_type'] ?? 'application/octet-stream'),
                'extension' => $extension,
                'group_key' => $groupKey,
                'size_bytes' => (int) filesize($sourcePath),
                'frame_count' => $privacyMetadata['frame_count'] ?? null,
                'study_instance_uid' => $privacyMetadata['study_instance_uid'] ?? null,
                'series_instance_uid' => $privacyMetadata['series_instance_uid'] ?? null,
                'sop_instance_uid' => $privacyMetadata['sop_instance_uid'] ?? null,

                // true significa sanitización automática completada y verificada.
                'is_anonymized' => true,

                'alt_text' => $altText,
                'caption' => $caption,
                'sort_order' => $sortOrder,
                'sha256' => $sha256,
                'metadata' => array_merge(
                    [
                        'privacy_enforced' => true,
                        'raw_upload_persisted' => false,
                        'stored_original_filename' => false,
                    ],
                    $privacyMetadata,
                    $safeMetadata
                ),
            ]);
        } catch (Throwable $e) {
            Storage::disk($disk)->delete($storedPath);

            if ($previewDisk && $previewPath) {
                Storage::disk($previewDisk)->delete($previewPath);
            }

            throw $e;
        }
    }

    private function putLocalFile(
        string $disk,
        string $destination,
        string $source
    ): string {
        $stream = fopen($source, 'rb');

        if ($stream === false) {
            throw new RuntimeException(
                'No fue posible abrir el archivo sanitizado para almacenamiento.'
            );
        }

        try {
            if (!Storage::disk($disk)->put($destination, $stream)) {
                throw new RuntimeException(
                    'No fue posible almacenar el medio sanitizado.'
                );
            }
        } finally {
            fclose($stream);
        }

        return $destination;
    }

    private function cleanupTemporarySanitizedResult(array $sanitized): void
    {
        foreach (['path', 'preview_path'] as $key) {
            $path = $sanitized[$key] ?? null;

            if (is_string($path) && $path !== '' && is_file($path)) {
                @unlink($path);
            }
        }
    }

    /**
     * Solo conserva metadatos internos controlados por la aplicación.
     * Nunca se acepta un array arbitrario como metadato persistente.
     */
    private function safeMetadata(array $metadata): array
    {
        $safe = [];

        foreach (['source', 'series_upload'] as $key) {
            if (array_key_exists($key, $metadata)) {
                $safe[$key] = $metadata[$key];
            }
        }

        return $safe;
    }

    private function looksLikeDicom(
        UploadedFile $file,
        string $extension,
        string $mime
    ): bool {
        if (in_array($mime, [
            'application/dicom',
            'application/dicom+json',
        ], true)) {
            return true;
        }

        $handle = fopen($file->getRealPath(), 'rb');

        if ($handle !== false) {
            try {
                if (fseek($handle, 128) === 0 && fread($handle, 4) === 'DICM') {
                    return true;
                }
            } finally {
                fclose($handle);
            }
        }

        // Algunos DICOM legítimos carecen de preámbulo DICM. La extensión se
        // permite como candidato, pero pydicom validará el contenido después.
        return in_array($extension, self::DICOM_EXTENSIONS, true);
    }

    private function looksLikeNifti(
        UploadedFile $file,
        string $extension
    ): bool {
        if (!in_array($extension, self::NIFTI_EXTENSIONS, true)) {
            return false;
        }

        $path = $file->getRealPath();

        if ($extension === 'nii.gz') {
            $gz = @gzopen($path, 'rb');

            if ($gz === false) {
                return false;
            }

            try {
                $header = gzread($gz, 4);
            } finally {
                gzclose($gz);
            }
        } else {
            $handle = fopen($path, 'rb');

            if ($handle === false) {
                return false;
            }

            try {
                $header = fread($handle, 4);
            } finally {
                fclose($handle);
            }
        }

        if (strlen($header) !== 4) {
            return false;
        }

        $little = unpack('V', $header)[1] ?? 0;
        $big = unpack('N', $header)[1] ?? 0;

        return in_array(348, [$little, $big], true)
            || in_array(540, [$little, $big], true);
    }

    private function normalizedExtension(string $name): string
    {
        $lower = strtolower(trim($name));

        if (str_ends_with($lower, '.nii.gz')) {
            return 'nii.gz';
        }

        return strtolower(pathinfo($lower, PATHINFO_EXTENSION));
    }

    private function normalizeModality(?string $modality): ?string
    {
        $value = strtoupper(trim((string) $modality));

        if ($value === '' || $value === 'AUTO') {
            return null;
        }

        $allowed = [
            'CT', 'MR', 'US', 'CR', 'DX', 'MG', 'NM', 'PT',
            'XA', 'RF', 'OT', 'OCT', 'XC', 'IO', 'ES', 'ECG',
        ];

        return in_array($value, $allowed, true)
            ? $value
            : 'OT';
    }
}
