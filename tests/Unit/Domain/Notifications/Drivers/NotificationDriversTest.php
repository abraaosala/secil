<?php

declare(strict_types=1);

use App\Domain\Notifications\Drivers\EmailDriver;
use App\Domain\Notifications\Drivers\SmsDriver;
use App\Domain\Notifications\Drivers\WhatsAppDriver;
use App\Domain\Notifications\Support\SmtpDsn;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\RawMessage;

it('envia WhatsApp via HttpClient com payload JSON e cabeçalhos corretos', function (): void {
    $resposta = new MockResponse('{"messageId":"MSG-1"}', ['http_code' => 200]);
    $http = new MockHttpClient($resposta);

    $driver = new WhatsAppDriver([
        'api_url' => 'https://api.z-api.io',
        'instance_id' => 'inst-1',
        'instance_token' => 'tok-1',
        'timeout_segundos' => 7,
    ], false, $http);

    $resultado = $driver->enviar('+244923000001', 'Reserva confirmada');

    expect($resultado['modo'])->toBe('real')
        ->and($resultado['resposta'])->toBe('{"messageId":"MSG-1"}')
        ->and($resposta->getRequestMethod())->toBe('POST')
        ->and($resposta->getRequestUrl())->toBe('https://api.z-api.io/instances/inst-1/messages/text?token=tok-1')
        ->and(json_decode((string) $resposta->getRequestOptions()['body'], true))->toBe([
            'phone' => '244923000001',
            'message' => 'Reserva confirmada',
        ]);
});

it('envia SMS com Bearer e lança exceção em resposta de erro', function (): void {
    $ok = new MockResponse('{"id":"SMS-1"}', ['http_code' => 200]);
    $http = new MockHttpClient([$ok, new MockResponse('invalid token', ['http_code' => 401])]);

    $driver = new SmsDriver([
        'api_url' => 'https://sms.example.ao/send',
        'api_key' => 'chave-teste',
        'remetente' => 'SECIL',
    ], false, $http);

    $resultado = $driver->enviar('+244923000002', 'Check-in', 'Aviso');
    expect($resultado['modo'])->toBe('real')
        ->and($ok->getRequestOptions()['headers'])->toContain('Authorization: Bearer chave-teste');

    expect(fn () => $driver->enviar('+244923000002', 'Check-in'))
        ->toThrow(RuntimeException::class, '401');
});

it('envia email com Symfony Mailer e não envia em modo simulação', function (): void {
    $enviados = [];
    $mailer = new class($enviados) implements MailerInterface
    {
        /** @param array<int, Email> $enviados */
        public function __construct(public array &$enviados) {}

        public function send(RawMessage $message, ?Envelope $envelope = null): void
        {
            $this->enviados[] = $message;
        }
    };

    $config = [
        'smtp_host' => 'smtp.example.ao',
        'smtp_port' => 587,
        'smtp_encryption' => 'tls',
        'smtp_user' => 'user',
        'smtp_password' => 'pass',
        'from_endereco' => 'no-reply@secilmaritima.ao',
        'from_nome' => 'Secil Marítima',
    ];

    $driver = new EmailDriver($config, false, $mailer);
    $resultado = $driver->enviar('passageiro@example.ao', 'Corpo da mensagem', 'Assunto');

    expect($resultado['modo'])->toBe('real')
        ->and($enviados)->toHaveCount(1)
        ->and($enviados[0]->getSubject())->toBe('Assunto')
        ->and($enviados[0]->getTextBody())->toBe('Corpo da mensagem')
        ->and($enviados[0]->getFrom()[0]->getAddress())->toBe('no-reply@secilmaritima.ao');

    $simulacao = new EmailDriver($config, true, $mailer);
    $sim = $simulacao->enviar('passageiro@example.ao', 'Corpo');
    expect($sim['modo'])->toBe('simulacao')
        ->and($enviados)->toHaveCount(1);
});

it('monta DSN SMTP com TLS e autenticação a partir da configuração', function (): void {
    expect(SmtpDsn::make([
        'smtp_host' => 'smtp.example.ao',
        'smtp_port' => 587,
        'smtp_encryption' => 'tls',
        'smtp_user' => 'user@secil.co.ao',
        'smtp_password' => 'p@ss',
    ]))->toBe('smtp://user%40secil.co.ao:p%40ss@smtp.example.ao:587?encryption=tls')
        ->and(SmtpDsn::make([
            'smtp_host' => 'smtp.example.ao',
            'smtp_port' => 465,
            'smtp_encryption' => 'ssl',
        ]))->toBe('smtps://smtp.example.ao:465');
});
