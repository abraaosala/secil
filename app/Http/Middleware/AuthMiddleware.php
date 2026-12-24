<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class AuthMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! auth_check()) {
            if (session()->has('user_id')) {
                auth_clear();
            }

            if ($request->expectsJson() || str_starts_with($request->getPathInfo(), '/terminal/')) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Autenticação necessária.',
                ], 401);
            }

            flash()->error('Faça login para continuar.');

            return redirect(url('/login'));
        }

        return $next($request);
    }
}
