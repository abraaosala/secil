<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Auth\Services\AuthorizationService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class AuthorizeMiddleware
{
    public function __construct(
        private readonly AuthorizationService $authorization,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = auth_user();

        if ($user === null) {
            if ($this->isJsonRequest($request)) {
                return new JsonResponse(['success' => false, 'message' => 'Autenticação necessária.'], 401);
            }

            flash()->error('Faça login para continuar.');

            return redirect(url('/login'));
        }

        $required = $this->requiredPermission($request);
        $routeName = $request->route()?->getName();

        if ($required === null && $this->isProtectedRouteMissingFromMap($routeName)) {
            return $this->deny($request, 'Rota sem permissão configurada.');
        }

        if ($required !== null && ! $this->authorization->hasPermission($user, $required)) {
            return $this->deny($request, 'Não tem permissão para aceder a este recurso.');
        }

        return $next($request);
    }

    private function requiredPermission(Request $request): ?string
    {
        return $this->authorization->permissionForRoute($request->route()?->getName());
    }

    private function isProtectedRouteMissingFromMap(?string $routeName): bool
    {
        return $routeName !== null
            && (str_starts_with($routeName, 'admin.') || str_starts_with($routeName, 'terminal.'));
    }

    private function deny(Request $request, string $message): Response
    {
        if ($this->isJsonRequest($request)) {
            return new JsonResponse(['success' => false, 'message' => $message], 403);
        }

        if (! in_array(strtoupper($request->getMethod()), ['GET', 'HEAD', 'OPTIONS'], true)) {
            flash()->error($message);

            return back();
        }

        return new Response(view('errors.403', ['message' => $message]), 403);
    }

    private function isJsonRequest(Request $request): bool
    {
        return $request->expectsJson()
            || str_starts_with($request->getPathInfo(), '/terminal/');
    }
}
