<?php

declare(strict_types=1);

namespace App\Domain\Shared\Enums;

enum StatusPartida: string
{
    case PROGRAMADA = 'programada';
    case EM_ANDAMENTO = 'em_andamento';
    case CONCLUIDA = 'concluida';
    case CANCELADA = 'cancelada';
    case ATRASADA = 'atrasada';

    public function label(): string
    {
        return match ($this) {
            self::PROGRAMADA => 'Programada',
            self::EM_ANDAMENTO => 'Em Andamento',
            self::CONCLUIDA => 'Concluída',
            self::CANCELADA => 'Cancelada',
            self::ATRASADA => 'Atrasada',
        };
    }

    public function cor(): string
    {
        return match ($this) {
            self::PROGRAMADA => 'info',
            self::EM_ANDAMENTO => 'primary',
            self::CONCLUIDA => 'success',
            self::CANCELADA => 'danger',
            self::ATRASADA => 'warning',
        };
    }
}
