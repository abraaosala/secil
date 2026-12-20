<?php

declare(strict_types=1);

use App\Domain\Navios\Entities\Navio;
use App\Domain\Navios\Repositories\EloquentNavioRepository;
use App\Domain\Navios\Services\NavioService;
use App\Domain\Shared\DomainException;
use App\Infrastructure\Persistence\Eloquent\Navios\Navio as EloquentNavio;
use App\Infrastructure\Persistence\Eloquent\Navios\RequisitoTripulacaoMinima as EloquentRequisito;
use App\Infrastructure\Persistence\Eloquent\Navios\TripulacaoEmbarcada as EloquentTripulante;
use App\Infrastructure\Persistence\Eloquent\Navios\Viagem as EloquentViagem;

uses()->group('feature');

beforeEach(function (): void {
    // Clean up in FK-safe order: filhos antes de pais
    EloquentTripulante::query()->delete();
    EloquentRequisito::query()->delete();
    EloquentViagem::query()->delete();
    EloquentNavio::query()->delete();

    $this->navioService = new NavioService(new EloquentNavioRepository);
});

test('navio: criar, listar, encontrar, atualizar, deletar', function (): void {
    // Create
    $navio = $this->navioService->criar(
        nome: 'Teste Ferry',
        imo: '9074729',
        bandeira: 'Angola',
        tipo: 'ferry',
        capacidadePassageiros: 300,
        capacidadeTripulacao: 20,
        comprimentoM: 80.0,
        larguraM: 14.0,
        caladoM: 4.0,
        anoConstrucao: 2000,
        observacoes: 'Navio de teste',
    );

    expect($navio->id)->not->toBeNull();
    expect($navio->nome)->toBe('Teste Ferry');
    expect($navio->imoFormatado())->toBe('IMO 907 4729');
    expect($navio->podeOperar())->toBeTrue();

    // List
    $listados = $this->navioService->listar(10);
    expect($listados->total())->toBe(1);
    expect((string) $listados->items()[0]->id)->toBe((string) $navio->id);

    // Find
    $encontrado = $this->navioService->encontrar((string) $navio->id);
    expect($encontrado)->not->toBeNull();
    expect($encontrado->nome)->toBe('Teste Ferry');

    // Update
    $atualizado = $navio->comStatus(Navio::STATUS_MANUTENCAO);
    $this->navioService->atualizar($atualizado);

    $encontrado = $this->navioService->encontrar((string) $navio->id);
    expect($encontrado->status)->toBe(Navio::STATUS_MANUTENCAO);
    expect($encontrado->podeOperar())->toBeFalse();

    // Delete
    $this->navioService->deletar((string) $navio->id);
    $encontrado = $this->navioService->encontrar((string) $navio->id);
    expect($encontrado)->toBeNull();
});

test('navio: alterar status', function (): void {
    $navio = $this->navioService->criar(
        nome: 'Navio Status',
        capacidadePassageiros: 100,
    );

    expect($navio->estaAtivo())->toBeTrue();

    $this->navioService->alterarStatus((string) $navio->id, Navio::STATUS_MANUTENCAO);

    $emManutencao = $this->navioService->encontrar((string) $navio->id);
    expect($emManutencao->status)->toBe(Navio::STATUS_MANUTENCAO);
    expect($emManutencao->estaAtivo())->toBeFalse();

    $this->navioService->alterarStatus((string) $navio->id, Navio::STATUS_INATIVO);

    $inativo = $this->navioService->encontrar((string) $navio->id);
    expect($inativo->status)->toBe(Navio::STATUS_INATIVO);

    // Status inválido
    expect(fn () => $this->navioService->alterarStatus((string) $navio->id, 'inexistente'))
        ->toThrow(DomainException::class);
});

test('navio: buscar por termo', function (): void {
    $this->navioService->criar(nome: 'Ferry Luanda', capacidadePassageiros: 200);
    $this->navioService->criar(nome: 'Catamarã Lobito', capacidadePassageiros: 150, tipo: 'catamara');
    $this->navioService->criar(nome: 'Ferry Namibe', capacidadePassageiros: 300);

    $resultados = $this->navioService->buscar('Ferry', 10);
    expect($resultados->total())->toBe(2);

    $resultados = $this->navioService->buscar('Lobito', 10);
    expect($resultados->total())->toBe(1);
    expect($resultados->items()[0]->nome)->toBe('Catamarã Lobito');
});

test('navio: listar ativos', function (): void {
    $this->navioService->criar(nome: 'Ativo 1', capacidadePassageiros: 100);
    $navioManut = $this->navioService->criar(nome: 'Manut', capacidadePassageiros: 100);
    $this->navioService->alterarStatus((string) $navioManut->id, Navio::STATUS_MANUTENCAO);
    $navioInat = $this->navioService->criar(nome: 'Inativo', capacidadePassageiros: 100);
    $this->navioService->alterarStatus((string) $navioInat->id, Navio::STATUS_INATIVO);

    $ativos = $this->navioService->listarAtivos();
    expect($ativos)->toHaveCount(1);
    expect($ativos[0]->nome)->toBe('Ativo 1');
});

test('navio: validar IMO checksum', function (): void {
    // IMO válido
    $valido = $this->navioService->criar(
        nome: 'IMO Valido',
        imo: '9074729',
        capacidadePassageiros: 100,
    );
    expect($valido->imoFormatado())->toBe('IMO 907 4729');

    // IMO inválido (checksum errado)
    expect(fn () => $this->navioService->criar(
        nome: 'IMO Invalido',
        imo: '9074720',
        capacidadePassageiros: 100,
    ))->toThrow(DomainException::class);

    // IMO com tamanho errado
    expect(fn () => $this->navioService->criar(
        nome: 'IMO Curto',
        imo: '12345',
        capacidadePassageiros: 100,
    ))->toThrow(DomainException::class);
});

test('navio: não pode operar se capacidade zero', function (): void {
    $navio = $this->navioService->criar(
        nome: 'Sem Capacidade',
        capacidadePassageiros: 0,
    );
    expect($navio->podeOperar())->toBeFalse();
});

test('navio: total e total ativos', function (): void {
    $this->navioService->criar(nome: 'N1', capacidadePassageiros: 100);
    $n2 = $this->navioService->criar(nome: 'N2', capacidadePassageiros: 100);
    $this->navioService->alterarStatus((string) $n2->id, Navio::STATUS_MANUTENCAO);
    $n3 = $this->navioService->criar(nome: 'N3', capacidadePassageiros: 100);
    $this->navioService->alterarStatus((string) $n3->id, Navio::STATUS_INATIVO);

    expect($this->navioService->total())->toBe(3);
    expect($this->navioService->totalAtivos())->toBe(1);
});
