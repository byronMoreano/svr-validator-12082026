<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Almacenamiento privado
    |--------------------------------------------------------------------------
    |
    | Los medios médicos sanitizados deben permanecer fuera de public/.
    | El acceso se realiza únicamente mediante rutas Laravel autorizadas.
    |
    */
    'disk' => env('MEDICAL_IMAGING_DISK', 'local'),

    /* Máximo por archivo, en MB. */
    'max_file_mb' => (int) env('MEDICAL_IMAGING_MAX_FILE_MB', 256),

    /*
    |--------------------------------------------------------------------------
    | Privacidad automática obligatoria
    |--------------------------------------------------------------------------
    |
    | No se confía en una declaración del usuario. Todo archivo se reconstruye
    | o anonimiza ANTES de almacenarse. El archivo bruto nunca se persiste en
    | el disco configurado para el banco de preguntas.
    |
    | DICOM con BurnedInAnnotation=YES se rechaza porque el PHI incrustado en
    | píxeles no puede eliminarse de forma fiable solo manipulando metadatos.
    |
    */
    'reject_dicom_burned_in_annotation' => (bool) env(
        'MEDICAL_IMAGING_REJECT_BURNED_IN',
        true
    ),

    'reject_recognizable_visual_features' => (bool) env(
        'MEDICAL_IMAGING_REJECT_RECOGNIZABLE_VISUAL_FEATURES',
        true
    ),

    /*
    |--------------------------------------------------------------------------
    | Python para DICOM/NIfTI
    |--------------------------------------------------------------------------
    |
    | Los scripts incluidos usan pydicom y nibabel. En Windows normalmente
    | PYTHON_BINARY=python es suficiente si Python está en PATH.
    |
    */
    'python_binary' => env('PYTHON_BINARY', 'python'),

    'python_timeout_seconds' => (int) env(
        'MEDICAL_IMAGING_PYTHON_TIMEOUT_SECONDS',
        300
    ),

    'dicom_anonymizer_script' => base_path(
        'scripts/medical-imaging/anonymize_dicom.py'
    ),

    'nifti_anonymizer_script' => base_path(
        'scripts/medical-imaging/anonymize_nifti.py'
    ),

    /*
    |--------------------------------------------------------------------------
    | FFmpeg
    |--------------------------------------------------------------------------
    |
    | Todos los videos se procesan, incluso MP4/WEBM. Se elimina audio,
    | capítulos, subtítulos y metadatos. Se conserva una copia maestra del
    | stream de video sin recomprimir y se genera un preview MP4 web.
    |
    | En Windows puede ser, por ejemplo:
    | C:\\ffmpeg\\bin\\ffmpeg.exe
    |
    */
    'ffmpeg_binary' => env('FFMPEG_BINARY', 'ffmpeg'),

    'ffmpeg_timeout_seconds' => (int) env(
        'FFMPEG_TIMEOUT_SECONDS',
        300
    ),

    /*
    | Cornerstone3D se carga desde CDN en el visor entregado. Mantener la
    | versión fijada evita cambios inesperados.
    */
    'cornerstone_version' => env('CORNERSTONE_VERSION', '5.8.2'),
];
