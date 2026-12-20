<?php

declare(strict_types=1);

namespace App\Domain\Shared\Enums;

enum StatusPassagem: string
{
    case EMITIDA = 'emitida';
    case CONFIRMADA = 'confirmada';
    case EMBARCADO = 'embarcado';
    case DESEMBARCADO = 'desembarcado';
    case CANCELADA = 'cancelada';
    case NO_SHOW = 'no_show';

    public function label(): string
    {
        return match ($this) {
            self::EMITIDA => 'Emitida',
            self::CONFIRMADA => 'Confirmada',
            self::EMBARCADO => 'Embarcado',
            self::DESEMBARCADO => 'Desembarcado',
            self::CANCELADA => 'Cancelada',
            self::NO_SHOW => 'No-show',
        };
    }

    public function cor(): string
    {
        return match ($this) {
            self::EMITIDA => 'warning',
            self::CONFIRMADA => 'info',
            self::EMBARCADO => 'success',
            self::DESEMBARCADO => 'gray',
            self::CANCELADA => 'danger',
            self::NO_SHOW => 'danger',
        };
    }

    public function podeFazerCheckin(): bool
    {
        return in_array($this, [self::EMITIDA, self::CONFIRMADA], true);
    }

    public function podeConfirmar(): bool
    {
        return in_array($this, [self::EMITIDA, self::CONFIRMADA], true);
    }

    public function estaEmTransito(): bool
    {
        return $this === self::EMBARCADO;
    }
}
