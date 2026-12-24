<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Drivers;

use App\Domain\Notifications\Enums\CanalNotificacao;
use App\Domain\Notifications\Support\SmtpDsn;
use RuntimeException;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Throwable;

final class EmailDriver implements NotificationDriverInterface
{
    /** @param array<string, mixed> $config */
    public function __construct(
        private readonly array $config = [],
        private readonly bool $modoSimulacao = true,
        private readonly ?MailerInterface $mailer = null,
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

        $email = (new Email)
            ->from(new Address($de, $nome))
            ->to($destinatario)
            ->subject($assunto ?: 'Secil Marítima')
            ->text($mensagem);

        $mailer = $this->mailer ?? new Mailer(Transport::fromDsn(SmtpDsn::make($this->config)));

        try {
            $mailer->send($email);
        } catch (Throwable $e) {
            throw new RuntimeException('Não foi possível enviar email para '.$destinatario.': '.$e->getMessage(), 0, $e);
        }

        return [
            'modo' => 'real',
            'resposta' => json_encode(['resultado' => 'enviado', 'destinatario' => $destinatario], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ];
    }
}
