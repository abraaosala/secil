<?php

declare(strict_types=1);

use App\Domain\Navios\Repositories\EloquentNavioRepository;
use App\Domain\Navios\Services\NavioService;
use App\Domain\Shared\DomainException;
use App\Domain\Shared\ValueObjects\ValorAOA;
use App\Domain\TripulacaoMinima\Entities\RequisitoTripulacaoMinima;
use App\Domain\TripulacaoMinima\Repositories\EloquentTripulacaoMinimaRepository;
use App\Domain\TripulacaoMinima\Services\TripulacaoMinimaService;
use App\Domain\Viagens\Repositories\EloquentViagemRepository;
use App\Domain\Viagens\Services\ViagemService;
use App\Infrastructure\Persistence\Eloquent\Navios\Navio as EloquentNavio;
use App\Infrastructure\Persistence\Eloquent\Navios\RequisitoTripulacaoMinima as EloquentRequisito;
use App\Infrastructure\Persistence\Eloquent\Navios\TripulacaoEmbarcada as EloquentTripulante;
use App\Infrastructure\Persistence\Eloquent\Navios\Viagem as EloquentViagem;
use Carbon\CarbonImmutable;

uses()->group('feature');

beforeEach(function (): void {
    EloquentTripulante::query()->delete();
    EloquentRequisito::query()->delete();
    EloquentViagem::query()->delete();
    EloquentNavio::query()->delete();

    $this->navioService = new NavioService(new EloquentNavioRepository);
    $this->viagemService = new ViagemService(
        new EloquentViagemRepository,
        new EloquentNavioRepository,
    );
    $this->tripulacaoService = new TripulacaoMinimaService(
        new EloquentTripulacaoMinimaRepository,
        new EloquentNavioRepository,
        new EloquentViagemRepository,
    );

    // Navio ativo com requisitos
    $this->navio = $this->navioService->criar(
        nome: 'Ferry Tripulacao',
        imo: '9074729',
        capacidadePassageiros: 300,
        capacidadeTripulacao: 20,
    );

    // Requisitos INAMAR
    $this->tripulacaoService->definirRequisito((string) $this->navio->id, 'comandante', 1, true);
    $this->tripulacaoService->definirRequisito((string) $this->navio->id, 'imediato', 1, true);
    $this->tripulacaoService->definirRequisito((string) $this->navio->id, 'chefe_de_maquinas', 1, true);
    $this->tripulacaoService->definirRequisito((string) $this->navio->id, 'marinheiro', 3, true);
    $this->tripulacaoService->definirRequisito((string) $this->navio->id, 'motorista', 2, true);
    $this->tripulacaoService->definirRequisito((string) $this->navio->id, 'cozinheiro', 1, false);

    // Viagem
    $this->viagem = $this->viagemService->criar(
        codigo: 'TRIP-001',
        navioId: (string) $this->navio->id,
        portoOrigemId: '1',
        portoDestinoId: '2',
        dataPartida: CarbonImmutable::now()->addDays(2),
        dataChegadaPrevista: null,
        tarifaEconomica: ValorAOA::deKwanzas(50000),
    );
});

test('tripulacao: definir e listar requisitos', function (): void {
    $requisitos = $this->tripulacaoService->listarRequisitos((string) $this->navio->id);

    expect($requisitos)->toHaveCount(6);

    $cargos = array_map(fn (RequisitoTripulacaoMinima $r) => $r->cargo, $requisitos);
    expect($cargos)->toContain('comandante');
    expect($cargos)->toContain('marinheiro');

    // Verificar obrigatoriedade
    $comandante = array_values(array_filter($requisitos, fn ($r) => $r->cargo === 'comandante'))[0];
    expect($comandante->obrigatorioInamar)->toBeTrue();
    expect($comandante->quantidadeMinima)->toBe(1);

    $cozinheiro = array_values(array_filter($requisitos, fn ($r) => $r->cargo === 'cozinheiro'))[0];
    expect($cozinheiro->obrigatorioInamar)->toBeFalse();
});

test('tripulacao: adicionar tripulantes', function (): void {
    $t1 = $this->tripulacaoService->adicionarTripulante(
        viagemId: (string) $this->viagem->id,
        cargo: 'comandante',
        nomeCompleto: 'Capitão João Silva',
        numeroRegistro: 'REG-001',
        documentoTipo: 'CDC',
        documentoNumero: 'CDC123456',
        documentoValidade: CarbonImmutable::now()->addYears(2),
    );

    $t2 = $this->tripulacaoService->adicionarTripulante(
        viagemId: (string) $this->viagem->id,
        cargo: 'marinheiro',
        nomeCompleto: 'Marinheiro Pedro',
        numeroRegistro: 'REG-002',
        documentoTipo: 'CDC',
        documentoNumero: 'CDC654321',
        documentoValidade: CarbonImmutable::now()->addYear(),
    );

    $tripulantes = $this->tripulacaoService->listarTripulantes((string) $this->viagem->id);
    expect($tripulantes)->toHaveCount(2);
    expect($tripulantes[0]->nomeCompleto)->toBe('Capitão João Silva');
    expect($tripulantes[1]->cargo)->toBe('marinheiro');
});

test('tripulacao: validar tripulante (INAMAR)', function (): void {
    $t = $this->tripulacaoService->adicionarTripulante(
        viagemId: (string) $this->viagem->id,
        cargo: 'comandante',
        nomeCompleto: 'Capitão Teste',
        numeroRegistro: 'REG-001',
        documentoTipo: 'CDC',
        documentoNumero: 'CDC123456',
        documentoValidade: CarbonImmutable::now()->addYears(2),
    );

    expect($t->validadoInamar)->toBeFalse();

    $validado = $this->tripulacaoService->validarTripulante((string) $t->id, 'Inspetor INAMAR');

    expect($validado->validadoInamar)->toBeTrue();
    expect($validado->validadoPor)->toBe('Inspetor INAMAR');
    expect($validado->validadoEm)->not->toBeNull();
});

test('tripulacao: não validar sem documento', function (): void {
    $t = $this->tripulacaoService->adicionarTripulante(
        viagemId: (string) $this->viagem->id,
        cargo: 'marinheiro',
        nomeCompleto: 'Sem Documento',
    );

    expect(fn () => $this->tripulacaoService->validarTripulante((string) $t->id, 'Inspetor'))
        ->toThrow(DomainException::class);
});

test('tripulacao: não validar com documento vencido', function (): void {
    $t = $this->tripulacaoService->adicionarTripulante(
        viagemId: (string) $this->viagem->id,
        cargo: 'motorista',
        nomeCompleto: 'Documento Vencido',
        numeroRegistro: 'REG-003',
        documentoTipo: 'CDC',
        documentoNumero: 'CDC999999',
        documentoValidade: CarbonImmutable::now()->subDays(10), // Vencido
    );

    expect(fn () => $this->tripulacaoService->validarTripulante((string) $t->id, 'Inspetor'))
        ->toThrow(DomainException::class);
});

test('tripulacao: listar pendentes validação', function (): void {
    $this->tripulacaoService->adicionarTripulante(
        viagemId: (string) $this->viagem->id,
        cargo: 'comandante',
        nomeCompleto: 'Pendente 1',
        documentoTipo: 'CDC',
        documentoNumero: 'CDC111111',
        documentoValidade: CarbonImmutable::now()->addYear(),
    );

    $t2 = $this->tripulacaoService->adicionarTripulante(
        viagemId: (string) $this->viagem->id,
        cargo: 'imediato',
        nomeCompleto: 'Pendente 2',
        documentoTipo: 'CDC',
        documentoNumero: 'CDC222222',
        documentoValidade: CarbonImmutable::now()->addYear(),
    );

    $this->tripulacaoService->validarTripulante((string) $t2->id, 'Inspetor');

    $pendentes = $this->tripulacaoService->listarPendentesValidacao((string) $this->viagem->id);
    expect($pendentes)->toHaveCount(1);
    expect($pendentes[0]->nomeCompleto)->toBe('Pendente 1');
});

test('tripulacao: validar tripulação mínima - completa', function (): void {
    // Adicionar todos os tripulantes necessários
    $this->tripulacaoService->adicionarTripulante(
        viagemId: (string) $this->viagem->id,
        cargo: 'comandante',
        nomeCompleto: 'Cmd Silva',
        documentoTipo: 'CDC',
        documentoNumero: 'CDC000001',
        documentoValidade: CarbonImmutable::now()->addYears(2),
    );
    $this->tripulacaoService->adicionarTripulante(
        viagemId: (string) $this->viagem->id,
        cargo: 'imediato',
        nomeCompleto: 'Imm Santos',
        documentoTipo: 'CDC',
        documentoNumero: 'CDC000002',
        documentoValidade: CarbonImmutable::now()->addYears(2),
    );
    $this->tripulacaoService->adicionarTripulante(
        viagemId: (string) $this->viagem->id,
        cargo: 'chefe_de_maquinas',
        nomeCompleto: 'Chef Maq',
        documentoTipo: 'CDC',
        documentoNumero: 'CDC000003',
        documentoValidade: CarbonImmutable::now()->addYears(2),
    );
    $this->tripulacaoService->adicionarTripulante(
        viagemId: (string) $this->viagem->id,
        cargo: 'marinheiro',
        nomeCompleto: 'Mar 1',
        documentoTipo: 'CDC',
        documentoNumero: 'CDC000004',
        documentoValidade: CarbonImmutable::now()->addYear(),
    );
    $this->tripulacaoService->adicionarTripulante(
        viagemId: (string) $this->viagem->id,
        cargo: 'marinheiro',
        nomeCompleto: 'Mar 2',
        documentoTipo: 'CDC',
        documentoNumero: 'CDC000005',
        documentoValidade: CarbonImmutable::now()->addYear(),
    );
    $this->tripulacaoService->adicionarTripulante(
        viagemId: (string) $this->viagem->id,
        cargo: 'marinheiro',
        nomeCompleto: 'Mar 3',
        documentoTipo: 'CDC',
        documentoNumero: 'CDC000006',
        documentoValidade: CarbonImmutable::now()->addYear(),
    );
    $this->tripulacaoService->adicionarTripulante(
        viagemId: (string) $this->viagem->id,
        cargo: 'motorista',
        nomeCompleto: 'Mot 1',
        documentoTipo: 'CDC',
        documentoNumero: 'CDC000007',
        documentoValidade: CarbonImmutable::now()->addYear(),
    );
    $this->tripulacaoService->adicionarTripulante(
        viagemId: (string) $this->viagem->id,
        cargo: 'motorista',
        nomeCompleto: 'Mot 2',
        documentoTipo: 'CDC',
        documentoNumero: 'CDC000008',
        documentoValidade: CarbonImmutable::now()->addYear(),
    );

    // Validar todos
    $tripulantes = $this->tripulacaoService->listarTripulantes((string) $this->viagem->id);
    foreach ($tripulantes as $t) {
        $this->tripulacaoService->validarTripulante((string) $t->id, 'Inspetor INAMAR');
    }

    $validacao = $this->tripulacaoService->validarTripulacaoMinima((string) $this->viagem->id);

    expect($validacao['valido'])->toBeTrue();
    expect($validacao['pode_partir'])->toBeFalse(); // Viagem ainda em programada
    expect($validacao['total_validados'])->toBe(8);
    expect($validacao['motivos'])->toBeEmpty();
});

test('tripulacao: validar tripulação mínima - faltando comandante', function (): void {
    // Adicionar apenas marinheiros e motoristas (sem comandante, imediato, chefe máquinas)
    $this->tripulacaoService->adicionarTripulante(
        viagemId: (string) $this->viagem->id,
        cargo: 'marinheiro',
        nomeCompleto: 'Mar 1',
        documentoTipo: 'CDC',
        documentoNumero: 'CDC111111',
        documentoValidade: CarbonImmutable::now()->addYear(),
    );
    $this->tripulacaoService->adicionarTripulante(
        viagemId: (string) $this->viagem->id,
        cargo: 'marinheiro',
        nomeCompleto: 'Mar 2',
        documentoTipo: 'CDC',
        documentoNumero: 'CDC222222',
        documentoValidade: CarbonImmutable::now()->addYear(),
    );
    $this->tripulacaoService->adicionarTripulante(
        viagemId: (string) $this->viagem->id,
        cargo: 'marinheiro',
        nomeCompleto: 'Mar 3',
        documentoTipo: 'CDC',
        documentoNumero: 'CDC333333',
        documentoValidade: CarbonImmutable::now()->addYear(),
    );
    $this->tripulacaoService->adicionarTripulante(
        viagemId: (string) $this->viagem->id,
        cargo: 'motorista',
        nomeCompleto: 'Mot 1',
        documentoTipo: 'CDC',
        documentoNumero: 'CDC444444',
        documentoValidade: CarbonImmutable::now()->addYear(),
    );
    $this->tripulacaoService->adicionarTripulante(
        viagemId: (string) $this->viagem->id,
        cargo: 'motorista',
        nomeCompleto: 'Mot 2',
        documentoTipo: 'CDC',
        documentoNumero: 'CDC555555',
        documentoValidade: CarbonImmutable::now()->addYear(),
    );

    $tripulantes = $this->tripulacaoService->listarTripulantes((string) $this->viagem->id);
    foreach ($tripulantes as $t) {
        $this->tripulacaoService->validarTripulante((string) $t->id, 'Inspetor');
    }

    $validacao = $this->tripulacaoService->validarTripulacaoMinima((string) $this->viagem->id);

    expect($validacao['valido'])->toBeFalse();
    expect($validacao['motivos'])->not->toBeEmpty();
    expect($validacao['pode_partir'])->toBeFalse();

    // Verificar que menciona comandante
    $motivosStr = implode(' ', $validacao['motivos']);
    expect($motivosStr)->toContain('comandante');
});

test('tripulacao: validar tripulação mínima - sem requisitos definidos', function (): void {
    // Navio sem requisitos
    $navioSemReq = $this->navioService->criar(nome: 'Sem Requisitos', capacidadePassageiros: 100);
    $viagemSemReq = $this->viagemService->criar(
        codigo: 'TRIP-SEM',
        navioId: (string) $navioSemReq->id,
        portoOrigemId: '1',
        portoDestinoId: '2',
        dataPartida: CarbonImmutable::now()->addDays(2),
        dataChegadaPrevista: null,
        tarifaEconomica: ValorAOA::deKwanzas(50000),
    );

    $validacao = $this->tripulacaoService->validarTripulacaoMinima((string) $viagemSemReq->id);

    expect($validacao['valido'])->toBeFalse();
    expect($validacao['motivos'][0])->toContain('requisitos de tripulação mínima definidos');
});

test('tripulacao: garantir tripulação para partida - lança se incompleta', function (): void {
    $this->tripulacaoService->adicionarTripulante(
        viagemId: (string) $this->viagem->id,
        cargo: 'marinheiro',
        nomeCompleto: 'Apenas Um',
        documentoTipo: 'CDC',
        documentoNumero: 'CDC999999',
        documentoValidade: CarbonImmutable::now()->addYear(),
    );

    $t = $this->tripulacaoService->listarTripulantes((string) $this->viagem->id)[0];
    $this->tripulacaoService->validarTripulante((string) $t->id, 'Inspetor');

    // Avançar viagem para status de embarque
    $this->viagemService->abrirCheckin((string) $this->viagem->id);
    $this->viagemService->iniciarEmbarque((string) $this->viagem->id);

    expect(fn () => $this->tripulacaoService->garantirTripulacaoParaPartida((string) $this->viagem->id))
        ->toThrow(DomainException::class);
});

test('tripulacao: garantir tripulação para partida - passa se completa', function (): void {
    // Adicionar tripulação completa e validar
    $cargosObrigatorios = ['comandante', 'imediato', 'chefe_de_maquinas', 'marinheiro', 'marinheiro', 'marinheiro', 'motorista', 'motorista'];
    foreach ($cargosObrigatorios as $i => $cargo) {
        $t = $this->tripulacaoService->adicionarTripulante(
            viagemId: (string) $this->viagem->id,
            cargo: $cargo,
            nomeCompleto: ucfirst($cargo).' '.($i + 1),
            documentoTipo: 'CDC',
            documentoNumero: 'CDC'.str_pad((string) ($i + 1), 6, '0', STR_PAD_LEFT),
            documentoValidade: CarbonImmutable::now()->addYear(),
        );
        $this->tripulacaoService->validarTripulante((string) $t->id, 'Inspetor');
    }

    // Avançar viagem para status de embarque
    $this->viagemService->abrirCheckin((string) $this->viagem->id);
    $this->viagemService->iniciarEmbarque((string) $this->viagem->id);

    // Não deve lançar
    $this->tripulacaoService->garantirTripulacaoParaPartida((string) $this->viagem->id);
    expect(true)->toBeTrue();
});

test('tripulacao: remover tripulante', function (): void {
    $t = $this->tripulacaoService->adicionarTripulante(
        viagemId: (string) $this->viagem->id,
        cargo: 'marinheiro',
        nomeCompleto: 'Para Remover',
    );

    $this->tripulacaoService->removerTripulante((string) $t->id);

    $tripulantes = $this->tripulacaoService->listarTripulantes((string) $this->viagem->id);
    expect($tripulantes)->toHaveCount(0);
});
