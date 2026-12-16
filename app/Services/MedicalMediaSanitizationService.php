<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

class MedicalMediaSanitizationService
{
    /**
     * Sanitiza automáticamente un archivo médico antes de persistirlo.
     *
     * Nunca devuelve el archivo original para almacenamiento. El resultado
     * siempre es una copia reconstruida/sanitizada en un archivo temporal.
     *
     * @return array{
     *   path:string,
     *   extension:string,
     *   mime_type:string,
     *   preview_path:?string,
     *   preview_extension:?string,
     *   preview_mime_type:?string,
     *   metadata:array<string,mixed>
     * }
     */
    public function sanitizeOne(
        UploadedFile $file,
        string $mediaType
    ): array {
        return match ($mediaType) {
            'image' => $this->sanitizeRaster($file),
            'video' => $this->sanitizeVideo($file),
            'nifti' => $this->sanitizeNifti($file),
            'dicom' => $this->sanitizeDicomFiles([$file])[0],
            default => throw new RuntimeException(
                "Tipo de medio no soportado para sanitización: {$mediaType}."
            ),
        };
    }

    /**
     * Sanitiza una serie DICOM completa manteniendo un mapeo coherente de UIDs.
     *
     * @param UploadedFile[] $files
     * @return array<int,array<string,mixed>>
     */
    public function sanitizeDicomSeries(array $files): array
    {
        return $this->sanitizeDicomFiles($files);
    }

    /**
     * Sanitiza texto libre asociado al medio.
     *
     * No intenta inferir nombres propios. Sí elimina patrones estructurados
     * frecuentes de identificación: correos, teléfonos, URLs, números largos,
     * fechas e identificadores rotulados.
     */
    public function sanitizeFreeText(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $text = trim($value);

        if ($text === '') {
            return null;
        }

        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', ' ', $text)
            ?? $text;

        $patterns = [
            '/\b[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}\b/iu',
            '/\bhttps?:\/\/\S+\b/iu',
            '/\b(?:www\.)\S+\b/iu',
            '/\b(?:\+?\d[\d\s().-]{6,}\d)\b/u',
            '/\b\d{7,}\b/u',
            '/\b\d{1,2}[\/.-]\d{1,2}[\/.-](?:\d{2}|\d{4})\b/u',
            '/\b(?:c[eé]dula|dni|pasaporte|patient\s*id|paciente\s*id|historia\s*cl[ií]nica|hc|n[uú]mero\s*de\s*historia)\s*[:#-]?\s*[A-Z0-9.-]+\b/iu',
        ];

        foreach ($patterns as $pattern) {
            $text = preg_replace($pattern, '[REDACTADO]', $text) ?? $text;
        }

        $text = preg_replace('/\s{2,}/u', ' ', $text) ?? $text;

        return mb_substr(trim($text), 0, 2000);
    }

    /**
     * Elimina metadatos de imágenes raster reconstruyendo el contenido.
     * JPEG/BMP se convierten a PNG para evitar una segunda compresión con pérdida.
     * TIFF se mantiene como TIFF sanitizado y además genera preview PNG.
     */
    private function sanitizeRaster(UploadedFile $file): array
    {
        $extension = $this->normalizedExtension($file->getClientOriginalName());

        if (class_exists('Imagick')) {
            return $this->sanitizeRasterWithImagick($file, $extension);
        }

        if (!in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'bmp'], true)) {
            throw new RuntimeException(
                'Imagick es obligatorio para sanitizar de forma segura TIFF/GIF y formatos raster avanzados.'
            );
        }

        $raw = file_get_contents($file->getRealPath());

        if ($raw === false) {
            throw new RuntimeException('No fue posible leer la imagen para sanitizarla.');
        }

        if (!function_exists('imagecreatefromstring') || !function_exists('imagepng')) {
            throw new RuntimeException('Se necesita GD con soporte PNG o Imagick para procesar imágenes.');
        }
        $image = @imagecreatefromstring($raw);

        if ($image === false) {
            throw new RuntimeException('El archivo no contiene una imagen raster válida.');
        }

        $output = $this->tempPath('svr_raster_', '.png');

        try {
            if (!imagepng($image, $output, 6)) {
                throw new RuntimeException('No fue posible reconstruir la imagen sanitizada.');
            }
        } finally {
            imagedestroy($image);
        }

        return [
            'path' => $output,
            'extension' => 'png',
            'mime_type' => 'image/png',
            'preview_path' => null,
            'preview_extension' => null,
            'preview_mime_type' => null,
            'metadata' => [
                'sanitization' => 'automatic_raster_reencode_gd',
                'metadata_stripped' => true,
                'original_filename_stored' => false,
                'pixel_phi_status' => 'unknown_no_ocr_performed',
            ],
        ];
    }

    private function sanitizeRasterWithImagick(
        UploadedFile $file,
        string $extension
    ): array {
        $imagick = new \Imagick();
        $imagick->readImage($file->getRealPath());

        if ($imagick->getNumberImages() < 1) {
            $imagick->clear();
            $imagick->destroy();

            throw new RuntimeException('La imagen no contiene cuadros válidos.');
        }

        $isTiff = in_array($extension, ['tif', 'tiff'], true);
        $isGif = $extension === 'gif';
        $isWebp = $extension === 'webp';

        $outputExtension = match (true) {
            $isTiff => 'tiff',
            $isGif => 'gif',
            $isWebp => 'webp',
            default => 'png',
        };

        $outputMime = match ($outputExtension) {
            'tiff' => 'image/tiff',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            default => 'image/png',
        };

        $output = $this->tempPath('svr_raster_', '.' . $outputExtension);
        $preview = null;

        try {
            $frames = $imagick->coalesceImages();

            foreach ($frames as $frame) {
                $frame->stripImage();
                $frame->setImagePage(0, 0, 0, 0);
                $frame->setImageProperty('comment', '');
                $frame->setImageProperty('label', '');
                $frame->setImageProperty('Software', '');

                foreach ($frame->getImageProfiles('*', false) as $profile) {
                    $frame->profileImage($profile, null);
                }

                if ($outputExtension === 'png') {
                    $frame->setImageFormat('png');
                } elseif ($outputExtension === 'webp') {
                    $frame->setImageFormat('webp');
                    $frame->setOption('webp:lossless', 'true');
                } elseif ($outputExtension === 'gif') {
                    $frame->setImageFormat('gif');
                } else {
                    $frame->setImageFormat('tiff');
                    $frame->setImageCompression(\Imagick::COMPRESSION_LZW);
                }
            }

            if (!$frames->writeImages($output, true)) {
                throw new RuntimeException('No fue posible escribir la imagen sanitizada.');
            }

            if ($isTiff) {
                $preview = $this->tempPath('svr_preview_', '.png');
                $first = clone $frames->getImage();
                $first->setImageFormat('png');
                $first->stripImage();

                if (!$first->writeImage($preview)) {
                    $first->clear();
                    $first->destroy();
                    throw new RuntimeException('No fue posible crear el preview PNG del TIFF.');
                }

                $first->clear();
                $first->destroy();
            }

            $frames->clear();
            $frames->destroy();
        } catch (Throwable $e) {
            @unlink($output);

            if ($preview) {
                @unlink($preview);
            }

            throw $e;
        } finally {
            $imagick->clear();
            $imagick->destroy();
        }

        return [
            'path' => $output,
            'extension' => $outputExtension,
            'mime_type' => $outputMime,
            'preview_path' => $preview,
            'preview_extension' => $preview ? 'png' : null,
            'preview_mime_type' => $preview ? 'image/png' : null,
            'metadata' => [
                'sanitization' => 'automatic_raster_reencode_imagick',
                'metadata_stripped' => true,
                'profiles_stripped' => true,
                'original_filename_stored' => false,
                'pixel_phi_status' => 'unknown_no_ocr_performed',
            ],
        ];
    }

    /**
     * Video: se almacena una copia de archivo sanitizada sin audio/metadatos
     * y se genera MP4 web. La copia maestra usa Matroska con stream de video
     * copiado para evitar recomprimir el contenido diagnóstico.
     */
    private function sanitizeVideo(UploadedFile $file): array
    {
        $ffmpeg = (string) config('medical_imaging.ffmpeg_binary', 'ffmpeg');

        $master = $this->tempPath('svr_video_master_', '.mkv');
        $preview = $this->tempPath('svr_video_preview_', '.mp4');

        try {
            $copy = new Process([
                $ffmpeg,
                '-y',
                '-i', $file->getRealPath(),
                '-map', '0:v:0',
                '-map_metadata', '-1',
                '-map_chapters', '-1',
                '-an',
                '-sn',
                '-dn',
                '-c:v', 'copy',
                $master,
            ]);

            $copy->setTimeout((int) config('medical_imaging.ffmpeg_timeout_seconds', 300));
            $copy->run();

            if (!$copy->isSuccessful() || !is_file($master) || filesize($master) < 1) {
                throw new RuntimeException(
                    'FFmpeg no pudo generar la copia maestra sanitizada: '
                    . trim($copy->getErrorOutput())
                );
            }

            $web = new Process([
                $ffmpeg,
                '-y',
                '-i', $master,
                '-map', '0:v:0',
                '-map_metadata', '-1',
                '-map_chapters', '-1',
                '-an',
                '-sn',
                '-dn',
                '-c:v', 'libx264',
                '-crf', '18',
                '-preset', 'medium',
                '-pix_fmt', 'yuv420p',
                '-movflags', '+faststart',
                $preview,
            ]);

            $web->setTimeout((int) config('medical_imaging.ffmpeg_timeout_seconds', 300));
            $web->run();

            if (!$web->isSuccessful() || !is_file($preview) || filesize($preview) < 1) {
                throw new RuntimeException(
                    'FFmpeg no pudo generar la vista web MP4: '
                    . trim($web->getErrorOutput())
                );
            }
        } catch (Throwable $e) {
            @unlink($master);
            @unlink($preview);
            throw $e;
        }

        return [
            'path' => $master,
            'extension' => 'mkv',
            'mime_type' => 'video/x-matroska',
            'preview_path' => $preview,
            'preview_extension' => 'mp4',
            'preview_mime_type' => 'video/mp4',
            'metadata' => [
                'sanitization' => 'automatic_ffmpeg_strip_metadata_audio',
                'metadata_stripped' => true,
                'audio_removed' => true,
                'chapters_removed' => true,
                'subtitles_removed' => true,
                'original_filename_stored' => false,
                'pixel_phi_status' => 'unknown_no_ocr_performed',
            ],
        ];
    }

    /**
     * NIfTI: nibabel reescribe el archivo eliminando extensiones y campos de
     * texto libre del encabezado. El volumen se conserva.
     */
    private function sanitizeNifti(UploadedFile $file): array
    {
        $python = (string) config('medical_imaging.python_binary', 'python');
        $script = (string) config(
            'medical_imaging.nifti_anonymizer_script',
            base_path('scripts/medical-imaging/anonymize_nifti.py')
        );

        if (!is_file($script)) {
            throw new RuntimeException(
                "No existe el anonimizador NIfTI configurado: {$script}."
            );
        }

        $output = $this->tempPath('svr_nifti_', '.nii.gz');
        $report = $this->tempPath('svr_nifti_report_', '.json');

        $process = new Process([
            $python,
            $script,
            '--input', $file->getRealPath(),
            '--output', $output,
            '--report', $report,
        ]);

        $process->setTimeout((int) config('medical_imaging.python_timeout_seconds', 300));
        $process->run();

        if (!$process->isSuccessful() || !is_file($output)) {
            @unlink($output);
            @unlink($report);

            throw new RuntimeException(
                'No fue posible anonimizar NIfTI. Verifique Python y nibabel. '
                . trim($process->getErrorOutput())
            );
        }

        $metadata = $this->readJsonReport($report);
        @unlink($report);

        return [
            'path' => $output,
            'extension' => 'nii.gz',
            'mime_type' => 'application/gzip',
            'preview_path' => null,
            'preview_extension' => null,
            'preview_mime_type' => null,
            'metadata' => array_merge([
                'sanitization' => 'automatic_nifti_rewrite_nibabel',
                'metadata_stripped' => true,
                'extensions_removed' => true,
                'original_filename_stored' => false,
            ], $metadata),
        ];
    }

    /**
     * DICOM: pydicom procesa el conjunto en una sola invocación para que el
     * reemplazo de Study/Series/SOP/FrameOfReference UIDs sea coherente.
     *
     * @param UploadedFile[] $files
     * @return array<int,array<string,mixed>>
     */
    private function sanitizeDicomFiles(array $files): array
    {
        if ($files === []) {
            return [];
        }

        $python = (string) config('medical_imaging.python_binary', 'python');
        $script = (string) config(
            'medical_imaging.dicom_anonymizer_script',
            base_path('scripts/medical-imaging/anonymize_dicom.py')
        );

        if (!is_file($script)) {
            throw new RuntimeException(
                "No existe el anonimizador DICOM configurado: {$script}."
            );
        }

        $inputDir = $this->tempDirectory('svr_dicom_in_');
        $outputDir = $this->tempDirectory('svr_dicom_out_');
        $reportPath = $this->tempPath('svr_dicom_report_', '.json');

        $copiedInputs = [];

        try {
            foreach (array_values($files) as $index => $file) {
                if (!$file instanceof UploadedFile || !$file->isValid()) {
                    throw new RuntimeException('La serie contiene un archivo de carga inválido.');
                }

                $target = $inputDir . DIRECTORY_SEPARATOR
                    . sprintf('%06d.dcm', $index + 1);

                if (!copy($file->getRealPath(), $target)) {
                    throw new RuntimeException('No fue posible preparar un DICOM para anonimización.');
                }

                $copiedInputs[] = $target;
            }

            $args = [
                $python,
                $script,
                '--input-dir', $inputDir,
                '--output-dir', $outputDir,
                '--report', $reportPath,
            ];

            if ((bool) config('medical_imaging.reject_dicom_burned_in_annotation', true)) {
                $args[] = '--reject-burned-in';
            }

            if ((bool) config('medical_imaging.reject_recognizable_visual_features', true)) {
                $args[] = '--reject-recognizable-visual-features';
            }

            $process = new Process($args);
            $process->setTimeout((int) config('medical_imaging.python_timeout_seconds', 300));
            $process->run();

            if (!$process->isSuccessful()) {
                throw new RuntimeException(
                    'El DICOM fue rechazado o no pudo anonimizarse automáticamente. '
                    . trim($process->getErrorOutput())
                );
            }

            $report = $this->readJsonReport($reportPath);
            $items = $report['files'] ?? [];

            if (!is_array($items) || count($items) !== count($files)) {
                throw new RuntimeException('El anonimizador DICOM devolvió un reporte inconsistente.');
            }

            $results = [];

            foreach ($items as $item) {
                $outputName = basename((string) ($item['output_file'] ?? ''));
                $outputPath = $outputDir . DIRECTORY_SEPARATOR . $outputName;

                if ($outputName === '' || !is_file($outputPath)) {
                    throw new RuntimeException('Falta un DICOM anonimizado en la salida.');
                }

                $safeCopy = $this->tempPath('svr_dicom_', '.dcm');

                if (!copy($outputPath, $safeCopy)) {
                    @unlink($safeCopy);
                    throw new RuntimeException('No fue posible preparar el DICOM anonimizado para almacenamiento.');
                }

                $results[] = [
                    'path' => $safeCopy,
                    'extension' => 'dcm',
                    'mime_type' => 'application/dicom',
                    'preview_path' => null,
                    'preview_extension' => null,
                    'preview_mime_type' => null,
                    'metadata' => [
                        'sanitization' => 'automatic_dicom_deidentification_pydicom',
                        'metadata_stripped' => true,
                        'private_tags_removed' => true,
                        'uids_regenerated' => true,
                        'dates_times_removed' => true,
                        'free_text_removed' => true,
                        'overlay_groups_removed' => true,
                        'original_filename_stored' => false,
                        'burned_in_annotation' => $item['burned_in_annotation'] ?? 'UNKNOWN',
                        'recognizable_visual_features' => $item['recognizable_visual_features'] ?? 'UNKNOWN',
                        'pixel_phi_status' => $item['pixel_phi_status'] ?? 'unknown',
                        'modality' => $item['modality'] ?? null,
                        'frame_count' => $item['frame_count'] ?? null,
                        'study_instance_uid' => $item['study_instance_uid'] ?? null,
                        'series_instance_uid' => $item['series_instance_uid'] ?? null,
                        'sop_instance_uid' => $item['sop_instance_uid'] ?? null,
                        'removed_element_count' => $item['removed_element_count'] ?? null,
                        'replaced_uid_count' => $item['replaced_uid_count'] ?? null,
                    ],
                ];
            }

            return $results;
        } catch (Throwable $e) {
            if (isset($results) && is_array($results)) {
                foreach ($results as $result) {
                    if (!empty($result['path'])) {
                        @unlink($result['path']);
                    }
                }
            }

            throw $e;
        } finally {
            @unlink($reportPath);
            $this->removeDirectory($inputDir);
            $this->removeDirectory($outputDir);
        }
    }

    private function readJsonReport(string $path): array
    {
        if (!is_file($path)) {
            return [];
        }

        $raw = file_get_contents($path);

        if ($raw === false || trim($raw) === '') {
            return [];
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    private function normalizedExtension(string $name): string
    {
        $lower = strtolower(trim($name));

        if (str_ends_with($lower, '.nii.gz')) {
            return 'nii.gz';
        }

        return strtolower(pathinfo($lower, PATHINFO_EXTENSION));
    }

    private function tempPath(string $prefix, string $suffix): string
    {
        $base = tempnam(sys_get_temp_dir(), $prefix);

        if ($base === false) {
            throw new RuntimeException('No fue posible crear un archivo temporal seguro.');
        }

        @unlink($base);
        $path = $base . $suffix;

        if (@touch($path) === false) {
            throw new RuntimeException('No fue posible preparar el archivo temporal seguro.');
        }

        return $path;
    }

    private function tempDirectory(string $prefix): string
    {
        $path = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . $prefix
            . bin2hex(random_bytes(12));

        if (!mkdir($path, 0700, true) && !is_dir($path)) {
            throw new RuntimeException('No fue posible crear el directorio temporal seguro.');
        }

        return $path;
    }

    private function removeDirectory(string $path): void
    {
        if (!is_dir($path)) {
            return;
        }

        $items = scandir($path);

        if ($items !== false) {
            foreach ($items as $item) {
                if ($item === '.' || $item === '..') {
                    continue;
                }

                $full = $path . DIRECTORY_SEPARATOR . $item;

                if (is_dir($full)) {
                    $this->removeDirectory($full);
                } else {
                    @unlink($full);
                }
            }
        }

        @rmdir($path);
    }
}
