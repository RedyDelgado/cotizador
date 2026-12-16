<?php

return [
    // Suscripción: precio y duración de cada pago
    'price' => (float) env('PANEL_PRICE', 5.00),
    'days' => (int) env('PANEL_DAYS', 15),
    'currency' => env('PANEL_CURRENCY', 'S/'),
    'expiring_days' => 3, // "por vencer" y aviso previo

    // Telegram (BotFather): token y nombre de usuario del bot (sin @)
    'telegram' => [
        'token' => env('TELEGRAM_BOT_TOKEN'),
        'username' => env('TELEGRAM_BOT_USERNAME'),
        'api' => env('TELEGRAM_API_URL', 'https://api.telegram.org'),
    ],

    // App móvil: ingreso con un código por correo (vence en minutos) o con Google (IDs de cliente OAuth, separados por coma:
    // el «Web» que usa la app como serverClientId y, si los tienes, los de Android e iOS).
    'app' => [
        'code_minutes' => 10,
        // APK que se ofrece en /app (en el VPS va en el volumen de datos: docker cp NEOESTADO.apk neoestado-panel:/data/)
        'apk_path' => env('APP_APK_PATH', storage_path('app/NEOESTADO.apk')),
        'google_client_ids' => array_values(array_filter(array_map('trim', explode(',', (string) env('GOOGLE_CLIENT_IDS', ''))))),
        // Cuenta para los revisores de Google Play: ese correo entra con un código fijo de 6 dígitos (sin correo).
        // Vacío = apagado.
        'review' => [
            'email' => env('APP_REVIEW_EMAIL'),
            'code' => env('APP_REVIEW_CODE'),
        ],
    ],

    // Bot: la descarga compartida que sube el recolector (PC en el Perú) y lee el bot del VPS.
    'bot' => [
        'snapshot_path' => env('BOT_SNAPSHOT_PATH', storage_path('app/bot-descarga.json.gz')),
        'snapshot_max_mb' => 60,
    ],

    // Avisos push (Firebase Cloud Messaging): ruta al JSON de la cuenta de servicio; sin él no se envían.
    'fcm' => [
        'credentials' => env('FCM_CREDENTIALS'),
    ],

    // Lo que puede seguir cada suscriptor (para que el bot no se sobrecargue). El administrador puede marcar a
    // alguien como «sin límites».
    'limits' => [
        'keywords' => 8,
        'regions' => 3,
        'entities' => 5,
        'job_keywords' => 8,
        'job_regions' => 3,
    ],

    'payment_methods' => ['yape' => 'Yape', 'plin' => 'Plin', 'transferencia' => 'Transferencia', 'efectivo' => 'Efectivo', 'otro' => 'Otro'],
];
