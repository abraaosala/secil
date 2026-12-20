<?php

declare(strict_types=1);

namespace App\Domain\Shared\ValueObjects;

use App\Domain\Shared\DomainException;
use Stringable;

final readonly class ValorAOA implements Stringable
{
    /**
     * @param  int  $centavos  Valor em centavos (kwanza). Ex: 150050 = 1.500,50 AOA
     */
    public function __construct(public int $centavos)
    {
        if ($centavos < 0) {
            throw new DomainException('ValorAOA não pode ser negativo');
        }
    }

    public static function deKwanzas(float $kwanzas): self
    {
        return new self((int) round($kwanzas * 100));
    }

    public static function deCentavos(int $centavos): self
    {
        return new self($centavos);
    }

    public static function zero(): self
    {
        return new self(0);
    }

    public function somar(self $outro): self
    {
        return new self($this->centavos + $outro->centavos);
    }

    public function subtrair(self $outro): self
    {
        $resultado = $this->centavos - $outro->centavos;
        if ($resultado < 0) {
            throw new DomainException('Resultado da subtração não pode ser negativo');
        }

        return new self($resultado);
    }

    public function multiplicar(int $fator): self
    {
        return new self($this->centavos * $fator);
    }

    public function ehZero(): bool
    {
        return $this->centavos === 0;
    }

    public function ehMaiorQue(self $outro): bool
    {
        return $this->centavos > $outro->centavos;
    }

    public function ehIgualA(self $outro): bool
    {
        return $this->centavos === $outro->centavos;
    }

    public function paraKwanzas(): float
    {
        return $this->centavos / 100;
    }

    public function formatado(): string
    {
        $kwanzas = $this->centavos / 100;

        return number_format($kwanzas, 2, ',', '.').' AOA';
    }

    public function __toString(): string
    {
        return $this->formatado();
    }
}
