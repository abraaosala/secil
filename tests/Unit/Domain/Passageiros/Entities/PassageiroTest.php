<?php

declare(strict_types=1);

use App\Domain\Passageiros\Entities\Passageiro;
use App\Domain\Shared\ValueObjects\TipoDocumentoAngola;
use Carbon\CarbonImmutable;

test('cria passageiro com dados básicos', function () {
    $passageiro = Passageiro::criar(
        nomeCompleto: 'João Silva',
        dataNascimento: CarbonImmutable::create(1990, 5, 15),
        telefone: '+244 900 000 000',
        email: 'joao@email.com',
    );

    expect($passageiro->nomeCompleto)->toBe('João Silva');
    expect($passageiro->telefone)->toBe('+244 900 000 000');
    expect($passageiro->email)->toBe('joao@email.com');
    expect($passageiro->nacionalidade)->toBe('Angolana');
});

test('calcula idade corretamente', function () {
    $passageiro = Passageiro::criar(
        nomeCompleto: 'Teste',
        dataNascimento: CarbonImmutable::now()->subYears(25),
    );

    expect($passageiro->getIdade())->toBe(25);
});

test('retorna null para idade quando data nascimento não informada', function () {
    $passageiro = Passageiro::criar(nomeCompleto: 'Teste');

    expect($passageiro->getIdade())->toBeNull();
});

test('valida formato BI angolano', function () {
    $passageiro = Passageiro::criar(nomeCompleto: 'Teste');

    expect($passageiro->validarDocumento(TipoDocumentoAngola::bi(), '000123456LA042'))->toBeTrue();
    expect($passageiro->validarDocumento(TipoDocumentoAngola::bi(), '123'))->toBeFalse();
});

test('valida formato passaporte', function () {
    $passageiro = Passageiro::criar(nomeCompleto: 'Teste');

    expect($passageiro->validarDocumento(TipoDocumentoAngola::passaporte(), 'N1234567'))->toBeTrue();
    expect($passageiro->validarDocumento(TipoDocumentoAngola::passaporte(), 'AB'))->toBeFalse();
});

test('detecta necessidades especiais', function () {
    $passageiroCom = Passageiro::criar(
        nomeCompleto: 'Teste',
        necessidadesEspeciais: ['cadeira_rodas' => true],
    );
    $passageiroSem = Passageiro::criar(nomeCompleto: 'Teste');

    expect($passageiroCom->temNecessidadesEspeciais())->toBeTrue();
    expect($passageiroSem->temNecessidadesEspeciais())->toBeFalse();
});
