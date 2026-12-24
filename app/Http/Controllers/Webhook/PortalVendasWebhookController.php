<?php

declare(strict_types=1);

namespace App\Http\Controllers\Webhook;

use App\Domain\Integrations\Services\PortalVendasWebhookService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\JsonResponse;

final class PortalVendasWebhookController
{
    public function __construct(
        private readonly PortalVendasWebhookService $service,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $corpoBruto = $request->getContent();
        $payload = json_decode($corpoBruto, true);

        if (! is_array($payload)) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Payload JSON inválido',
            ], 400);
        }

        $headers = [];
        foreach ($request->headers->all() as $nome => $valores) {
            $headers[$nome] = $valores[0] ?? '';
        }

        $resultado = $this->service->processar(
            payload: $payload,
            corpoBruto: $corpoBruto,
            headers: $headers,
            ip: $request->getClientIp(),
        );

        $httpStatus = $resultado['success'] === true ? ($resultado['duplicado'] ? 200 : 201) : 422;
        unset($resultado['duplicado']);

        return new JsonResponse($resultado, $httpStatus);
    }
}
