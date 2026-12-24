<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class GuestMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (auth_check()) {
            return redirect(url('/admin'));
        }

        // Sessão órfã (utilizador removido/recriado): limpa antes de mostrar o login,
        // evitando o ciclo /login -> /admin -> /login.
        if (session()->has('user_id')) {
            auth_clear();
        }

        return $next($request);
    }
}
