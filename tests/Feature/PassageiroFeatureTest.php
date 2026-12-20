<?php

declare(strict_types=1);

use App\Domain\Auth\Repositories\EloquentUserRepository;
use App\Domain\Auth\Services\AuthService;
use App\Domain\Passageiros\Entities\Passageiro;
use App\Domain\Passageiros\Repositories\EloquentBagagemRepository;
use App\Domain\Passageiros\Repositories\EloquentDocumentoPaxRepository;
use App\Domain\Passageiros\Repositories\EloquentPassageiroRepository;
use App\Domain\Passageiros\Repositories\EloquentPassagemRepository;
use App\Domain\Passageiros\Repositories\EloquentReservaRepository;
use App\Domain\Passageiros\Services\BagagemService;
use App\Domain\Passageiros\Services\CheckinPassageiroService;
use App\Domain\Passageiros\Services\PassageiroService;
use App\Domain\Passageiros\Services\PassagemService;
use App\Domain\Passageiros\Services\ReservaService;
use App\Domain\Shared\ValueObjects\TipoDocumentoAngola;
use App\Infrastructure\Persistence\Eloquent\Auth\User as EloquentUser;
use App\Infrastructure\Persistence\Eloquent\Passageiros\Bagagem as EloquentBagagem;
use App\Infrastructure\Persistence\Eloquent\Passageiros\DocumentoPax as EloquentDocumentoPax;
use App\Infrastructure\Persistence\Eloquent\Passageiros\Passageiro as EloquentPassageiro;
use App\Infrastructure\Persistence\Eloquent\Passageiros\Passagem as EloquentPassagem;
use App\Infrastructure\Persistence\Eloquent\Passageiros\Reserva as EloquentReserva;
use Carbon\CarbonImmutable;

uses()->group('feature');

beforeEach(function (): void {
    // Clean up test data
    EloquentBagagem::query()->delete();
    EloquentPassagem::query()->delete();
    EloquentDocumentoPax::query()->delete();
    EloquentReserva::query()->delete();
    EloquentPassageiro::query()->delete();
    EloquentUser::query()->delete();

    // Create test user and login
    $this->user = (new EloquentUserRepository)->create('Test User', 'test@secil.co.ao', password_hash('password', PASSWORD_BCRYPT));
    $this->authService = new AuthService(new EloquentUserRepository);

    // Create services
    $this->passageiroService = new PassageiroService(
        new EloquentPassageiroRepository,
        new EloquentDocumentoPaxRepository,
    );
    $this->reservaService = new ReservaService(
        new EloquentReservaRepository,
        new EloquentPassageiroRepository,
    );
    $this->passagemService = new PassagemService(
        new EloquentPassagemRepository,
        new EloquentReservaRepository,
        new EloquentDocumentoPaxRepository,
    );
    $this->bagagemService = new BagagemService(
        new EloquentBagagemRepository,
        new EloquentPassagemRepository,
    );
    $this->checkinService = new CheckinPassageiroService(
        new EloquentPassagemRepository,
        new EloquentDocumentoPaxRepository,
        new EloquentBagagemRepository,
        new EloquentReservaRepository,
    );
});

test('passageiro: criar, listar, atualizar, deletar', function (): void {
    // Create
    $passageiro = $this->passageiroService->criar(
        nomeCompleto: 'João Silva',
        dataNascimento: CarbonImmutable::parse('1990-05-15'),
        telefone: '+244 912 345 678',
        email: 'joao.silva@example.com',
        nacionalidade: 'Angolana',
        necessidadesEspeciais: null,
    );

    expect($passageiro->id)->not->toBeNull();
    expect($passageiro->nomeCompleto)->toBe('João Silva');
    expect($passageiro->email)->toBe('joao.silva@example.com');

    // List - returns paginator with Eloquent models
    $listados = $this->passageiroService->listar(10);
    expect($listados->total())->toBe(1);
    expect((string) $listados->items()[0]->id)->toBe((string) $passageiro->id);

    // Find - returns domain entity
    $encontrado = $this->passageiroService->encontrar((string) $passageiro->id);
    expect($encontrado)->not->toBeNull();
    expect($encontrado->nomeCompleto)->toBe('João Silva');

    // Update
    $atualizado = new Passageiro(
        id: $passageiro->id,
        nomeCompleto: 'João Silva Santos',
        dataNascimento: CarbonImmutable::parse('1990-05-15'),
        telefone: '+244 912 345 678',
        email: 'joao.silva@example.com',
        nacionalidade: 'Angolana',
        necessidadesEspeciaisJson: null,
        createdAt: $passageiro->createdAt,
        updatedAt: CarbonImmutable::now(),
    );
    $this->passageiroService->atualizar($atualizado);

    $encontrado = $this->passageiroService->encontrar((string) $passageiro->id);
    expect($encontrado->nomeCompleto)->toBe('João Silva Santos');

    // Delete
    $this->passageiroService->deletar((string) $passageiro->id);
    $encontrado = $this->passageiroService->encontrar((string) $passageiro->id);
    expect($encontrado)->toBeNull();
});

test('passageiro: adicionar e verificar documento', function (): void {
    $passageiro = $this->passageiroService->criar(
        nomeCompleto: 'Maria Santos',
        dataNascimento: CarbonImmutable::parse('1985-03-20'),
        telefone: '+244 923 456 789',
        email: 'maria.santos@example.com',
        nacionalidade: 'Angolana',
    );

    // Adicionar documento BI
    $doc = $this->passageiroService->adicionarDocumento(
        passageiroId: (string) $passageiro->id,
        tipo: TipoDocumentoAngola::bi(),
        numero: '001234567LA042',
        dataEmissao: CarbonImmutable::parse('2020-01-15'),
        dataValidade: CarbonImmutable::parse('2030-01-15'),
        orgaoEmissor: 'SME',
        arquivoPath: null,
    );

    expect($doc->tipo->ehBi())->toBeTrue();
    expect($doc->verificado)->toBeFalse();

    // Verificar documento
    $this->passageiroService->verificarDocumento((string) $doc->id);

    $documentos = $this->passageiroService->listarDocumentos((string) $passageiro->id);
    expect($documentos[0]->verificado)->toBeTrue();
});

test('passageiro: busca por termo', function (): void {
    $this->passageiroService->criar(nomeCompleto: 'Ana Costa', email: 'ana@test.com');
    $this->passageiroService->criar(nomeCompleto: 'Bruno Dias', email: 'bruno@test.com');
    $this->passageiroService->criar(nomeCompleto: 'Carlos Eduardo', email: 'carlos@test.com');

    $resultados = $this->passageiroService->buscar('Costa', 10);
    expect($resultados->total())->toBe(1);
    expect($resultados->items()[0]->nome_completo)->toBe('Ana Costa');

    $resultados = $this->passageiroService->buscar('test.com', 10);
    expect($resultados->total())->toBe(3);
});
