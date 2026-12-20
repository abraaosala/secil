<?php

declare(strict_types=1);

use App\Domain\Passageiros\Entities\Reserva;
use App\Domain\Shared\ValueObjects\CodigoReserva;
use App\Domain\Shared\ValueObjects\ValorAOA;
use Carbon\CarbonImmutable;

test('cria reserva com código único', function () {
    $reserva = Reserva::criar(
        passageiroId: 'pass-123',
        partidaId: 'part-456',
        valorTotal: ValorAOA::deKwanzas(15000),
    );

    expect((string) $reserva->codigoReserva)->toMatch('/^[A-Z0-9]{8}$/');
    expect($reserva->passageiroId)->toBe('pass-123');
    expect($reserva->partidaId)->toBe('part-456');
    expect($reserva->status)->toBe(Reserva::STATUS_PENDENTE);
    expect($reserva->valorTotal->centavos)->toBe(1500000);
});

test('confirma reserva pendente', function () {
    $reserva = Reserva::criar(passageiroId: 'pass-123');
    $confirmada = $reserva->confirmar('multicaixa');

    expect($confirmada->status)->toBe(Reserva::STATUS_CONFIRMADA);
    expect($confirmada->formaPagamento)->toBe('multicaixa');
    expect($confirmada->id)->toBe($reserva->id);
});

test('cancela reserva', function () {
    $reserva = Reserva::criar(passageiroId: 'pass-123');
    $cancelada = $reserva->cancelar();

    expect($cancelada->status)->toBe(Reserva::STATUS_CANCELADA);
});

test('expira reserva', function () {
    $reserva = Reserva::criar(passageiroId: 'pass-123');
    $expirada = $reserva->expirar();

    expect($expirada->status)->toBe(Reserva::STATUS_EXPIRADA);
});

test('detecta reserva expirada por data', function () {
    $reserva = new Reserva(
        codigoReserva: CodigoReserva::gerar(),
        passageiroId: 'pass-123',
        status: Reserva::STATUS_PENDENTE,
        dataReserva: CarbonImmutable::now()->subHours(2),
        expiraEm: CarbonImmutable::now()->subHour(),
    );

    expect($reserva->estaExpirada())->toBeTrue();
    expect($reserva->podeConfirmar())->toBeFalse();
});

test('reserva pendente não expirada pode confirmar', function () {
    $reserva = new Reserva(
        codigoReserva: CodigoReserva::gerar(),
        passageiroId: 'pass-123',
        status: Reserva::STATUS_PENDENTE,
        dataReserva: CarbonImmutable::now(),
        expiraEm: CarbonImmutable::now()->addHour(),
    );

    expect($reserva->estaExpirada())->toBeFalse();
    expect($reserva->podeConfirmar())->toBeTrue();
});

test('reserva confirmada não pode confirmar novamente', function () {
    $reserva = Reserva::criar(passageiroId: 'pass-123')->confirmar('cash');

    expect($reserva->podeConfirmar())->toBeFalse();
});
