<?php

return [
    // Dominio institucional permitido para crear cuentas (RN-14). Se configura en el .env
    'dominio' => env('UNIVERSIDAD_DOMINIO', '@unicah.edu'),

    // Códigos de verificación (sección 7 del análisis)
    'codigo_expira_minutos' => 15,
    'codigo_reenvio_segundos' => 60,
    'codigo_max_intentos' => 5,
    'registro_token_minutos' => 30,

    // Cada cuánto debe confirmar su correo una cuenta (meses desde la última confirmación)
    'vigencia_correo_meses' => 12,

    // Aplicación Android: versión publicada en public/descargas/magnus-academy.apk
    'apk_version' => '1.1.0',
    'apk_ruta' => public_path('descargas/magnus-academy.apk'),

    // Carpeta con los manuales en PDF (manual-estudiante.pdf, manual-tutor.pdf, ...)
    'manuales_ruta' => public_path('manuales'),

    // Enlace del video tutorial (YouTube u otro, en formato para incrustar). Vacío = "Video en preparación".
    'video_tutorial_url' => env('VIDEO_TUTORIAL_URL', ''),
];
