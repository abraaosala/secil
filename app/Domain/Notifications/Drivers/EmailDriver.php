<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Drivers;

use App\Domain\Notifications\Enums\CanalNotificacao;
use RuntimeException;

final class EmailDriver implements NotificationDriverInterface
{
    /** @param array<string, mixed> $config */
    public function __construct(
        private readonly array $config = [],
        private readonly bool $modoSimulacao = true,
    ) {}

    public function canal(): CanalNotificacao
    {
        return CanalNotificacao::EMAIL;
    }

    public function enviar(string $destinatario, string $mensagem, ?string $assunto = null): array
    {
        $host = trim((string) ($this->config['smtp_host'] ?? ''));

        if ($this->modoSimulacao || $host === '') {
            return [
                'modo' => 'simulacao',
                'resposta' => json_encode([
                    'canal' => $this->canal()->value,
                    'destinatario' => $destinatario,
                    'resultado' => 'enviado',
                    'modo' => 'simulacao',
                ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            ];
        }

        $de = trim((string) ($this->config['from_endereco'] ?? 'no-reply@secilmaritima.ao'));
        $nome = trim((string) ($this->config['from_nome'] ?? 'Secil Marítima'));
        $headers = [
            'From: '.$nome.' <'.$de.'>',
            'Content-Type: text/plain; charset=UTF-8',
            'X-Mailer: Secil Maritima PHP',
        ];

        if (! @mail($destinatario, $assunto ?: 'Secil Marítima', $mensagem, implode("\r\n", $headers))) {
            throw new RuntimeException('Não foi possível enviar email para '.$destinatario);
        }

        return [
            'modo' => 'real',
            'resposta' => json_encode(['resultado' => 'enviado', 'destinatario' => $destinatario], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ];
    }
}
