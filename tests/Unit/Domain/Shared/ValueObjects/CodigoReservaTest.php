<?php

declare(strict_types=1);

use App\Domain\Shared\DomainException;
use App\Domain\Shared\ValueObjects\CodigoReserva;

test('gera código de reserva válido', function () {
    $codigo = CodigoReserva::gerar();
    expect((string) $codigo)->toMatch('/^[A-Z0-9]{8}$/');
});

test('gera códigos únicos', function () {
    $codigos = [];
    for ($i = 0; $i < 20; $i++) {
        $codigos[] = (string) CodigoReserva::gerar();
    }
    expect(count(array_unique($codigos)))->toBe(20);
});

test('cria código a partir de string', function () {
    $codigo = CodigoReserva::de('ABCD2345');
    expect((string) $codigo)->toBe('ABCD2345');
});

test('rejeita código inválido', function () {
    new CodigoReserva('ABC');
})->throws(DomainException::class);

test('rejeita código com caracteres especiais', function () {
    new CodigoReserva('ABC-1234');
})->throws(DomainException::class);
