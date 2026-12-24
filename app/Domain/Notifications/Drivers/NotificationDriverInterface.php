<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Drivers;

use App\Domain\Notifications\Enums\CanalNotificacao;

interface NotificationDriverInterface
{
    public function canal(): CanalNotificacao;

    /**
     * @return array{modo: string, resposta: string}
     */
    public function enviar(string $destinatario, string $mensagem, ?string $assunto = null): array;
}
