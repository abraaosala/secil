<?php

declare(strict_types=1);

use App\Domain\Passageiros\Entities\DocumentoPax;
use App\Domain\Shared\ValueObjects\TipoDocumentoAngola;
use Carbon\CarbonImmutable;

test('cria documento válido', function () {
    $doc = DocumentoPax::criar(
        passageiroId: 'pass-123',
        tipo: TipoDocumentoAngola::bi(),
        numero: '000123456LA042',
        dataEmissao: CarbonImmutable::create(2020, 1, 1),
        dataValidade: CarbonImmutable::create(2030, 1, 1),
        orgaoEmissor: 'SME',
    );

    expect($doc->passageiroId)->toBe('pass-123');
    expect($doc->tipo->ehBi())->toBeTrue();
    expect($doc->numero)->toBe('000123456LA042');
    expect($doc->verificado)->toBeFalse();
});

test('normaliza número do documento para maiúsculas', function () {
    $doc = DocumentoPax::criar(
        passageiroId: 'pass-123',
        tipo: TipoDocumentoAngola::passaporte(),
        numero: 'n1234567',
    );

    expect($doc->numero)->toBe('N1234567');
});

test('detecta documento vencido', function () {
    $doc = DocumentoPax::criar(
        passageiroId: 'pass-123',
        tipo: TipoDocumentoAngola::bi(),
        numero: '000123456LA042',
        dataValidade: CarbonImmutable::now()->subDays(1),
    );

    expect($doc->estaVencido())->toBeTrue();
});

test('documento sem validade não está vencido', function () {
    $doc = DocumentoPax::criar(
        passageiroId: 'pass-123',
        tipo: TipoDocumentoAngola::bi(),
        numero: '000123456LA042',
    );

    expect($doc->estaVencido())->toBeFalse();
});

test('detecta documento próximo do vencimento', function () {
    $doc = DocumentoPax::criar(
        passageiroId: 'pass-123',
        tipo: TipoDocumentoAngola::bi(),
        numero: '000123456LA042',
        dataValidade: CarbonImmutable::now()->addDays(15),
    );

    expect($doc->estaProximoVencimento(30))->toBeTrue();
    expect($doc->estaProximoVencimento(10))->toBeFalse();
});

test('valida formato do documento', function () {
    $docValido = DocumentoPax::criar(
        passageiroId: 'pass-123',
        tipo: TipoDocumentoAngola::bi(),
        numero: '000123456LA042',
    );
    $docInvalido = DocumentoPax::criar(
        passageiroId: 'pass-123',
        tipo: TipoDocumentoAngola::bi(),
        numero: '123',
    );

    expect($docValido->validarFormato())->toBeTrue();
    expect($docInvalido->validarFormato())->toBeFalse();
});

test('documento válido para viagem requer verificado e não vencido', function () {
    $docValido = DocumentoPax::criar(
        passageiroId: 'pass-123',
        tipo: TipoDocumentoAngola::bi(),
        numero: '000123456LA042',
        dataValidade: CarbonImmutable::now()->addYear(),
    );
    $docValido = new DocumentoPax(
        id: $docValido->id,
        passageiroId: $docValido->passageiroId,
        tipo: $docValido->tipo,
        numero: $docValido->numero,
        dataEmissao: $docValido->dataEmissao,
        dataValidade: $docValido->dataValidade,
        orgaoEmissor: $docValido->orgaoEmissor,
        arquivoPath: $docValido->arquivoPath,
        verificado: true,
    );

    $docNaoVerificado = DocumentoPax::criar(
        passageiroId: 'pass-123',
        tipo: TipoDocumentoAngola::bi(),
        numero: '000123456LA042',
        dataValidade: CarbonImmutable::now()->addYear(),
    );

    $docVencido = DocumentoPax::criar(
        passageiroId: 'pass-123',
        tipo: TipoDocumentoAngola::bi(),
        numero: '000123456LA042',
        dataValidade: CarbonImmutable::now()->subDays(1),
    );
    $docVencido = new DocumentoPax(
        id: $docVencido->id,
        passageiroId: $docVencido->passageiroId,
        tipo: $docVencido->tipo,
        numero: $docVencido->numero,
        dataEmissao: $docVencido->dataEmissao,
        dataValidade: $docVencido->dataValidade,
        orgaoEmissor: $docVencido->orgaoEmissor,
        arquivoPath: $docVencido->arquivoPath,
        verificado: true,
    );

    expect($docValido->ehValidoParaViagem())->toBeTrue();
    expect($docNaoVerificado->ehValidoParaViagem())->toBeFalse();
    expect($docVencido->ehValidoParaViagem())->toBeFalse();
});
