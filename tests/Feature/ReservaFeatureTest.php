<?php

declare(strict_types=1);

use App\Domain\Passageiros\Entities\Reserva;
use App\Domain\Passageiros\Repositories\EloquentDocumentoPaxRepository;
use App\Domain\Passageiros\Repositories\EloquentPassageiroRepository;
use App\Domain\Passageiros\Repositories\EloquentReservaRepository;
use App\Domain\Passageiros\Services\PassageiroService;
use App\Domain\Passageiros\Services\ReservaService;
use App\Domain\Shared\DomainException;
use App\Domain\Shared\ValueObjects\ValorAOA;
use App\Infrastructure\Persistence\Eloquent\Auth\User as EloquentUser;
use App\Infrastructure\Persistence\Eloquent\Passageiros\Passageiro as EloquentPassageiro;
use App\Infrastructure\Persistence\Eloquent\Passageiros\Reserva as EloquentReserva;
use Carbon\CarbonImmutable;

uses()->group('feature');

beforeEach(function (): void {
    EloquentReserva::query()->delete();
    EloquentPassageiro::query()->delete();
    EloquentUser::query()->delete();

    $this->passageiroService = new PassageiroService(
        new EloquentPassageiroRepository,
        new EloquentDocumentoPaxRepository,
    );
    $this->reservaService = new ReservaService(
        new EloquentReservaRepository,
        new EloquentPassageiroRepository,
    );

    $this->passageiro = $this->passageiroService->criar(
        nomeCompleto: 'Teste Passageiro',
        dataNascimento: CarbonImmutable::parse('1990-01-01'),
        telefone: '+244 900 000 000',
        email: 'teste@passageiro.com',
        nacionalidade: 'Angolana',
    );
});

test('reserva: criar pendente', function (): void {
    $reserva = $this->reservaService->criar(
        passageiroId: (string) $this->passageiro->id,
        partidaId: null,
        valorTotal: ValorAOA::deKwanzas(50000),
        expiraEm: CarbonImmutable::now()->addHours(24),
    );

    expect($reserva->id)->not->toBeNull();
    expect($reserva->status)->toBe(Reserva::STATUS_PENDENTE);
    expect($reserva->valorTotal->paraKwanzas())->toBe(50000.0);
    expect($reserva->expiraEm)->not->toBeNull();
});

test('reserva: confirmar pendente com forma de pagamento', function (): void {
    $reserva = $this->reservaService->criar(
        passageiroId: (string) $this->passageiro->id,
        partidaId: null,
        valorTotal: ValorAOA::deKwanzas(75000),
        expiraEm: CarbonImmutable::now()->addHours(24),
    );

    expect($reserva->status)->toBe(Reserva::STATUS_PENDENTE);

    $this->reservaService->confirmar((string) $reserva->id, 'multicaixa');

    $confirmada = $this->reservaService->encontrar((string) $reserva->id);
    expect($confirmada->status)->toBe(Reserva::STATUS_CONFIRMADA);
    expect($confirmada->formaPagamento)->toBe('multicaixa');
});

test('reserva: não pode confirmar já confirmada', function (): void {
    $reserva = $this->reservaService->criar(
        passageiroId: (string) $this->passageiro->id,
        partidaId: null,
        valorTotal: ValorAOA::deKwanzas(30000),
        expiraEm: CarbonImmutable::now()->addHours(24),
    );

    $this->reservaService->confirmar((string) $reserva->id, 'cartao');

    expect(fn () => $this->reservaService->confirmar((string) $reserva->id, 'dinheiro'))
        ->toThrow(DomainException::class);
});

test('reserva: cancelar pendente', function (): void {
    $reserva = $this->reservaService->criar(
        passageiroId: (string) $this->passageiro->id,
        partidaId: null,
        valorTotal: ValorAOA::deKwanzas(25000),
        expiraEm: CarbonImmutable::now()->addHours(24),
    );

    $this->reservaService->cancelar((string) $reserva->id);

    $cancelada = $this->reservaService->encontrar((string) $reserva->id);
    expect($cancelada->status)->toBe(Reserva::STATUS_CANCELADA);
});

test('reserva: expirar pendente vencida', function (): void {
    $reserva = $this->reservaService->criar(
        passageiroId: (string) $this->passageiro->id,
        partidaId: null,
        valorTotal: ValorAOA::deKwanzas(10000),
        expiraEm: CarbonImmutable::now()->subHour(), // Já expirada
    );

    $this->reservaService->expirar((string) $reserva->id);

    $expirada = $this->reservaService->encontrar((string) $reserva->id);
    expect($expirada->status)->toBe(Reserva::STATUS_EXPIRADA);
});

test('reserva: buscar por código e termo', function (): void {
    $reserva1 = $this->reservaService->criar(
        passageiroId: (string) $this->passageiro->id,
        partidaId: null,
        valorTotal: ValorAOA::deKwanzas(5000),
        expiraEm: CarbonImmutable::now()->addDay(),
    );

    $resultados = $this->reservaService->buscar((string) $reserva1->codigoReserva, 10);
    expect($resultados->total())->toBe(1);
    expect((string) $resultados->items()[0]->codigo_reserva)->toBe((string) $reserva1->codigoReserva);

    $resultados = $this->reservaService->buscar('Teste', 10);
    expect($resultados->total())->toBe(1);
});
