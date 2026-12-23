<?php

declare(strict_types=1);

return [
    // Segredo partilhado com a INAMAR para assinatura HMAC-SHA256 dos relatórios de bordo.
    'assinatura_secret' => env('INAMAR_ASSINATURA_SECRET', 'secil-inamar-dev-secret-2026'),
    // Endpoint real da INAMAR; quando vazio usa o adaptador de simulação (desenvolvimento).
    'api_url' => env('INAMAR_API_URL', ''),
    'api_token' => env('INAMAR_API_TOKEN', ''),
    'timeout_segundos' => (int) env('INAMAR_TIMEOUT', 5),
    // Idade mínima de um relatório pendente antes do job tentar enviá-lo.
    'intervalo_envio_minutos' => (int) env('INAMAR_INTERVALO_ENVIO_MINUTOS', 5),
    // Tempo máximo sem resposta da INAMAR antes de abrir alerta.
    'limite_resposta_minutos' => (int) env('INAMAR_LIMITE_RESPOSTA_MINUTOS', 30),
];
