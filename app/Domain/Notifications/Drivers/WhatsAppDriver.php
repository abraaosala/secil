<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Drivers;

use App\Domain\Notifications\Enums\CanalNotificacao;

final class WhatsAppDriver extends AbstractHttpDriver
{
    public function canal(): CanalNotificacao
    {
        return CanalNotificacao::WHATSAPP;
    }

    protected function endpoint(): string
    {
        $instanceId = rawurlencode(trim((string) ($this->config['instance_id'] ?? '')));
        $token = rawurlencode(trim((string) ($this->config['instance_token'] ?? '')));
        $base = rtrim(trim((string) ($this->config['api_url'] ?? '')), '/');

        if ($base === '' || $instanceId === '' || $token === '') {
            return '';
        }

        return $base.'/instances/'.$instanceId.'/messages/text?token='.$token;
    }

    protected function headers(): array
    {
        return [];
    }

    protected function payload(string $destinatario, string $mensagem, ?string $assunto): array
    {
        return [
            'phone' => preg_replace('/\D+/', '', $destinatario) ?? '',
            'message' => $mensagem,
        ];
    }
}
