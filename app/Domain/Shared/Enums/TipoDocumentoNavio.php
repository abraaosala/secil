<?php

declare(strict_types=1);

namespace App\Domain\Shared\Enums;

enum TipoDocumentoNavio: string
{
    case REGISTRO_INAMAR = 'registro_inamar';
    case SEGURO_PI = 'seguro_pi';
    case CLASSE_BUREAU = 'classe_bureau';
    case RADIO_MMSI = 'radio_mmsi';
    case SEGURANCA_ISM = 'seguranca_ism';
    case TRIPULACAO_MINIMA_INAMAR = 'tripulacao_minima_inamar';

    public function label(): string
    {
        return match ($this) {
            self::REGISTRO_INAMAR => 'Registro INAMAR',
            self::SEGURO_PI => 'Seguro P&I',
            self::CLASSE_BUREAU => 'Certificado de Classe (Bureau Veritas/DNV/etc)',
            self::RADIO_MMSI => 'Licença de Rádio (MMSI)',
            self::SEGURANCA_ISM => 'Certificado de Segurança ISM',
            self::TRIPULACAO_MINIMA_INAMAR => 'Tripulação Mínima INAMAR',
        };
    }

    public function ehCritico(): bool
    {
        return in_array($this, [
            self::REGISTRO_INAMAR,
            self::SEGURO_PI,
            self::SEGURANCA_ISM,
            self::TRIPULACAO_MINIMA_INAMAR,
        ], true);
    }

    public function alertaDias(): array
    {
        return [60, 30, 15];
    }
}
