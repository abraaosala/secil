<?php

declare(strict_types=1);

namespace App\Domain\Shared\ValueObjects;

use App\Domain\Shared\DomainException;
use Stringable;

final readonly class CodigoReserva implements Stringable
{
    private const CHARS = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(public string $valor)
    {
        $normalizado = strtoupper(trim($valor));
        if (! preg_match('/^[A-Z0-9]{8}$/', $normalizado)) {
            throw new DomainException('Código de reserva deve ter 8 caracteres alfanuméricos');
        }
    }

    public static function gerar(): self
    {
        $codigo = '';
        $max = strlen(self::CHARS) - 1;
        for ($i = 0; $i < 8; $i++) {
            $codigo .= self::CHARS[random_int(0, $max)];
        }

        return new self($codigo);
    }

    public static function de(string $valor): self
    {
        return new self($valor);
    }

    public function __toString(): string
    {
        return strtoupper($this->valor);
    }
}
