<?php

declare(strict_types=1);

use App\Domain\Navios\Entities\Navio;
use App\Domain\Navios\Repositories\EloquentNavioRepository;
use App\Domain\Navios\Services\NavioService;
use App\Domain\Shared\DomainException;
use App\Domain\Shared\ValueObjects\ValorAOA;
use App\Domain\Viagens\Entities\Viagem;
use App\Domain\Viagens\Repositories\EloquentViagemRepository;
use App\Domain\Viagens\Services\ViagemService;
use App\Infrastructure\Persistence\Eloquent\Navios\Navio as EloquentNavio;
use App\Infrastructure\Persistence\Eloquent\Navios\RequisitoTripulacaoMinima as EloquentRequisito;
use App\Infrastructure\Persistence\Eloquent\Navios\TripulacaoEmbarcada as EloquentTripulante;
use App\Infrastructure\Persistence\Eloquent\Navios\Viagem as EloquentViagem;
use Carbon\CarbonImmutable;

uses()->group('feature');

beforeEach(function (): void {
    // Clean up in FK-safe order: filhos antes de pais
    EloquentTripulante::query()->delete();
    EloquentRequisito::query()->delete();
    EloquentViagem::query()->delete();
    EloquentNavio::query()->delete();

    $this->navioService = new NavioService(new EloquentNavioRepository);
    $this->viagemService = new ViagemService(
        new EloquentViagemRepository,
        new EloquentNavioRepository,
    );

    // Criar navio ativo
    $this->navio = $this->navioService->criar(
        nome: 'Ferry Teste',
        imo: '9074729',
        capacidadePassageiros: 300,
        capacidadeTripulacao: 20,
    );
});

test('viagem: criar, listar, encontrar', function (): void {
    $dataPartida = CarbonImmutable::now()->addDays(2)->setTime(8, 0);
    $dataChegada = $dataPartida->copy()->addHours(6);

    $viagem = $this->viagemService->criar(
        codigo: 'VIA-001',
        navioId: (string) $this->navio->id,
        portoOrigemId: '1', // Luanda
        portoDestinoId: '2', // Lobito
        dataPartida: $dataPartida,
        dataChegadaPrevista: $dataChegada,
        tarifaEconomica: ValorAOA::deKwanzas(50000),
        tarifaExecutiva: ValorAOA::deKwanzas(100000),
        observacoes: 'Viagem de teste',
    );

    expect($viagem->id)->not->toBeNull();
    expect($viagem->codigo)->toBe('VIA-001');
    expect($viagem->navioId)->toBe((string) $this->navio->id);
    expect($viagem->status)->toBe(Viagem::STATUS_PROGRAMADA);
    expect($viagem->valorTarifaEconomica()->paraKwanzas())->toBe(50000.0);
    expect($viagem->tarifaExecutiva?->paraKwanzas())->toBe(100000.0);

    // List
    $listadas = $this->viagemService->listar(10);
    expect($listadas->total())->toBe(1);

    // Find
    $encontrada = $this->viagemService->encontrar((string) $viagem->id);
    expect($encontrada)->not->toBeNull();
    expect($encontrada->codigo)->toBe('VIA-001');

    // Find by codigo
    $porCodigo = $this->viagemService->encontrarPorCodigo('VIA-001');
    expect($porCodigo)->not->toBeNull();
    expect($porCodigo->id)->toBe((string) $viagem->id);
});

test('viagem: validar portos diferentes', function (): void {
    $dataPartida = CarbonImmutable::now()->addDays(2);

    expect(fn () => $this->viagemService->criar(
        codigo: 'VIA-002',
        navioId: (string) $this->navio->id,
        portoOrigemId: '1',
        portoDestinoId: '1', // Mesmo porto
        dataPartida: $dataPartida,
        dataChegadaPrevista: null,
        tarifaEconomica: ValorAOA::deKwanzas(50000),
    ))->toThrow(DomainException::class);
});

test('viagem: validar data futura', function (): void {
    expect(fn () => $this->viagemService->criar(
        codigo: 'VIA-003',
        navioId: (string) $this->navio->id,
        portoOrigemId: '1',
        portoDestinoId: '2',
        dataPartida: CarbonImmutable::now()->subHour(), // Passado
        dataChegadaPrevista: null,
        tarifaEconomica: ValorAOA::deKwanzas(50000),
    ))->toThrow(DomainException::class);
});

test('viagem: validar navio pode operar', function (): void {
    // Navio em manutenção
    $navioManut = $this->navioService->criar(nome: 'Manut', capacidadePassageiros: 100);
    $this->navioService->alterarStatus((string) $navioManut->id, Navio::STATUS_MANUTENCAO);

    $dataPartida = CarbonImmutable::now()->addDays(2);

    expect(fn () => $this->viagemService->criar(
        codigo: 'VIA-004',
        navioId: (string) $navioManut->id,
        portoOrigemId: '1',
        portoDestinoId: '2',
        dataPartida: $dataPartida,
        dataChegadaPrevista: null,
        tarifaEconomica: ValorAOA::deKwanzas(50000),
    ))->toThrow(DomainException::class);
});

test('viagem: fluxo de status - programada -> checkin -> embarque -> partida -> transito -> chegada -> concluida', function (): void {
    $dataPartida = CarbonImmutable::now()->addDays(2);
    $viagem = $this->viagemService->criar(
        codigo: 'VIA-005',
        navioId: (string) $this->navio->id,
        portoOrigemId: '1',
        portoDestinoId: '2',
        dataPartida: $dataPartida,
        dataChegadaPrevista: $dataPartida->copy()->addHours(6),
        tarifaEconomica: ValorAOA::deKwanzas(50000),
    );

    expect($viagem->status)->toBe(Viagem::STATUS_PROGRAMADA);

    // Abrir check-in
    $this->viagemService->abrirCheckin((string) $viagem->id);
    $v = $this->viagemService->encontrar((string) $viagem->id);
    expect($v->status)->toBe(Viagem::STATUS_CHECKIN_ABERTO);

    // Iniciar embarque
    $this->viagemService->iniciarEmbarque((string) $viagem->id);
    $v = $this->viagemService->encontrar((string) $viagem->id);
    expect($v->status)->toBe(Viagem::STATUS_EMBARCANDO);

    // Partir
    $this->viagemService->partir((string) $viagem->id);
    $v = $this->viagemService->encontrar((string) $viagem->id);
    expect($v->status)->toBe(Viagem::STATUS_PARTIDA);

    // Em trânsito
    $this->viagemService->emTransito((string) $viagem->id);
    $v = $this->viagemService->encontrar((string) $viagem->id);
    expect($v->status)->toBe(Viagem::STATUS_EM_TRANSITO);

    // Chegar
    $this->viagemService->chegar((string) $viagem->id);
    $v = $this->viagemService->encontrar((string) $viagem->id);
    expect($v->status)->toBe(Viagem::STATUS_CHEGADA);
    expect($v->dataChegadaReal)->not->toBeNull();

    // Concluir
    $this->viagemService->concluir((string) $viagem->id);
    $v = $this->viagemService->encontrar((string) $viagem->id);
    expect($v->status)->toBe(Viagem::STATUS_CONCLUIDA);
    expect($v->isFinalizada())->toBeTrue();
});

test('viagem: cancelar', function (): void {
    $dataPartida = CarbonImmutable::now()->addDays(2);
    $viagem = $this->viagemService->criar(
        codigo: 'VIA-006',
        navioId: (string) $this->navio->id,
        portoOrigemId: '1',
        portoDestinoId: '2',
        dataPartida: $dataPartida,
        dataChegadaPrevista: null,
        tarifaEconomica: ValorAOA::deKwanzas(50000),
    );

    $this->viagemService->cancelar((string) $viagem->id);

    $cancelada = $this->viagemService->encontrar((string) $viagem->id);
    expect($cancelada->status)->toBe(Viagem::STATUS_CANCELADA);
    expect($cancelada->isFinalizada())->toBeTrue();
});

test('viagem: não pode cancelar após chegada', function (): void {
    $dataPartida = CarbonImmutable::now()->addDays(2);
    $viagem = $this->viagemService->criar(
        codigo: 'VIA-007',
        navioId: (string) $this->navio->id,
        portoOrigemId: '1',
        portoDestinoId: '2',
        dataPartida: $dataPartida,
        dataChegadaPrevista: null,
        tarifaEconomica: ValorAOA::deKwanzas(50000),
    );

    // Avançar até chegada
    $this->viagemService->abrirCheckin((string) $viagem->id);
    $this->viagemService->iniciarEmbarque((string) $viagem->id);
    $this->viagemService->partir((string) $viagem->id);
    $this->viagemService->emTransito((string) $viagem->id);
    $this->viagemService->chegar((string) $viagem->id);

    expect(fn () => $this->viagemService->cancelar((string) $viagem->id))
        ->toThrow(DomainException::class);
});

test('viagem: listar por status', function (): void {
    $dataPartida = CarbonImmutable::now()->addDays(2);
    $this->viagemService->criar(codigo: 'VIA-010', navioId: (string) $this->navio->id, portoOrigemId: '1', portoDestinoId: '2', dataPartida: $dataPartida, dataChegadaPrevista: null, tarifaEconomica: ValorAOA::deKwanzas(50000));

    $navio2 = $this->navioService->criar(nome: 'Navio2', capacidadePassageiros: 100);
    $this->viagemService->criar(codigo: 'VIA-011', navioId: (string) $navio2->id, portoOrigemId: '1', portoDestinoId: '2', dataPartida: $dataPartida->copy()->addDay(), dataChegadaPrevista: null, tarifaEconomica: ValorAOA::deKwanzas(50000));
    $this->viagemService->abrirCheckin((string) $this->viagemService->encontrarPorCodigo('VIA-011')?->id ?? '');

    $programadas = $this->viagemService->listarPorStatus(Viagem::STATUS_PROGRAMADA);
    $checkinAbertos = $this->viagemService->listarPorStatus(Viagem::STATUS_CHECKIN_ABERTO);

    expect($programadas)->toHaveCount(1);
    expect($checkinAbertos)->toHaveCount(1);
});

test('viagem: listar próximas', function (): void {
    $hoje = CarbonImmutable::now()->addHours(2);
    $amanha = CarbonImmutable::now()->addDays(1);
    $depois = CarbonImmutable::now()->addDays(3);

    $this->viagemService->criar(codigo: 'VIA-HOJE', navioId: (string) $this->navio->id, portoOrigemId: '1', portoDestinoId: '2', dataPartida: $hoje, dataChegadaPrevista: null, tarifaEconomica: ValorAOA::deKwanzas(50000));
    $this->viagemService->criar(codigo: 'VIA-AMANHA', navioId: (string) $this->navio->id, portoOrigemId: '1', portoDestinoId: '2', dataPartida: $amanha, dataChegadaPrevista: null, tarifaEconomica: ValorAOA::deKwanzas(50000));
    $this->viagemService->criar(codigo: 'VIA-DEPOIS', navioId: (string) $this->navio->id, portoOrigemId: '1', portoDestinoId: '2', dataPartida: $depois, dataChegadaPrevista: null, tarifaEconomica: ValorAOA::deKwanzas(50000));

    $proximas = $this->viagemService->listarProximas(5);
    expect($proximas)->toHaveCount(3);
    expect($proximas[0]->codigo)->toBe('VIA-HOJE');
});

test('viagem: atualizar', function (): void {
    $dataPartida = CarbonImmutable::now()->addDays(2);
    $viagem = $this->viagemService->criar(
        codigo: 'VIA-012',
        navioId: (string) $this->navio->id,
        portoOrigemId: '1',
        portoDestinoId: '2',
        dataPartida: $dataPartida,
        dataChegadaPrevista: null,
        tarifaEconomica: ValorAOA::deKwanzas(50000),
    );

    $novaData = $dataPartida->copy()->addHours(2)->startOfSecond();
    $atualizada = new Viagem(
        id: $viagem->id,
        codigo: 'VIA-012-ATUALIZADA',
        navioId: $viagem->navioId,
        portoOrigemId: $viagem->portoOrigemId,
        portoDestinoId: $viagem->portoDestinoId,
        dataPartida: $novaData,
        dataChegadaPrevista: $viagem->dataChegadaPrevista,
        dataChegadaReal: $viagem->dataChegadaReal,
        status: $viagem->status,
        tarifaEconomica: ValorAOA::deKwanzas(60000),
        tarifaExecutiva: ValorAOA::deKwanzas(120000),
        observacoes: 'Atualizada',
        createdAt: $viagem->createdAt,
        updatedAt: CarbonImmutable::now(),
    );

    $this->viagemService->atualizar($atualizada);

    $encontrada = $this->viagemService->encontrar((string) $viagem->id);
    expect($encontrada->codigo)->toBe('VIA-012-ATUALIZADA');
    expect($encontrada->dataPartida)->toEqual($novaData);
    expect($encontrada->valorTarifaEconomica()->paraKwanzas())->toBe(60000.0);
});

test('viagem: não pode atualizar finalizada', function (): void {
    $dataPartida = CarbonImmutable::now()->addDays(2);
    $viagem = $this->viagemService->criar(
        codigo: 'VIA-013',
        navioId: (string) $this->navio->id,
        portoOrigemId: '1',
        portoDestinoId: '2',
        dataPartida: $dataPartida,
        dataChegadaPrevista: null,
        tarifaEconomica: ValorAOA::deKwanzas(50000),
    );

    $this->viagemService->abrirCheckin((string) $viagem->id);
    $this->viagemService->iniciarEmbarque((string) $viagem->id);
    $this->viagemService->partir((string) $viagem->id);
    $this->viagemService->emTransito((string) $viagem->id);
    $this->viagemService->chegar((string) $viagem->id);
    $this->viagemService->concluir((string) $viagem->id);

    $atualizada = new Viagem(
        id: $viagem->id,
        codigo: 'VIA-013-NOVA',
        navioId: $viagem->navioId,
        portoOrigemId: $viagem->portoOrigemId,
        portoDestinoId: $viagem->portoDestinoId,
        dataPartida: $viagem->dataPartida,
        dataChegadaPrevista: $viagem->dataChegadaPrevista,
        dataChegadaReal: $viagem->dataChegadaReal,
        status: $viagem->status,
        tarifaEconomica: $viagem->tarifaEconomica,
        tarifaExecutiva: $viagem->tarifaExecutiva,
        observacoes: 'Nova',
        createdAt: $viagem->createdAt,
        updatedAt: CarbonImmutable::now(),
    );

    expect(fn () => $this->viagemService->atualizar($atualizada))
        ->toThrow(DomainException::class);
});

test('viagem: contadores', function (): void {
    $dataPartida = CarbonImmutable::now()->addDays(2);
    $this->viagemService->criar(codigo: 'VIA-C1', navioId: (string) $this->navio->id, portoOrigemId: '1', portoDestinoId: '2', dataPartida: $dataPartida, dataChegadaPrevista: null, tarifaEconomica: ValorAOA::deKwanzas(50000));
    $v2 = $this->viagemService->criar(codigo: 'VIA-C2', navioId: (string) $this->navio->id, portoOrigemId: '1', portoDestinoId: '2', dataPartida: $dataPartida->copy()->addDay(), dataChegadaPrevista: null, tarifaEconomica: ValorAOA::deKwanzas(50000));
    $this->viagemService->abrirCheckin((string) $v2->id);
    $v3 = $this->viagemService->criar(codigo: 'VIA-C3', navioId: (string) $this->navio->id, portoOrigemId: '1', portoDestinoId: '2', dataPartida: $dataPartida->copy()->addDays(2), dataChegadaPrevista: null, tarifaEconomica: ValorAOA::deKwanzas(50000));
    $this->viagemService->cancelar((string) $v3->id);

    expect($this->viagemService->total())->toBe(3);
    expect($this->viagemService->totalPorStatus(Viagem::STATUS_PROGRAMADA))->toBe(1);
    expect($this->viagemService->totalPorStatus(Viagem::STATUS_CHECKIN_ABERTO))->toBe(1);
    expect($this->viagemService->totalPorStatus(Viagem::STATUS_CANCELADA))->toBe(1);
});
