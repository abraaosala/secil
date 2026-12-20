<?php

declare(strict_types=1);

use App\Domain\Passageiros\Entities\Passagem;
use App\Domain\Shared\Enums\StatusPassagem;

test('emite passagem com QR code único', function () {
    $passagem = Passagem::emitir(
        reservaId: 'res-123',
        passageiroId: 'pass-123',
        partidaId: 'part-456',
        classe: 'executiva',
    );

    expect($passagem->reservaId)->toBe('res-123');
    expect($passagem->passageiroId)->toBe('pass-123');
    expect($passagem->partidaId)->toBe('part-456');
    expect($passagem->classe)->toBe('executiva');
    expect($passagem->status)->toBe(StatusPassagem::EMITIDA);
    expect($passagem->qrCode)->toMatch('/^PAX-[A-F0-9]{16}$/');
});

test('confirma passagem', function () {
    $passagem = Passagem::emitir(
        reservaId: 'res-123',
        passageiroId: 'pass-123',
        partidaId: 'part-456',
    );
    $confirmada = $passagem->confirmar();

    expect($confirmada->status)->toBe(StatusPassagem::CONFIRMADA);
});

test('faz check-in (embarque) com documento', function () {
    $passagem = Passagem::emitir(
        reservaId: 'res-123',
        passageiroId: 'pass-123',
        partidaId: 'part-456',
    );
    $embarcada = $passagem->embarcar('doc-789');

    expect($embarcada->status)->toBe(StatusPassagem::EMBARCADO);
    expect($embarcada->documentoUsadoId)->toBe('doc-789');
});

test('faz check-out (desembarque)', function () {
    $passagem = Passagem::emitir(
        reservaId: 'res-123',
        passageiroId: 'pass-123',
        partidaId: 'part-456',
    );
    $embarcada = $passagem->embarcar('doc-789');
    $desembarcada = $embarcada->desembarcar();

    expect($desembarcada->status)->toBe(StatusPassagem::DESEMBARCADO);
});

test('cancela passagem', function () {
    $passagem = Passagem::emitir(
        reservaId: 'res-123',
        passageiroId: 'pass-123',
        partidaId: 'part-456',
    );
    $cancelada = $passagem->cancelar();

    expect($cancelada->status)->toBe(StatusPassagem::CANCELADA);
});

test('marca no-show', function () {
    $passagem = Passagem::emitir(
        reservaId: 'res-123',
        passageiroId: 'pass-123',
        partidaId: 'part-456',
    );
    $noShow = $passagem->marcarNoShow();

    expect($noShow->status)->toBe(StatusPassagem::NO_SHOW);
});

test('verifica se pode fazer check-in', function () {
    $emitida = Passagem::emitir(reservaId: 'r', passageiroId: 'p', partidaId: 'part');
    $confirmada = $emitida->confirmar();
    $embarcada = $emitida->embarcar('doc');
    $cancelada = $emitida->cancelar();

    expect($emitida->podeFazerCheckin())->toBeTrue();
    expect($confirmada->podeFazerCheckin())->toBeTrue();
    expect($embarcada->podeFazerCheckin())->toBeFalse();
    expect($cancelada->podeFazerCheckin())->toBeFalse();
});

test('verifica status de embarque/desembarque', function () {
    $emitida = Passagem::emitir(reservaId: 'r', passageiroId: 'p', partidaId: 'part');
    $embarcada = $emitida->embarcar('doc');
    $desembarcada = $embarcada->desembarcar();

    expect($emitida->estaEmbarcada())->toBeFalse();
    expect($embarcada->estaEmbarcada())->toBeTrue();
    expect($desembarcada->estaDesembarcada())->toBeTrue();
});
