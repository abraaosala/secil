<?php

declare(strict_types=1);

use App\Domain\Shared\DomainException;
use App\Domain\Shared\ValueObjects\ImoNumber;

test('cria IMO válido', function () {
    // IMO 9074729 is a known valid example (checksum: 9*7+0*6+7*5+4*4+7*3+2*2 = 63+0+35+16+21+4 = 139 % 10 = 9)
    $imo = ImoNumber::de('9074729');
    expect((string) $imo)->toBe('9074729');
    expect($imo->formatado())->toBe('IMO 907 4729');
});

test('rejeita IMO com checksum inválido', function () {
    new ImoNumber('9074720'); // wrong checksum
})->throws(DomainException::class);

test('rejeita IMO com tamanho errado', function () {
    new ImoNumber('123456');
})->throws(DomainException::class);

test('rejeita IMO com letras', function () {
    new ImoNumber('IMO1234');
})->throws(DomainException::class);
