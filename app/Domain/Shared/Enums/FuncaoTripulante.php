<?php

declare(strict_types=1);

namespace App\Domain\Shared\Enums;

enum FuncaoTripulante: string
{
    case COMANDANTE = 'comandante';
    case IMEDIATO = 'imediato';
    case CHEFE_MAQUINAS = 'chefe_maquinas';
    case OFICIAL_MAQUINAS = 'oficial_maquinas';
    case ENFERMEIRO = 'enfermeiro';
    case COMISSARIO_BORDO = 'comissario_bordo';
    case MARINHEIRO_CONVES = 'marinheiro_conves';
    case MARINHEIRO_MAQUINAS = 'marinheiro_maquinas';
    case COZINHEIRO = 'cozinheiro';
    case OUTRO = 'outro';

    public function label(): string
    {
        return match ($this) {
            self::COMANDANTE => 'Comandante',
            self::IMEDIATO => 'Imediato',
            self::CHEFE_MAQUINAS => 'Chefe de Máquinas',
            self::OFICIAL_MAQUINAS => 'Oficial de Máquinas',
            self::ENFERMEIRO => 'Enfermeiro',
            self::COMISSARIO_BORDO => 'Comissário de Bordo',
            self::MARINHEIRO_CONVES => 'Marinheiro de Convés',
            self::MARINHEIRO_MAQUINAS => 'Marinheiro de Máquinas',
            self::COZINHEIRO => 'Cozinheiro',
            self::OUTRO => 'Outro',
        };
    }

    public function requerStcw(): bool
    {
        return ! in_array($this, [self::COZINHEIRO, self::OUTRO], true);
    }

    public function requerMedico(): bool
    {
        return true; // Todos precisam de certificado médico válido
    }

    public function requerRadio(): bool
    {
        return in_array($this, [
            self::COMANDANTE,
            self::IMEDIATO,
            self::COMISSARIO_BORDO,
        ], true);
    }
}
