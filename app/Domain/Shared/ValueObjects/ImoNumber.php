<?php

declare(strict_types=1);

namespace App\Domain\Shared\ValueObjects;

use App\Domain\Shared\DomainException;
use Stringable;

final readonly class ImoNumber implements Stringable
{
    public function __construct(public string $valor)
    {
        $normalizado = preg_replace('/\D/', '', $valor);
        if (! preg_match('/^\d{7}$/', $normalizado)) {
            throw new DomainException('Número IMO deve ter exatamente 7 dígitos');
        }
        if (! self::validarChecksum($normalizado)) {
            throw new DomainException('Número IMO inválido (checksum incorreto)');
        }
    }

    private static function validarChecksum(string $imo): bool
    {
        if (strlen($imo) !== 7) {
            return false;
        }
        $soma = 0;
        for ($i = 0; $i < 6; $i++) {
            $soma += (int) $imo[$i] * (7 - $i);
        }
        $checksum = $soma % 10;

        return $checksum === (int) $imo[6];
    }

    public static function de(string $valor): self
    {
        return new self($valor);
    }

    public function formatado(): string
    {
        return 'IMO '.substr($this->valor, 0, 3).' '.substr($this->valor, 3);
    }

    public function __toString(): string
    {
        return $this->valor;
    }
}
