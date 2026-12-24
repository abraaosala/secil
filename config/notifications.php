<?php

declare(strict_types=1);

return [
    // Canal por omissão quando o pedido não especifica um canal.
    'canal_padrao' => env('NOTIFICATION_CANAL_PADRAO', 'whatsapp'),

    // Quando true, todos os canais operam em modo simulação (regista em notification_logs).
    'modo_simulacao' => env('NOTIFICATION_MODO_SIMULACAO', true),

    'whatsapp' => [
        'api_url' => env('ZAPI_API_URL', ''),
        'instance_id' => env('ZAPI_INSTANCE_ID', ''),
        'instance_token' => env('ZAPI_INSTANCE_TOKEN', ''),
        'timeout_segundos' => (int) env('ZAPI_TIMEOUT', 10),
    ],

    'sms' => [
        'api_url' => env('SMS_API_URL', ''),
        'api_key' => env('SMS_API_KEY', ''),
        'remetente' => env('SMS_REMETENTE', 'SECIL'),
        'timeout_segundos' => (int) env('SMS_TIMEOUT', 10),
    ],

    'email' => [
        'smtp_host' => env('MAIL_HOST', ''),
        'smtp_port' => (int) env('MAIL_PORT', 587),
        'smtp_encryption' => env('MAIL_ENCRYPTION', 'tls'),
        'smtp_user' => env('MAIL_USERNAME', ''),
        'smtp_password' => env('MAIL_PASSWORD', ''),
        'from_endereco' => env('MAIL_FROM_ADDRESS', 'no-reply@secilmaritima.ao'),
        'from_nome' => env('MAIL_FROM_NAME', 'Secil Marítima'),
    ],

    'job' => [
        'tentativas_maximas' => (int) env('NOTIFICATION_MAX_TENTATIVAS', 3),
        'backoff_segundos' => (int) env('NOTIFICATION_BACKOFF_SEGUNDOS', 30),
    ],
];
