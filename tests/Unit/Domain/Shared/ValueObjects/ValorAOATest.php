<?php

declare(strict_types=1);

use App\Domain\Shared\DomainException;
use App\Domain\Shared\ValueObjects\ValorAOA;

test('cria ValorAOA a partir de centavos', function () {
    $valor = ValorAOA::deCentavos(150050);
    expect($valor->centavos)->toBe(150050);
    expect($valor->formatado())->toBe('1.500,50 AOA');
});

test('cria ValorAOA a partir de kwanzas', function () {
    $valor = ValorAOA::deKwanzas(1500.50);
    expect($valor->centavos)->toBe(150050);
});

test('soma valores AOA', function () {
    $a = ValorAOA::deCentavos(10000);
    $b = ValorAOA::deCentavos(5000);
    $c = $a->somar($b);
    expect($c->centavos)->toBe(15000);
});

test('subtrai valores AOA', function () {
    $a = ValorAOA::deCentavos(10000);
    $b = ValorAOA::deCentavos(4000);
    $c = $a->subtrair($b);
    expect($c->centavos)->toBe(6000);
});

test('rejeita subtração que resulta negativo', function () {
    $a = ValorAOA::deCentavos(1000);
    $b = ValorAOA::deCentavos(2000);
    $a->subtrair($b);
})->throws(DomainException::class);

test('rejeita valor negativo', function () {
    new ValorAOA(-100);
})->throws(DomainException::class);

test('zero', function () {
    $zero = ValorAOA::zero();
    expect($zero->ehZero())->toBeTrue();
    expect($zero->centavos)->toBe(0);
});

test('comparações', function () {
    $a = ValorAOA::deCentavos(1000);
    $b = ValorAOA::deCentavos(2000);
    $c = ValorAOA::deCentavos(1000);

    expect($b->ehMaiorQue($a))->toBeTrue();
    expect($a->ehMaiorQue($b))->toBeFalse();
    expect($a->ehIgualA($c))->toBeTrue();
});
