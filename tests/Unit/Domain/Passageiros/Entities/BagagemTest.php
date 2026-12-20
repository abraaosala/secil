<?php

declare(strict_types=1);

use App\Domain\Passageiros\Entities\Bagagem;
use App\Domain\Shared\ValueObjects\ValorAOA;

test('registra bagagem', function () {
    $bagagem = Bagagem::registrar(
        passagemId: 'pass-123',
        tipo: Bagagem::TIPO_MALA,
        pesoKg: 15.5,
        dimensoes: '50x30x20',
        etiquetaRfid: 'RFID001',
    );

    expect($bagagem->passagemId)->toBe('pass-123');
    expect($bagagem->tipo)->toBe(Bagagem::TIPO_MALA);
    expect($bagagem->pesoKg)->toBe(15.5);
    expect($bagagem->status)->toBe(Bagagem::STATUS_REGISTRADA);
    expect($bagagem->etiquetaRfid)->toBe('RFID001');
});

test('ciclo de status da bagagem', function () {
    $bagagem = Bagagem::registrar(passagemId: 'pass-123');

    $embarcada = $bagagem->embarcar();
    expect($embarcada->status)->toBe(Bagagem::STATUS_EMBARCADA);

    $desembarcada = $embarcada->desembarcar();
    expect($desembarcada->status)->toBe(Bagagem::STATUS_DESEMBARCADA);

    $entregue = $desembarcada->entregar();
    expect($entregue->status)->toBe(Bagagem::STATUS_ENTREGUE);
});

test('calcula excesso de bagagem classe econômica', function () {
    $bagagem = Bagagem::registrar(passagemId: 'pass-123', pesoKg: 25.0);

    expect($bagagem->temExcesso('economica'))->toBeTrue();
    expect($bagagem->temExcesso('executiva'))->toBeFalse();
    expect($bagagem->calcularExcesso('economica'))->toBe(5.0);
    expect($bagagem->calcularExcesso('executiva'))->toBe(0.0);
});

test('calcula taxa de excesso', function () {
    $bagagem = Bagagem::registrar(passagemId: 'pass-123', pesoKg: 28.0);
    $valorPorKg = ValorAOA::deKwanzas(500);

    $taxaEconomica = $bagagem->calcularTaxaExcesso('economica', $valorPorKg);
    $taxaExecutiva = $bagagem->calcularTaxaExcesso('executiva', $valorPorKg);

    expect($taxaEconomica->centavos)->toBe(400000); // 8kg * 50000 centavos = 400000
    expect($taxaExecutiva->centavos)->toBe(0);
});

test('bagagem sem excesso não gera taxa', function () {
    $bagagem = Bagagem::registrar(passagemId: 'pass-123', pesoKg: 15.0);
    $valorPorKg = ValorAOA::deKwanzas(500);

    $taxa = $bagagem->calcularTaxaExcesso('economica', $valorPorKg);

    expect($taxa->ehZero())->toBeTrue();
});

test('marca bagagem como extraviada', function () {
    $bagagem = Bagagem::registrar(passagemId: 'pass-123');
    $extraviada = $bagagem->extraviar();

    expect($extraviada->status)->toBe(Bagagem::STATUS_EXTRAVIADA);
});
