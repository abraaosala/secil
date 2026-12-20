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
        if (session()->has('user_id')) {
            return redirect(url('/admin'));
        }

        return $next($request);
    }
}
