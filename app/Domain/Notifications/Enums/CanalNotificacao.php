<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Enums;

use App\Domain\Shared\DomainException;

enum CanalNotificacao: string
{
    case WHATSAPP = 'whatsapp';
    case SMS = 'sms';
    case EMAIL = 'email';

    public static function de(string $valor): self
    {
        return self::tryFrom(strtolower(trim($valor)))
            ?? throw new DomainException('Canal de notificação inválido: '.$valor);
    }
}
