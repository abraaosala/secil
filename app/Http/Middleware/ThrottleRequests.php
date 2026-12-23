<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Cache\CacheManager;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class ThrottleRequests
{
    public function __construct(
        private readonly CacheManager $cache,
    ) {}

    public function handle(Request $request, Closure $next, int $maxAttempts = 60, int $decaySeconds = 60): Response
    {
        $window = (int) floor(time() / max(1, $decaySeconds));
        $key = 'throttle:'.sha1($request->ip().'|'.$request->getPathInfo().'|'.$window);
        $store = $this->cache->store('file');

        if (! $store->add($key, 1, $decaySeconds + 5)) {
            $attempts = (int) $store->increment($key);
        } else {
            $attempts = 1;
        }

        if ($attempts > $maxAttempts) {
            $message = 'Demasiadas tentativas. Aguarde alguns instantes e tente novamente.';

            if ($request->expectsJson() || str_starts_with($request->getPathInfo(), '/terminal/')) {
                return new JsonResponse(['success' => false, 'message' => $message], 429, ['Retry-After' => (string) $decaySeconds]);
            }

            return new Response($message, 429, ['Content-Type' => 'text/plain; charset=UTF-8', 'Retry-After' => (string) $decaySeconds]);
        }

        return $next($request);
    }
}
