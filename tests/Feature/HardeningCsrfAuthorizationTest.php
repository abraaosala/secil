<?php

declare(strict_types=1);

use App\Domain\Auth\Repositories\UserRepositoryInterface;
use App\Domain\Auth\Services\AuthorizationService;
use App\Infrastructure\Persistence\Eloquent\Auth\User as EloquentUser;
use App\Infrastructure\Persistence\Eloquent\Navios\Navio as EloquentNavio;
use Illuminate\Database\Capsule\Manager as DB;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

uses()->group('feature', 'hardening');

/**
 * @return array<string, string>
 */
function hardeningHeaders(array $extra = []): array
{
    foreach (['HTTP_REFERER', 'HTTP_ACCEPT', 'HTTP_X_CSRF_TOKEN', 'HTTP_X_REQUESTED_WITH'] as $key) {
        unset($_SERVER[$key]);
    }

    $_SERVER['HTTP_HOST'] = 'localhost:8000';
    $_SERVER['HTTP_REFERER'] = 'http://localhost:8000/login';
    $_SERVER['REMOTE_ADDR'] = '127.0.0.1';

    foreach ($extra as $name => $value) {
        $_SERVER['HTTP_'.strtoupper(str_replace('-', '_', $name))] = $value;
    }

    return $_SERVER;
}

function hardeningDispatch(string $method, string $uri, array $data = [], array $headers = []): Response
{
    $server = hardeningHeaders($headers);
    $_SERVER['REQUEST_METHOD'] = $method;
    $_SERVER['REQUEST_URI'] = $uri;

    $container = $GLOBALS['container'];
    $router = $container->make('router');
    $request = Request::create('http://localhost:8000'.$uri, $method, $data, [], [], $server);

    $container->instance('request', $request);
    $container->instance(Request::class, $request);
    $container->make('url')->setRequest($request);

    return $router->dispatch($request);
}

function hardeningCreateUser(string $email, string $role): EloquentUser
{
    DB::table('user')->where('email', $email)->delete();

    $user = EloquentUser::create([
        'name' => 'Utilizador Teste',
        'email' => $email,
        'password' => password_hash('pass12345', PASSWORD_BCRYPT),
    ]);

    $roleId = (int) DB::table('roles')->where('name', $role)->where('guard_name', 'web')->value('id');

    DB::table('model_has_roles')->insert([
        'role_id' => $roleId,
        'model_type' => EloquentUser::class,
        'model_id' => $user->id,
    ]);

    return $user;
}

function hardeningEnsureAdmin(): void
{
    $email = 'admin@secil.co.ao';
    $existing = DB::table('user')->where('email', $email)->first();

    if (! $existing) {
        $id = DB::table('user')->insertGetId([
            'name' => 'Administrador',
            'email' => $email,
            'password' => password_hash('admin123', PASSWORD_BCRYPT),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    } else {
        $id = (int) $existing->id;
        DB::table('user')->where('id', $id)->update([
            'password' => password_hash('admin123', PASSWORD_BCRYPT),
        ]);
    }

    $roleId = DB::table('roles')->where('name', 'admin')->where('guard_name', 'web')->value('id');
    if ($roleId) {
        $assigned = DB::table('model_has_roles')
            ->where('role_id', $roleId)
            ->where('model_type', EloquentUser::class)
            ->where('model_id', $id)
            ->exists();

        if (! $assigned) {
            DB::table('model_has_roles')->insert([
                'role_id' => (int) $roleId,
                'model_type' => EloquentUser::class,
                'model_id' => $id,
            ]);
        }
    }
}

beforeEach(function (): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $_SESSION = [];
    $GLOBALS['container']->make('cache')->store('file')->flush();
    hardeningEnsureAdmin();
});

afterEach(function (): void {
    foreach (['csrf.financeiro@secil.co.ao', 'csrf.balcao@secil.co.ao'] as $email) {
        DB::table('user')->where('email', $email)->delete();
    }
    $_SESSION = [];
});

it('emits a session-backed CSRF token on the login form and rejects POST without it', function (): void {
    $login = hardeningDispatch('GET', '/login');

    expect($login->getStatusCode())->toBe(200)
        ->and($login->getContent())->toContain('name="_token"')
        ->and($login->getContent())->toContain(csrf_token());

    $_SESSION = [];
    $denied = hardeningDispatch('POST', '/login', [
        'email' => 'admin@secil.co.ao',
        'password' => 'admin123',
    ]);

    expect($denied->getStatusCode())->toBe(302)
        ->and($_SESSION)->not->toHaveKey('user_id');
});

it('accepts login only with a valid CSRF token and rotates the token on login', function (): void {
    $tokenBefore = csrf_token();

    $response = hardeningDispatch('POST', '/login', [
        'email' => 'admin@secil.co.ao',
        'password' => 'admin123',
        '_token' => $tokenBefore,
    ]);

    expect($response->getStatusCode())->toBe(302)
        ->and($response->headers->get('Location'))->toContain('/admin')
        ->and($_SESSION)->toHaveKey('user_id')
        ->and(csrf_token())->not->toBe($tokenBefore);
});

it('protects logout with CSRF and clears the session on a valid POST', function (): void {
    hardeningDispatch('POST', '/login', [
        'email' => 'admin@secil.co.ao',
        'password' => 'admin123',
        '_token' => csrf_token(),
    ]);
    expect($_SESSION)->toHaveKey('user_id');

    $withoutToken = hardeningDispatch('POST', '/logout');
    expect($withoutToken->getStatusCode())->toBe(302)
        ->and($_SESSION)->toHaveKey('user_id');

    $withToken = hardeningDispatch('POST', '/logout', ['_token' => csrf_token()]);
    expect($withToken->getStatusCode())->toBe(302)
        ->and($_SESSION)->not->toHaveKey('user_id');
});

it('blocks admin POST requests without a CSRF token', function (): void {
    hardeningDispatch('POST', '/login', [
        'email' => 'admin@secil.co.ao',
        'password' => 'admin123',
        '_token' => csrf_token(),
    ]);

    $before = EloquentNavio::query()->count();
    $response = hardeningDispatch('POST', '/admin/navios', [
        'nome' => 'Navio Sem Token',
        'imo' => '9999999',
    ]);

    expect($response->getStatusCode())->toBe(302)
        ->and(EloquentNavio::query()->count())->toBe($before);
});

it('returns 419 JSON for terminal requests without CSRF and accepts the X-CSRF-TOKEN header', function (): void {
    hardeningDispatch('POST', '/login', [
        'email' => 'admin@secil.co.ao',
        'password' => 'admin123',
        '_token' => csrf_token(),
    ]);
    $token = csrf_token();

    $denied = hardeningDispatch('POST', '/terminal/checkin/buscar', ['q' => 'NAO-EXISTE'], [
        'Accept' => 'application/json',
    ]);

    expect($denied->getStatusCode())->toBe(419)
        ->and(json_decode((string) $denied->getContent(), true))->toMatchArray(['success' => false]);

    $allowed = hardeningDispatch('POST', '/terminal/checkin/buscar', ['q' => 'NAO-EXISTE'], [
        'Accept' => 'application/json',
        'X-CSRF-TOKEN' => $token,
    ]);

    expect($allowed->getStatusCode())->toBe(200)
        ->and(json_decode((string) $allowed->getContent(), true))->toHaveKey('passagem');
});

it('maps every protected route to a seeded permission (fail-closed)', function (): void {
    $map = config('authorization.permissions');
    $router = $GLOBALS['container']->make('router');
    $seeded = array_column(DB::table('permissions')->where('guard_name', 'web')->get()->all(), 'name');
    $unmapped = [];

    foreach ($router->getRoutes() as $route) {
        $name = $route->getName();
        if ($name === null || (! str_starts_with($name, 'admin.') && ! str_starts_with($name, 'terminal.'))) {
            continue;
        }
        if (! isset($map[$name])) {
            $unmapped[] = $name;
        }
    }

    expect($unmapped)->toBe([])
        ->and(array_values(array_diff(array_values($map), $seeded)))->toBe([]);
});

it('denies unauthorized roles on admin and terminal routes while allowing their granted routes', function (): void {
    hardeningCreateUser('csrf.financeiro@secil.co.ao', 'financeiro');

    $login = hardeningDispatch('POST', '/login', [
        'email' => 'csrf.financeiro@secil.co.ao',
        'password' => 'pass12345',
        '_token' => csrf_token(),
    ]);
    expect($login->getStatusCode())->toBe(302)
        ->and($_SESSION)->toHaveKey('user_id');

    $token = csrf_token();

    $dashboard = hardeningDispatch('GET', '/admin/dashboard');
    expect($dashboard->getStatusCode())->toBe(200)
        ->and($dashboard->getContent())->toContain('Relatórios INAMAR')
        ->and($dashboard->getContent())->not->toContain('Terminal Check-in')
        ->and($dashboard->getContent())->toContain('name="csrf-token"');

    $forbidden = hardeningDispatch('GET', '/admin/navios/create');
    expect($forbidden->getStatusCode())->toBe(403)
        ->and($forbidden->getContent())->toContain('Acesso negado');

    $forbiddenPost = hardeningDispatch('POST', '/admin/navios', [
        '_token' => $token,
        'nome' => 'Navio Não Autorizado',
    ]);
    expect($forbiddenPost->getStatusCode())->toBe(302);

    $forbiddenJson = hardeningDispatch('POST', '/terminal/checkin/buscar', ['q' => 'NAO-EXISTE'], [
        'Accept' => 'application/json',
        'X-CSRF-TOKEN' => $token,
    ]);
    expect($forbiddenJson->getStatusCode())->toBe(403)
        ->and(json_decode((string) $forbiddenJson->getContent(), true))->toMatchArray(['success' => false]);

    $allowed = hardeningDispatch('GET', '/admin/relatorios');
    expect($allowed->getStatusCode())->toBe(200);
});

it('requires authentication for admin and terminal routes', function (): void {
    $admin = hardeningDispatch('GET', '/admin/dashboard');
    expect($admin->getStatusCode())->toBe(302)
        ->and($admin->headers->get('Location'))->toContain('/login');

    $terminal = hardeningDispatch('POST', '/terminal/checkin/buscar', ['q' => 'NAO-EXISTE'], [
        'Accept' => 'application/json',
        'X-CSRF-TOKEN' => csrf_token(),
    ]);
    expect($terminal->getStatusCode())->toBe(401);
});

it('resolves role permissions through AuthorizationService with admin as superuser', function (): void {
    $financeiro = hardeningCreateUser('csrf.financeiro@secil.co.ao', 'financeiro');
    $balcao = hardeningCreateUser('csrf.balcao@secil.co.ao', 'balcao_checkin');
    $authz = $GLOBALS['container']->make(AuthorizationService::class);

    $admin = auth_user();
    // Log in as admin to resolve the domain entity
    $_SESSION = [];
    hardeningDispatch('POST', '/login', [
        'email' => 'admin@secil.co.ao',
        'password' => 'admin123',
        '_token' => csrf_token(),
    ]);
    $admin = auth_user();

    expect($authz->hasRole($admin, 'admin'))->toBeTrue()
        ->and($authz->hasPermission($admin, 'navios.excluir'))->toBeTrue()
        ->and($authz->hasPermission($admin, 'qualquer.permissao'))->toBeTrue();

    $finEntity = $GLOBALS['container']->make(UserRepositoryInterface::class)->findById((string) $financeiro->id);
    $balcaoEntity = $GLOBALS['container']->make(UserRepositoryInterface::class)->findById((string) $balcao->id);

    expect($authz->hasPermission($finEntity, 'relatorio_bordo.ver'))->toBeTrue()
        ->and($authz->hasPermission($finEntity, 'navios.criar'))->toBeFalse()
        ->and($authz->hasPermission($balcaoEntity, 'terminal.operar'))->toBeTrue()
        ->and($authz->hasPermission($balcaoEntity, 'navios.excluir'))->toBeFalse()
        ->and($authz->permissionForRoute('admin.navios.create'))->toBe('navios.criar')
        ->and($authz->permissionForRoute('rota.nao.mapeada'))->toBeNull();
});

it('clears orphaned session instead of looping between login and admin', function (): void {
    $_SESSION = [
        'user_id' => 999999,
        'user_name' => 'Utilizador Removido',
        'user_email' => 'removido@secil.co.ao',
    ];

    $login = hardeningDispatch('GET', '/login');
    expect($login->getStatusCode())->toBe(200)
        ->and($_SESSION)->not->toHaveKey('user_id');

    $_SESSION['user_id'] = 999999;
    $admin = hardeningDispatch('GET', '/admin');
    expect($admin->getStatusCode())->toBe(302)
        ->and($admin->headers->get('Location'))->toContain('/login')
        ->and($_SESSION)->not->toHaveKey('user_id');
});

it('throttles excessive login attempts', function (): void {
    for ($i = 0; $i < 11; $i++) {
        $_SESSION = [];
        $response = hardeningDispatch('POST', '/login', [
            'email' => 'admin@secil.co.ao',
            'password' => 'errada',
            '_token' => csrf_token(),
        ]);

        if ($i === 10) {
            expect($response->getStatusCode())->toBe(429);
        }
    }
});
