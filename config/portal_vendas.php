<?php

declare(strict_types=1);

return [
    // Segredo partilhado com o portal de vendas para HMAC-SHA256 do corpo do payload.
    'hmac_secret' => env('PORTAL_VENDAS_HMAC_SECRET', 'secil-portal-dev-secret-2026'),

    // Token Bearer alternativo (aceite se o header X-Portal-Signature não estiver presente).
    'bearer_token' => env('PORTAL_VENDAS_BEARER_TOKEN', ''),

    'timeout_segundos' => (int) env('PORTAL_VENDAS_TIMEOUT', 10),
];
