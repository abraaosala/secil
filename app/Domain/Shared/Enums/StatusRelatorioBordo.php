<?php

declare(strict_types=1);

namespace App\Domain\Shared\Enums;

enum StatusRelatorioBordo: string
{
    case PENDENTE = 'pendente';
    case ENVIADO = 'enviado';
    case ACEITE = 'aceite';
    case REJEITADO = 'rejeitado';

    public function label(): string
    {
        return match ($this) {
            self::PENDENTE => 'Pendente',
            self::ENVIADO => 'Enviado',
            self::ACEITE => 'Aceite',
            self::REJEITADO => 'Rejeitado',
        };
    }

    public function cor(): string
    {
        return match ($this) {
            self::PENDENTE => 'warning',
            self::ENVIADO => 'info',
            self::ACEITE => 'success',
            self::REJEITADO => 'danger',
        };
    }
}
