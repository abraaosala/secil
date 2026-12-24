<?php

declare(strict_types=1);

use App\Application\Services\FlashService;
use App\Core\Security\CsrfTokenManager;
use App\Core\Session\Session;
use App\Core\View\BladeFactory;
use App\Domain\Auth\Entities\User;
use App\Domain\Auth\Services\AuthorizationService;
use App\Domain\Auth\Services\AuthService;
use App\Http\RedirectResponse;
use Carbon\CarbonImmutable;
use eftec\bladeone\BladeOne;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

if (! function_exists('app')) {
    /**
     * Resolve a partir do container manual (compatibilidade com pacotes Illuminate/Spatie).
     *
     * @param  class-string|string|null  $abstract
     * @param  array<string, mixed>  $parameters
     */
    function app(?string $abstract = null, array $parameters = []): mixed
    {
        global $container;

        if ($abstract === null) {
            return $container;
        }

        return $container->make($abstract, $parameters);
    }
}

if (! function_exists('env')) {
    /**
     * Lê uma variável de ambiente, com valor padrão opcional.
     */
    function env(string $key, mixed $default = null): mixed
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key) ?? null;

        if ($value === false || $value === null) {
            return $default;
        }

        switch (strtolower((string) $value)) {
            case 'true':
            case '(true)':
                return true;
            case 'false':
            case '(false)':
                return false;
            case 'empty':
            case '(empty)':
                return '';
            case 'null':
            case '(null)':
                return null;
        }

        return $value;
    }
}

if (! function_exists('blade')) {
    /**
     * Retorna uma instância compartilhada do BladeOne.
     */
    function blade(): BladeOne
    {
        static $instance = null;

        if ($instance === null) {
            $instance = BladeFactory::make();
        }

        return $instance;
    }
}

if (! function_exists('view')) {
    /**
     * Renderiza uma view Blade e devolve o HTML como string.
     */
    function view(string $name, array $data = []): string
    {
        return blade()->run($name, $data);
    }
}

if (! function_exists('session')) {
    /**
     * Helper para acesso à sessão.
     */
    function session(): Session
    {
        global $container;

        return $container->make(Session::class);
    }
}

if (! function_exists('flash')) {
    /**
     * Helper para mensagens flash.
     */
    function flash(): FlashService
    {
        global $container;

        return $container->make(FlashService::class);
    }
}

if (! function_exists('old')) {
    /**
     * Recupera valor antigo de input (após erro de validação/login).
     */
    function old(string $key, mixed $default = null): mixed
    {
        return flash()->getOldInput($key, $default);
    }
}

if (! function_exists('now')) {
    /**
     * Retorna a data/hora atual como CarbonImmutable.
     */
    function now(): CarbonImmutable
    {
        return CarbonImmutable::now();
    }
}

if (! function_exists('config')) {
    /**
     * Obtém um valor da configuração, ou o repositório inteiro.
     */
    function config(?string $key = null, mixed $default = null): mixed
    {
        global $container;

        if ($key === null) {
            return $container->make('config');
        }

        return $container->make('config')->get($key, $default);
    }
}

if (! function_exists('url')) {
    /**
     * Gera uma URL absoluta para o caminho informado.
     */
    function url(string $path = ''): string
    {
        global $container;

        return $container->make('url')->to($path);
    }
}

if (! function_exists('redirect')) {
    /**
     * Cria uma resposta de redirecionamento.
     */
    function redirect(string $path = ''): RedirectResponse
    {
        return new RedirectResponse($path);
    }
}

if (! function_exists('back')) {
    /**
     * Cria uma resposta de redirecionamento para a URL anterior.
     */
    function back(): RedirectResponse
    {
        $previousUrl = $_SERVER['HTTP_REFERER'] ?? url('/');

        return new RedirectResponse($previousUrl);
    }
}

if (! function_exists('abort')) {
    /**
     * Lança uma exceção HTTP.
     */
    function abort(int $code, string $message = ''): never
    {
        throw new HttpException($code, $message);
    }
}

if (! function_exists('route')) {
    /**
     * Gera URL para rota nomeada.
     */
    function route(string $name, array $parameters = [], bool $absolute = true): string
    {
        global $container;
        $url = $container->make('url');

        return $url->route($name, $parameters, $absolute);
    }
}

if (! function_exists('response')) {
    /**
     * Cria uma resposta HTTP.
     */
    function response(mixed $content = '', int $status = 200, array $headers = []): Response
    {
        return new Response($content, $status, $headers);
    }
}

if (! function_exists('asset')) {
    /**
     * Gera URL para um asset público.
     */
    function asset(string $path): string
    {
        $path = ltrim($path, '/');

        return url('/'.$path);
    }
}

if (! function_exists('request')) {
    /**
     * Retorna a request atual do container.
     */
    function request(?string $key = null, mixed $default = null): mixed
    {
        global $container;
        $req = $container->make('request');

        if ($key === null) {
            return $req;
        }

        return $req->input($key, $default);
    }
}

if (! function_exists('auth_user')) {
    function auth_user(): ?User
    {
        global $container;
        $id = session()->get('user_id');
        if (! $id) {
            return null;
        }

        return $container->make(AuthService::class)->findById((string) $id);
    }
}

if (! function_exists('auth_check')) {
    function auth_check(): bool
    {
        return auth_user() !== null;
    }
}

if (! function_exists('auth_clear')) {
    function auth_clear(): void
    {
        session()->remove('user_id');
        session()->remove('user_name');
        session()->remove('user_email');
    }
}

if (! function_exists('csrf')) {
    function csrf(): CsrfTokenManager
    {
        global $container;

        return $container->make(CsrfTokenManager::class);
    }
}

if (! function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return csrf()->token();
    }
}

if (! function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return csrf()->field();
    }
}

if (! function_exists('can_permission')) {
    function can_permission(string $permission): bool
    {
        global $container;

        return $container->make(AuthorizationService::class)->hasPermission(auth_user(), $permission);
    }
}

if (! function_exists('can_role')) {
    function can_role(string $role): bool
    {
        global $container;

        return $container->make(AuthorizationService::class)->hasRole(auth_user(), $role);
    }
}
