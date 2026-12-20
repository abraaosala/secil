<?php

declare(strict_types=1);

namespace App\Domain\Shared\ValueObjects;

use App\Domain\Shared\DomainException;
use Stringable;

final readonly class TipoDocumentoAngola implements Stringable
{
    public const BI = 'bi';

    public const PASSAPORTE = 'passaporte';

    public const NIF = 'nif';

    public const CARTA_CONDUCAO = 'carta_conducao';

    private const VALIDOS = [
        self::BI,
        self::PASSAPORTE,
        self::NIF,
        self::CARTA_CONDUCAO,
    ];

    public function __construct(public string $valor)
    {
        $normalizado = strtolower(trim($valor));
        if (! in_array($normalizado, self::VALIDOS, true)) {
            throw new DomainException("Tipo de documento inválido: {$valor}");
        }
        // reassign is not possible on readonly in constructor; ensure normalized
    }

    public static function bi(): self
    {
        return new self(self::BI);
    }

    public static function passaporte(): self
    {
        return new self(self::PASSAPORTE);
    }

    public static function nif(): self
    {
        return new self(self::NIF);
    }

    public static function cartaConducao(): self
    {
        return new self(self::CARTA_CONDUCAO);
    }

    public static function validarNumero(string $tipo, string $numero): bool
    {
        $tipo = strtolower(trim($tipo));
        $numero = strtoupper(trim($numero));

        return match ($tipo) {
            self::BI => (bool) preg_match('/^\d{9}[A-Z]{2}\d{3}$/', $numero),
            self::PASSAPORTE => (bool) preg_match('/^[A-Z0-9]{6,12}$/', $numero),
            self::NIF => (bool) preg_match('/^\d{10}$/', $numero),
            self::CARTA_CONDUCAO => (bool) preg_match('/^[A-Z0-9]{6,15}$/', $numero),
            default => false,
        };
    }

    public function ehBi(): bool
    {
        return strtolower($this->valor) === self::BI;
    }

    public function ehPassaporte(): bool
    {
        return strtolower($this->valor) === self::PASSAPORTE;
    }

    public function ehNif(): bool
    {
        return strtolower($this->valor) === self::NIF;
    }

    public function ehCartaConducao(): bool
    {
        return strtolower($this->valor) === self::CARTA_CONDUCAO;
    }

    public function __toString(): string
    {
        return strtolower($this->valor);
    }
}
