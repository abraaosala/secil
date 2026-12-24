<?php

declare(strict_types=1);

use App\Domain\Notifications\Jobs\SendNotificationJob;
use App\Domain\Notifications\Services\NotificationService;
use App\Domain\Notifications\Services\NotificationTemplateService;
use App\Infrastructure\Persistence\Eloquent\Integrations\WebhookLog;
use App\Infrastructure\Persistence\Eloquent\Notifications\NotificationLog;
use Illuminate\Database\Capsule\Manager as DB;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

beforeEach(function (): void {
    fase8BeforeEach();
});

afterEach(function (): void {
    fase8Cleanup();
});

it('renderiza todos os templates de notificação', function (): void {
    $templates = new NotificationTemplateService;

    $casos = [
        'confirmacao_reserva' => ['codigoReserva' => 'F8ABC123', 'nomePassageiro' => 'Maria Silva', 'valorTotal' => 'Kz 12.500,00', 'codigoQrCode' => 'F8QR'],
        'lembrete_checkin' => ['codigoViagem' => 'F8-VG', 'dataPartida' => '25/12/2026 08:00', 'nomePassageiro' => 'Maria Silva', 'codigoReserva' => 'F8ABC123', 'antecedencia' => '24h', 'portoEmbarque' => 'Luanda'],
        'no_show' => ['nomePassageiro' => 'Maria Silva', 'codigoReserva' => 'F8ABC123', 'codigoViagem' => 'F8-VG', 'dataPartida' => '25/12/2026 08:00'],
        'atraso' => ['codigoViagem' => 'F8-VG', 'novaPrevisao' => '25/12/2026 10:00', 'motivo' => 'Manutenção'],
        'cancelamento' => ['codigoReserva' => 'F8ABC123', 'nomePassageiro' => 'Maria Silva', 'codigoViagem' => 'F8-VG', 'motivo' => 'Pedido do passageiro'],
        'fatura' => ['codigoReserva' => 'F8ABC123', 'nomePassageiro' => 'Maria Silva', 'valorTotal' => 'Kz 12.500,00', 'formaPagamento' => 'Multicaixa', 'dataEmissao' => '24/12/2026'],
    ];

    foreach ($casos as $nome => $dados) {
        $render = $templates->renderizar($nome, $dados);
        expect($render['assunto'])->toContain('Secil Marítima')
            ->and($render['mensagem'])->not->toBeEmpty();
    }
});

it('envia notificações multi-canal em modo simulação e regista logs', function (): void {
    /** @var NotificationService $service */
    $service = $GLOBALS['container']->make(NotificationService::class);
    $dados = [
        'codigoReserva' => 'F8ABC123',
        'nomePassageiro' => 'João Manuel',
        'valorTotal' => 'Kz 9.000,00',
        'codigoQrCode' => 'F8QR123',
    ];

    foreach (['whatsapp' => '+244923000001', 'sms' => '+244923000001', 'email' => 'fase8@secil.co.ao'] as $canal => $destinatario) {
        $log = $service->enviar($canal, 'confirmacao_reserva', $destinatario, $dados, 'reserva', 1);
        expect($log->status)->toBe('enviado')
            ->and($log->modo)->toBe('simulacao')
            ->and($log->canal)->toBe($canal)
            ->and($log->tentativas)->toBe(1);
    }

    expect(NotificationLog::query()->where('template', 'confirmacao_reserva')->count())->toBeGreaterThanOrEqual(3);
});

it('processa pendentes e esgota tentativas no job', function (): void {
    $log = NotificationLog::query()->create([
        'canal' => 'whatsapp',
        'template' => 'confirmacao_reserva',
        'destinatario' => '+244923000002',
        'assunto' => 'Reserva confirmada',
        'mensagem' => 'Mensagem de teste',
        'status' => 'pendente',
        'modo' => 'simulacao',
        'tentativas' => 0,
    ]);

    /** @var SendNotificationJob $job */
    $job = $GLOBALS['container']->make(SendNotificationJob::class);
    $resultado = $job->executar();

    expect($resultado['enviadas'])->toBeGreaterThanOrEqual(1);
    $log->refresh();
    expect($log->status)->toBe('enviado');

    $falha = NotificationLog::query()->create([
        'canal' => 'email',
        'template' => 'confirmacao_reserva',
        'destinatario' => 'fase8@secil.co.ao',
        'assunto' => 'Teste',
        'mensagem' => 'Teste',
        'status' => 'pendente',
        'modo' => 'simulacao',
        'tentativas' => 3,
    ]);

    $job->executar();
    $falha->refresh();
    expect($falha->status)->toBe('falhou');
});

it('rejeita webhook sem assinatura válida', function (): void {
    $payload = ['codigo_reserva' => 'F8REJ0001'];
    $resposta = fase8DispatchJson($payload, []);

    expect($resposta->getStatusCode())->toBe(422)
        ->and($resposta->getContent())->toContain('Credenciais de webhook');
    expect(WebhookLog::query()->where('codigo_reserva', 'F8REJ0001')->where('status', 'rejeitado')->count())->toBe(1);
});

it('recebe webhook autenticado, cria reserva/passagem/QR e é idempotente', function (): void {
    fase7SeedOperacao();
    $viagemId = (int) DB::table('viagens')->where('codigo', 'F7-VG-001')->value('id');

    $payload = [
        'evento_id' => 'evt-fase8-001',
        'codigo_reserva' => 'F8WEB001',
        'partida_id' => (string) $viagemId,
        'valor_total_kz' => 12500.0,
        'forma_pagamento' => 'multicaixa',
        'classe' => 'economica',
        'passageiro' => [
            'nome_completo' => 'F8 Passageiro Web',
            'tipo_documento' => 'bi',
            'numero_documento' => '123456789AB123',
            'telefone' => '+244923000003',
            'email' => 'fase8.web@secil.co.ao',
            'nacionalidade' => 'Angolana',
        ],
    ];

    $resposta = fase8DispatchJson($payload, ['X-Portal-Signature' => fase8Assinatura($payload)]);
    $json = json_decode((string) $resposta->getContent(), true);

    expect($resposta->getStatusCode())->toBe(201)
        ->and($json['success'])->toBeTrue()
        ->and($json['reserva_id'])->not->toBeNull()
        ->and($json['passagem_id'])->not->toBeNull()
        ->and($json['qr_code'])->not->toBeEmpty();

    $reservaId = (int) $json['reserva_id'];
    $passagemId = (int) $json['passagem_id'];

    expect((string) DB::table('reservas')->where('id', $reservaId)->value('codigo_reserva'))->toBe('F8WEB001')
        ->and(WebhookLog::query()->where('evento_id', 'evt-fase8-001')->where('status', 'processado')->count())->toBe(1)
        ->and(NotificationLog::query()->where('referencia_tipo', 'reserva')->where('referencia_id', $reservaId)->where('status', 'enviado')->count())->toBe(2);

    // Segundo envio: idempotência
    $duplicado = fase8DispatchJson($payload, ['X-Portal-Signature' => fase8Assinatura($payload)]);
    $jsonDup = json_decode((string) $duplicado->getContent(), true);

    expect($duplicado->getStatusCode())->toBe(200)
        ->and($jsonDup['success'])->toBeTrue()
        ->and($jsonDup['reserva_id'])->toBe((string) $reservaId)
        ->and($jsonDup['passagem_id'])->toBe((string) $passagemId)
        ->and(DB::table('passagens')->where('reserva_id', $reservaId)->count())->toBe(1)
        ->and(WebhookLog::query()->where('evento_id', 'evt-fase8-001')->where('status', 'duplicado')->count())->toBe(1);
});

it('expõe painéis de notificações e webhooks apenas a utilizadores autorizados', function (): void {
    expect(fase7Dispatch('GET', '/admin/notificacoes')->getStatusCode())->toBe(200)
        ->and(fase7Dispatch('GET', '/admin/webhooks')->getStatusCode())->toBe(200);

    $_SESSION = [];
    fase7CreateUser('fase8.balcao@secil.co.ao', 'balcao_checkin');
    expect(fase7Login('fase8.balcao@secil.co.ao')->getStatusCode())->toBe(302)
        ->and(fase7Dispatch('GET', '/admin/notificacoes')->getStatusCode())->toBe(403)
        ->and(fase7Dispatch('GET', '/admin/webhooks')->getStatusCode())->toBe(403);
});

function fase8Assinatura(array $payload): string
{
    return 'sha256='.hash_hmac('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 'secil-portal-dev-secret-2026');
}

function fase8DispatchJson(array $payload, array $headers = []): Response
{
    $corpo = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    $server = [
        'HTTP_HOST' => 'localhost:8000',
        'REMOTE_ADDR' => '127.0.0.1',
        'CONTENT_TYPE' => 'application/json',
        'CONTENT_LENGTH' => (string) strlen($corpo),
        'REQUEST_METHOD' => 'POST',
        'REQUEST_URI' => '/webhook/portal-vendas',
    ];

    foreach ($headers as $nome => $valor) {
        $server['HTTP_'.strtoupper(str_replace('-', '_', $nome))] = $valor;
    }

    $container = $GLOBALS['container'];
    $request = Request::create('http://localhost:8000/webhook/portal-vendas', 'POST', [], [], [], $server, $corpo);
    $container->instance('request', $request);
    $container->instance(Request::class, $request);
    $container->make('url')->setRequest($request);

    return $container->make('router')->dispatch($request);
}

function fase8BeforeEach(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $_SESSION = [];
    $GLOBALS['container']->make('cache')->store('file')->flush();
    fase7CreateUser('fase8.admin@secil.co.ao', 'admin');
    fase7Login('fase8.admin@secil.co.ao');
}

function fase8Cleanup(): void
{
    $reservaIds = DB::table('reservas')->where('codigo_reserva', 'F8WEB001')->pluck('id')->all();
    if ($reservaIds !== []) {
        DB::table('passagens')->whereIn('reserva_id', $reservaIds)->delete();
        DB::table('notification_logs')->where('referencia_tipo', 'reserva')->whereIn('referencia_id', $reservaIds)->delete();
    }
    DB::table('reservas')->where('codigo_reserva', 'F8WEB001')->delete();
    DB::table('passageiros')->where('nome_completo', 'F8 Passageiro Web')->delete();
    DB::table('documentos_pax')->where('numero', '123456789AB123')->delete();
    DB::table('notification_logs')->whereIn('destinatario', ['+244923000001', '+244923000002', 'fase8@secil.co.ao'])->delete();
    DB::table('webhook_logs')->whereIn('codigo_reserva', ['F8REJ0001', 'F8WEB001'])->delete();
    DB::table('user')->whereIn('email', ['fase8.admin@secil.co.ao', 'fase8.balcao@secil.co.ao'])->delete();
    fase7Cleanup();
    $_SESSION = [];
}
