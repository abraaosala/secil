<?php

declare(strict_types=1);

use App\Domain\Passageiros\Entities\Bagagem;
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
use App\Domain\Shared\ValueObjects\ValorAOA;
use App\Infrastructure\Persistence\Eloquent\Auth\User as EloquentUser;
use App\Infrastructure\Persistence\Eloquent\Passageiros\Bagagem as EloquentBagagem;
use App\Infrastructure\Persistence\Eloquent\Passageiros\DocumentoPax as EloquentDocumentoPax;
use App\Infrastructure\Persistence\Eloquent\Passageiros\Passageiro as EloquentPassageiro;
use App\Infrastructure\Persistence\Eloquent\Passageiros\Passagem as EloquentPassagem;
use App\Infrastructure\Persistence\Eloquent\Passageiros\Reserva as EloquentReserva;
use Carbon\CarbonImmutable;

uses()->group('feature');

beforeEach(function (): void {
    EloquentBagagem::query()->delete();
    EloquentPassagem::query()->delete();
    EloquentDocumentoPax::query()->delete();
    EloquentReserva::query()->delete();
    EloquentPassageiro::query()->delete();
    EloquentUser::query()->delete();

    $passageiroRepo = new EloquentPassageiroRepository;
    $reservaRepo = new EloquentReservaRepository;
    $passagemRepo = new EloquentPassagemRepository;
    $bagagemRepo = new EloquentBagagemRepository;
    $documentoRepo = new EloquentDocumentoPaxRepository;

    $this->passageiroService = new PassageiroService($passageiroRepo, $documentoRepo);
    $this->reservaService = new ReservaService($reservaRepo, $passageiroRepo);
    $this->passagemService = new PassagemService($passagemRepo, $reservaRepo, $documentoRepo);
    $this->bagagemService = new BagagemService($bagagemRepo, $passagemRepo);
    $this->checkinService = new CheckinPassageiroService($passagemRepo, $documentoRepo, $bagagemRepo, $reservaRepo);

    $this->passageiro = $this->passageiroService->criar(
        nomeCompleto: 'Passageiro Bagagem',
        dataNascimento: CarbonImmutable::parse('1990-01-01'),
        telefone: '+244 900 000 000',
        email: 'bagagem@teste.com',
        nacionalidade: 'Angolana',
    );

    $this->reserva = $this->reservaService->criar(
        passageiroId: (string) $this->passageiro->id,
        partidaId: '1', // Fake partida ID - no FK constraint in DB
        valorTotal: ValorAOA::deKwanzas(100000),
        expiraEm: CarbonImmutable::now()->addDay(),
    );
    $this->reservaService->confirmar((string) $this->reserva->id, 'multicaixa');

    $this->documento = $this->passageiroService->adicionarDocumento(
        passageiroId: (string) $this->passageiro->id,
        tipo: TipoDocumentoAngola::bi(),
        numero: '001234567LA042',
        dataEmissao: CarbonImmutable::parse('2020-01-15'),
        dataValidade: CarbonImmutable::parse('2030-01-15'),
        orgaoEmissor: 'SME',
        arquivoPath: null,
    );
    $this->passageiroService->verificarDocumento((string) $this->documento->id);

    $this->passagem = $this->passagemService->emitirDeReserva(
        reservaId: (string) $this->reserva->id,
        classe: 'economica',
    );
    $this->passagemService->confirmar((string) $this->passagem->id);
});

test('bagagem: registrar bagagem em passagem', function (): void {
    $bagagem = $this->bagagemService->registrar(
        passagemId: (string) $this->passagem->id,
        tipo: 'mala',
        pesoKg: 23.5,
        dimensoes: '55x35x25',
        etiquetaRfid: 'RFID001',
    );

    expect($bagagem->id)->not->toBeNull();
    expect($bagagem->passagemId)->toBe((string) $this->passagem->id);
    expect($bagagem->tipo)->toBe('mala');
    expect($bagagem->pesoKg)->toBe(23.5);
    expect($bagagem->status)->toBe(Bagagem::STATUS_REGISTRADA);
});

test('bagagem: fluxo completo - registrar, embarcar, desembarcar, entregar', function (): void {
    $bagagem = $this->bagagemService->registrar(
        passagemId: (string) $this->passagem->id,
        tipo: 'mochila',
        pesoKg: 12.0,
    );

    expect($bagagem->status)->toBe(Bagagem::STATUS_REGISTRADA);

    // Embarcar
    $this->bagagemService->embarcar((string) $bagagem->id);
    $embarcada = $this->bagagemService->encontrar((string) $bagagem->id);
    expect($embarcada->status)->toBe(Bagagem::STATUS_EMBARCADA);

    // Desembarcar
    $this->bagagemService->desembarcar((string) $bagagem->id);
    $desembarcada = $this->bagagemService->encontrar((string) $bagagem->id);
    expect($desembarcada->status)->toBe(Bagagem::STATUS_DESEMBARCADA);

    // Entregar
    $this->bagagemService->entregar((string) $bagagem->id);
    $entregue = $this->bagagemService->encontrar((string) $bagagem->id);
    expect($entregue->status)->toBe(Bagagem::STATUS_ENTREGUE);
});

test('bagagem: marcar como extraviada', function (): void {
    $bagagem = $this->bagagemService->registrar(
        passagemId: (string) $this->passagem->id,
        tipo: 'caixa',
        pesoKg: 30.0,
    );

    $this->bagagemService->extraviar((string) $bagagem->id);

    $extraviada = $this->bagagemService->encontrar((string) $bagagem->id);
    expect($extraviada->status)->toBe(Bagagem::STATUS_EXTRAVIADA);
});

test('bagagem: calcular excesso classe económica (limite 20kg)', function (): void {
    $bagagem1 = $this->bagagemService->registrar(
        passagemId: (string) $this->passagem->id,
        tipo: 'mala',
        pesoKg: 28.0, // 8kg excesso sobre 20kg
    );
    $bagagem2 = $this->bagagemService->registrar(
        passagemId: (string) $this->passagem->id,
        tipo: 'mochila',
        pesoKg: 18.0, // sem excesso
    );

    $excessoTotal = $this->bagagemService->calcularExcessoTotal((string) $this->passagem->id);
    expect($excessoTotal)->toBe(8.0);
});

test('bagagem: calcular taxa de excesso (AOA 500/kg)', function (): void {
    $bagagem = $this->bagagemService->registrar(
        passagemId: (string) $this->passagem->id,
        tipo: 'mala',
        pesoKg: 30.0, // 10kg excesso sobre 20kg
    );

    $taxaTotal = $this->bagagemService->calcularTaxaExcessoTotal((string) $this->passagem->id);
    expect($taxaTotal->paraKwanzas())->toBe(5000.0); // 10kg * 500 AOA
});

test('bagagem: atualizar peso recalcula excesso', function (): void {
    $bagagem = $this->bagagemService->registrar(
        passagemId: (string) $this->passagem->id,
        tipo: 'mala',
        pesoKg: 20.0,
    );

    $excessoAntes = $this->bagagemService->calcularExcessoTotal((string) $this->passagem->id);
    expect($excessoAntes)->toBe(0.0);

    $this->bagagemService->atualizarPeso((string) $bagagem->id, 28.0);

    $excessoDepois = $this->bagagemService->calcularExcessoTotal((string) $this->passagem->id);
    expect($excessoDepois)->toBe(8.0);
});

test('bagagem: listar por passagem', function (): void {
    $this->bagagemService->registrar(passagemId: (string) $this->passagem->id, tipo: 'mala', pesoKg: 20);
    $this->bagagemService->registrar(passagemId: (string) $this->passagem->id, tipo: 'mochila', pesoKg: 10);

    $bagagens = $this->bagagemService->listarPorPassagem((string) $this->passagem->id);
    expect($bagagens)->toHaveCount(2);
});
