<?php

declare(strict_types=1);

return [
    // 'unsafe-inline' é necessário para scripts Alpine inline nas views Blade;
    // 'unsafe-eval' é exigido pelo build padrão do Alpine 3 (compilação de expressões x-data/x-show).
    // Para remover ambos, migrar para `alpinejs/csp` + Alpine.data() e mover scripts inline para assets.
    // CDNs externos: html5-qrcode (terminal) e qrcodejs (passagens).
    'csp' => "default-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'; object-src 'none'; script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com data:; img-src 'self' data: blob:; connect-src 'self';",
    'hsts_max_age' => 31536000,
];
