<?php

return [
    // Tamaño máximo de cada archivo subido, en KB (5 MB).
    'max_upload_kb' => (int) env('ZIP_MAX_UPLOAD_KB', 5120),

    // Extensiones permitidas al subir (se comprueba también el tipo MIME real).
    'extensiones' => ['txt', 'csv', 'pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'docx', 'xlsx'],

    // Límite de tamaño total de los archivos que entran en un ZIP, en MB.
    'max_total_mb' => (int) env('ZIP_MAX_TOTAL_MB', 50),

    // Número máximo de archivos por ZIP.
    'max_archivos' => (int) env('ZIP_MAX_ARCHIVOS', 200),

    // A partir de este tamaño (MB) la descarga directa se envía a la cola automáticamente.
    'umbral_cola_mb' => (int) env('ZIP_UMBRAL_COLA_MB', 20),

    // Horas que se guardan los ZIP generados antes de borrarlos (comando zips:limpiar).
    'horas_retencion' => (int) env('ZIP_HORAS_RETENCION', 24),
];
