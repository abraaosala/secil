<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Drivers;

use App\Domain\Notifications\Enums\CanalNotificacao;

final class SmsDriver extends AbstractHttpDriver
{
    public function canal(): CanalNotificacao
    {
        return CanalNotificacao::SMS;
    }

    protected function endpoint(): string
    {
        return trim((string) ($this->config['api_url'] ?? ''));
    }

    protected function headers(): array
    {
        $token = trim((string) ($this->config['api_key'] ?? ''));

        return $token !== '' ? ['Authorization: Bearer '.$token] : [];
    }

    protected function payload(string $destinatario, string $mensagem, ?string $assunto): array
    {
        return [
            'to' => $destinatario,
            'from' => trim((string) ($this->config['remetente'] ?? 'SECIL')),
            'message' => $mensagem,
        ];
    }
}
