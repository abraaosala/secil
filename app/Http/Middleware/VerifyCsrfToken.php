<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Core\Security\CsrfTokenManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class VerifyCsrfToken
{
    private const array SAFE_METHODS = ['GET', 'HEAD', 'OPTIONS'];

    public function __construct(
        private readonly CsrfTokenManager $csrf,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        // Always ensure a token exists in the session for forms/meta tags.
        $this->csrf->token();

        if (in_array(strtoupper($request->getMethod()), self::SAFE_METHODS, true)) {
            return $next($request);
        }

        $provided = $this->tokenFromRequest($request);

        if ($this->csrf->verify($provided)) {
            return $next($request);
        }

        $message = 'Token de segurança inválido ou sessão expirada. Recarregue a página e tente novamente.';

        if ($this->isJsonRequest($request)) {
            return new JsonResponse([
                'success' => false,
                'message' => $message,
            ], 419);
        }

        flash()->error($message);

        return back();
    }

    private function tokenFromRequest(Request $request): ?string
    {
        $token = $request->input(CsrfTokenManager::FIELD_NAME)
            ?? $request->header(CsrfTokenManager::HEADER_NAME)
            ?? $request->header('X-XSRF-TOKEN');

        return is_string($token) ? $token : null;
    }

    private function isJsonRequest(Request $request): bool
    {
        return $request->expectsJson()
            || str_starts_with($request->getPathInfo(), '/terminal/');
    }
}
