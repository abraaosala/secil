<?php

declare(strict_types=1);

use App\Domain\Shared\DomainException;
use App\Domain\Shared\ValueObjects\TipoDocumentoAngola;

test('cria tipos de documento válidos', function () {
    expect((string) TipoDocumentoAngola::bi())->toBe('bi');
    expect((string) TipoDocumentoAngola::passaporte())->toBe('passaporte');
    expect((string) TipoDocumentoAngola::nif())->toBe('nif');
    expect((string) TipoDocumentoAngola::cartaConducao())->toBe('carta_conducao');
});

test('rejeita tipo de documento inválido', function () {
    new TipoDocumentoAngola('cpf');
})->throws(DomainException::class);

test('valida formato BI angolano', function () {
    expect(TipoDocumentoAngola::validarNumero('bi', '000123456LA042'))->toBeTrue();
    expect(TipoDocumentoAngola::validarNumero('bi', '123456789AB001'))->toBeTrue();
    expect(TipoDocumentoAngola::validarNumero('bi', '123'))->toBeFalse();
    expect(TipoDocumentoAngola::validarNumero('bi', '000123456LA04'))->toBeFalse();
});

test('valida formato passaporte', function () {
    expect(TipoDocumentoAngola::validarNumero('passaporte', 'N1234567'))->toBeTrue();
    expect(TipoDocumentoAngola::validarNumero('passaporte', 'AB123456'))->toBeTrue();
    expect(TipoDocumentoAngola::validarNumero('passaporte', 'AB'))->toBeFalse();
});

test('valida formato NIF', function () {
    expect(TipoDocumentoAngola::validarNumero('nif', '1234567890'))->toBeTrue();
    expect(TipoDocumentoAngola::validarNumero('nif', '123456789'))->toBeFalse();
    expect(TipoDocumentoAngola::validarNumero('nif', '12345678901'))->toBeFalse();
});

test('valida formato carta de condução', function () {
    expect(TipoDocumentoAngola::validarNumero('carta_conducao', 'LA123456'))->toBeTrue();
    expect(TipoDocumentoAngola::validarNumero('carta_conducao', '12345'))->toBeFalse();
});
