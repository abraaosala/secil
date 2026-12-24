<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\Auth\User as EloquentUser;
use Carbon\CarbonImmutable;
use Illuminate\Database\Capsule\Manager as DB;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * @param  array<string, string>  $headers
 */
function fase7Dispatch(string $method, string $uri, array $data = [], array $headers = []): Response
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

    $_SERVER['REQUEST_METHOD'] = $method;
    $_SERVER['REQUEST_URI'] = $uri;

    $container = $GLOBALS['container'];
    $router = $container->make('router');
    $request = Request::create('http://localhost:8000'.$uri, $method, $data, [], [], $_SERVER);

    $container->instance('request', $request);
    $container->instance(Request::class, $request);
    $container->make('url')->setRequest($request);

    return $router->dispatch($request);
}

function fase7CreateUser(string $email, string $role): EloquentUser
{
    DB::table('user')->where('email', $email)->delete();

    $user = EloquentUser::create([
        'name' => 'Utilizador Fase 7',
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

function fase7Login(string $email, string $password = 'pass12345'): Response
{
    return fase7Dispatch('POST', '/login', [
        'email' => $email,
        'password' => $password,
        '_token' => csrf_token(),
    ]);
}

/**
 * Cria dados operacionais isolados por códigos prefixados com F7 para validar KPIs e relatórios.
 */
function fase7SeedOperacao(): void
{
    $agora = CarbonImmutable::now();
    $origem = DB::table('portos')->where('codigo_un_locode', 'AOLAD')->value('id');
    $destino = DB::table('portos')->where('codigo_un_locode', 'AOLOB')->value('id');

    DB::table('navios')->where('imo', '7777001')->delete();
    $navioId = DB::table('navios')->insertGetId([
        'nome' => 'F7 Navio Teste',
        'imo' => '7777001',
        'bandeira' => 'Angola',
        'tipo' => 'ferry',
        'capacidade_passageiros' => 100,
        'status' => 'ativo',
        'created_at' => $agora->format('Y-m-d H:i:s'),
        'updated_at' => $agora->format('Y-m-d H:i:s'),
    ]);

    DB::table('viagens')->where('codigo', 'F7-VG-001')->delete();
    $viagemId = DB::table('viagens')->insertGetId([
        'codigo' => 'F7-VG-001',
        'navio_id' => $navioId,
        'porto_origem_id' => $origem,
        'porto_destino_id' => $destino,
        'data_partida' => $agora->format('Y-m-d H:i:s'),
        'data_chegada_prevista' => $agora->addHours(2)->format('Y-m-d H:i:s'),
        'data_chegada_real' => $agora->addHours(2)->addMinutes(10)->format('Y-m-d H:i:s'),
        'status' => 'embarcando',
        'created_at' => $agora->format('Y-m-d H:i:s'),
        'updated_at' => $agora->format('Y-m-d H:i:s'),
    ]);

    DB::table('passageiros')->where('nome_completo', 'like', 'F7 Passageiro%')->delete();
    $paxA = DB::table('passageiros')->insertGetId([
        'nome_completo' => 'F7 Passageiro A',
        'created_at' => $agora->format('Y-m-d H:i:s'),
        'updated_at' => $agora->format('Y-m-d H:i:s'),
    ]);
    $paxB = DB::table('passageiros')->insertGetId([
        'nome_completo' => 'F7 Passageiro B',
        'created_at' => $agora->format('Y-m-d H:i:s'),
        'updated_at' => $agora->format('Y-m-d H:i:s'),
    ]);

    DB::table('reservas')->where('codigo_reserva', 'F7R00000001')->delete();
    $reservaId = DB::table('reservas')->insertGetId([
        'codigo_reserva' => 'F7R00000001',
        'passageiro_id' => $paxA,
        'partida_id' => $viagemId,
        'status' => 'confirmada',
        'data_reserva' => $agora->format('Y-m-d H:i:s'),
        'valor_total_centavos' => 1500000,
        'forma_pagamento' => 'multicaixa',
        'created_at' => $agora->format('Y-m-d H:i:s'),
        'updated_at' => $agora->format('Y-m-d H:i:s'),
    ]);

    DB::table('passagens')->where('qr_code', 'like', 'F7QR%')->delete();
    DB::table('passagens')->insert([
        [
            'reserva_id' => $reservaId,
            'passageiro_id' => $paxA,
            'partida_id' => $viagemId,
            'classe' => 'economica',
            'status' => 'embarcado',
            'qr_code' => 'F7QR-A',
            'created_at' => $agora->format('Y-m-d H:i:s'),
            'updated_at' => $agora->format('Y-m-d H:i:s'),
        ],
        [
            'reserva_id' => $reservaId,
            'passageiro_id' => $paxB,
            'partida_id' => $viagemId,
            'classe' => 'economica',
            'status' => 'no_show',
            'qr_code' => 'F7QR-B',
            'created_at' => $agora->format('Y-m-d H:i:s'),
            'updated_at' => $agora->format('Y-m-d H:i:s'),
        ],
    ]);

    DB::table('documentos_pax')->where('numero', 'like', 'F7DOC%')->delete();
    DB::table('documentos_pax')->insert([
        [
            'passageiro_id' => $paxA,
            'tipo' => 'BI',
            'numero' => 'F7DOC-5D',
            'data_validade' => $agora->addDays(4)->format('Y-m-d'),
            'verificado' => 0,
        ],
        [
            'passageiro_id' => $paxB,
            'tipo' => 'BI',
            'numero' => 'F7DOC-12D',
            'data_validade' => $agora->addDays(12)->format('Y-m-d'),
            'verificado' => 0,
        ],
    ]);

    DB::table('tripulacao_embarcada')->where('nome_completo', 'like', 'F7 Tripulante%')->delete();
    DB::table('tripulacao_embarcada')->insert([
        [
            'viagem_id' => $viagemId,
            'navio_id' => $navioId,
            'cargo' => 'comandante',
            'nome_completo' => 'F7 Tripulante 20D',
            'documento_tipo' => 'BI',
            'documento_numero' => 'F7TRIP-20D',
            'documento_validade' => $agora->addDays(20)->format('Y-m-d'),
        ],
        [
            'viagem_id' => $viagemId,
            'navio_id' => $navioId,
            'cargo' => 'marinheiro',
            'nome_completo' => 'F7 Tripulante Vencido',
            'documento_tipo' => 'BI',
            'documento_numero' => 'F7TRIP-VENC',
            'documento_validade' => $agora->subDays(2)->format('Y-m-d'),
        ],
    ]);
}

function fase7Cleanup(): void
{
    DB::table('passagens')->where('qr_code', 'like', 'F7QR%')->delete();
    DB::table('reservas')->where('codigo_reserva', 'F7R00000001')->delete();
    DB::table('documentos_pax')->where('numero', 'like', 'F7DOC%')->delete();
    DB::table('tripulacao_embarcada')->where('nome_completo', 'like', 'F7 Tripulante%')->delete();
    DB::table('viagens')->where('codigo', 'F7-VG-001')->delete();
    DB::table('navios')->where('imo', '7777001')->delete();
    DB::table('passageiros')->where('nome_completo', 'like', 'F7 Passageiro%')->delete();
    DB::table('user')->whereIn('email', ['fase7.admin@secil.co.ao', 'fase7.financeiro@secil.co.ao', 'fase7.balcao@secil.co.ao'])->delete();
    $_SESSION = [];
}

function fase7BeforeEach(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $_SESSION = [];
    $GLOBALS['container']->make('cache')->store('file')->flush();
    fase7CreateUser('fase7.admin@secil.co.ao', 'admin');
    expect(fase7Login('fase7.admin@secil.co.ao', 'pass12345')->getStatusCode())->toBe(302);
}
