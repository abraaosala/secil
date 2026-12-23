<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\Audit\AuditLog;
use App\Infrastructure\Persistence\Eloquent\Auth\User as EloquentUser;
use App\Infrastructure\Persistence\Eloquent\Navios\Navio as EloquentNavio;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

uses()->group('feature', 'hardening', 'audit');

/**
 * @param  array<string, string>  $headers
 */
function secAuditDispatch(string $method, string $uri, array $data = [], array $headers = [], bool $https = false): Response
{
    foreach (['HTTP_REFERER', 'HTTP_ACCEPT', 'HTTP_X_CSRF_TOKEN', 'HTTPS', 'SERVER_PORT'] as $key) {
        unset($_SERVER[$key]);
    }

    $_SERVER['HTTP_HOST'] = 'localhost:8000';
    $_SERVER['HTTP_REFERER'] = 'http://localhost:8000/login';
    $_SERVER['REMOTE_ADDR'] = '127.0.0.1';

    foreach ($headers as $name => $value) {
        $_SERVER['HTTP_'.strtoupper(str_replace('-', '_', $name))] = $value;
    }

    if ($https) {
        $_SERVER['HTTPS'] = 'on';
        $_SERVER['SERVER_PORT'] = '443';
    }

    $_SERVER['REQUEST_METHOD'] = $method;
    $_SERVER['REQUEST_URI'] = $uri;

    $container = $GLOBALS['container'];
    $router = $container->make('router');
    $request = Request::create(($https ? 'https' : 'http').'://localhost:8000'.$uri, $method, $data, [], [], $_SERVER);

    $container->instance('request', $request);
    $container->instance(Request::class, $request);
    $container->make('url')->setRequest($request);

    return $router->dispatch($request);
}

beforeEach(function (): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $_SESSION = [];
    $GLOBALS['container']->make('cache')->store('file')->flush();
    AuditLog::query()->delete();
});

afterEach(function (): void {
    EloquentNavio::query()->where('imo', '7654321')->delete();
    EloquentUser::query()->whereIn('email', ['audit.teste@secil.co.ao', 'audit.admin@secil.co.ao'])->delete();
    AuditLog::query()->delete();
    $_SESSION = [];
});

it('adds security headers to web, redirect and error responses', function (): void {
    $login = secAuditDispatch('GET', '/login');

    expect($login->getStatusCode())->toBe(200)
        ->and($login->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($login->headers->get('X-Frame-Options'))->toBe('DENY')
        ->and($login->headers->get('Referrer-Policy'))->toBe('strict-origin-when-cross-origin')
        ->and($login->headers->get('Permissions-Policy'))->toContain('camera=(self)')
        ->and($login->headers->get('Permissions-Policy'))->toContain('microphone=()')
        ->and($login->headers->get('Content-Security-Policy'))->toContain("frame-ancestors 'none'")
        ->and($login->headers->get('Content-Security-Policy'))->toContain('https://cdn.jsdelivr.net')
        ->and($login->headers->has('Strict-Transport-Security'))->toBeFalse();

    $unauthenticated = secAuditDispatch('GET', '/admin/dashboard');
    expect($unauthenticated->getStatusCode())->toBe(302)
        ->and($unauthenticated->headers->get('X-Frame-Options'))->toBe('DENY');

    $csrfDenied = secAuditDispatch('POST', '/terminal/checkin/buscar', ['q' => 'NAO-EXISTE'], [
        'Accept' => 'application/json',
    ]);
    expect($csrfDenied->getStatusCode())->toBe(419)
        ->and($csrfDenied->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($csrfDenied->headers->has('Content-Security-Policy'))->toBeTrue();

    $secure = secAuditDispatch('GET', '/login', [], [], true);
    expect($secure->headers->get('Strict-Transport-Security'))->toBe('max-age=31536000; includeSubDomains');
});

it('records create, update and delete in audit_logs while redacting sensitive values', function (): void {
    $user = EloquentUser::create([
        'name' => 'Audit Teste',
        'email' => 'audit.teste@secil.co.ao',
        'password' => password_hash('segredo123', PASSWORD_BCRYPT),
    ]);

    $created = AuditLog::query()
        ->where('model', EloquentUser::class)
        ->where('action', 'create')
        ->where('model_id', (int) $user->id)
        ->first();

    expect($created)->not->toBeNull()
        ->and($created->new_values['email'])->toBe('audit.teste@secil.co.ao')
        ->and($created->new_values['password'])->toBe('[REDACTED]')
        ->and($created->user_id)->toBeNull();

    $user->update(['name' => 'Audit Actualizado']);

    $updated = AuditLog::query()
        ->where('model', EloquentUser::class)
        ->where('action', 'update')
        ->where('model_id', (int) $user->id)
        ->first();

    expect($updated)->not->toBeNull()
        ->and($updated->old_values['name'])->toBe('Audit Teste')
        ->and($updated->new_values['name'])->toBe('Audit Actualizado')
        ->and($updated->new_values)->not->toHaveKey('password');

    $user->delete();

    $deleted = AuditLog::query()
        ->where('model', EloquentUser::class)
        ->where('action', 'delete')
        ->where('model_id', (int) $user->id)
        ->first();

    expect($deleted)->not->toBeNull()
        ->and($deleted->old_values['email'])->toBe('audit.teste@secil.co.ao')
        ->and($deleted->new_values)->toBeNull();
});

it('attributes audit entries to the authenticated operator', function (): void {
    $admin = EloquentUser::create([
        'name' => 'Audit Admin',
        'email' => 'audit.admin@secil.co.ao',
        'password' => password_hash('admin123', PASSWORD_BCRYPT),
    ]);

    secAuditDispatch('POST', '/login', [
        'email' => 'audit.admin@secil.co.ao',
        'password' => 'admin123',
        '_token' => csrf_token(),
    ]);

    expect($_SESSION)->toHaveKey('user_id');

    $navio = EloquentNavio::create([
        'nome' => 'Audit Navio',
        'imo' => '7654321',
    ]);

    $log = AuditLog::query()
        ->where('model', EloquentNavio::class)
        ->where('action', 'create')
        ->where('model_id', (int) $navio->id)
        ->first();

    expect($log)->not->toBeNull()
        ->and($log->user_id)->toBe((int) $admin->id);
});
