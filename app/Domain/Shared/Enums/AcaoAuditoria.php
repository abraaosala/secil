<?php

declare(strict_types=1);

namespace App\Domain\Shared\Enums;

enum AcaoAuditoria: string
{
    case CHECKIN = 'checkin';
    case CHECKOUT = 'checkout';
    case FALHA_CHECKIN = 'falha_checkin';
    case FALHA_CHECKOUT = 'falha_checkout';
    case NO_SHOW = 'no_show';

    public function label(): string
    {
        return match ($this) {
            self::CHECKIN => 'Check-in',
            self::CHECKOUT => 'Check-out',
            self::FALHA_CHECKIN => 'Falha no check-in',
            self::FALHA_CHECKOUT => 'Falha no check-out',
            self::NO_SHOW => 'No-show',
        };
    }
}
