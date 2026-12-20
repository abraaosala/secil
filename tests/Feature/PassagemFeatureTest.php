<?php

declare(strict_types=1);

use App\Domain\Passageiros\Repositories\EloquentBagagemRepository;
use App\Domain\Passageiros\Repositories\EloquentDocumentoPaxRepository;
use App\Domain\Passageiros\Repositories\EloquentPassageiroRepository;
use App\Domain\Passageiros\Repositories\EloquentPassagemRepository;
use App\Domain\Passageiros\Repositories\EloquentReservaRepository;
use App\Domain\Passageiros\Services\CheckinPassageiroService;
use App\Domain\Passageiros\Services\PassageiroService;
use App\Domain\Passageiros\Services\PassagemService;
use App\Domain\Passageiros\Services\ReservaService;
use App\Domain\Shared\Enums\StatusPassagem;
use App\Domain\Shared\ValueObjects\TipoDocumentoAngola;
use App\Domain\Shared\ValueObjects\ValorAOA;
use App\Infrastructure\Persistence\Eloquent\Auth\User as EloquentUser;
use App\Infrastructure\Persistence\Eloquent\Passageiros\DocumentoPax as EloquentDocumentoPax;
use App\Infrastructure\Persistence\Eloquent\Passageiros\Passageiro as EloquentPassageiro;
use App\Infrastructure\Persistence\Eloquent\Passageiros\Passagem as EloquentPassagem;
use App\Infrastructure\Persistence\Eloquent\Passageiros\Reserva as EloquentReserva;
use Carbon\CarbonImmutable;

uses()->group('feature');

beforeEach(function (): void {
    EloquentPassagem::query()->delete();
    EloquentDocumentoPax::query()->delete();
    EloquentReserva::query()->delete();
    EloquentPassageiro::query()->delete();
    EloquentUser::query()->delete();

    $passageiroRepo = new EloquentPassageiroRepository;
    $reservaRepo = new EloquentReservaRepository;
    $passagemRepo = new EloquentPassagemRepository;
    $documentoRepo = new EloquentDocumentoPaxRepository;

    $this->passageiroService = new PassageiroService($passageiroRepo, $documentoRepo);
    $this->reservaService = new ReservaService($reservaRepo, $passageiroRepo);
    $this->passagemService = new PassagemService($passagemRepo, $reservaRepo, $documentoRepo);
    $this->checkinService = new CheckinPassageiroService($passagemRepo, $documentoRepo, new EloquentBagagemRepository, $reservaRepo);

    $this->passageiro = $this->passageiroService->criar(
        nomeCompleto: 'Passageiro Teste',
        dataNascimento: CarbonImmutable::parse('1990-01-01'),
        telefone: '+244 900 000 000',
        email: 'passageiro@teste.com',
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
});

test('passagem: emitir de reserva confirmada', function (): void {
    $passagem = $this->passagemService->emitirDeReserva(
        reservaId: (string) $this->reserva->id,
        classe: 'economica',
        assentoCamarote: 'A12',
        tarifaId: null,
    );

    expect($passagem->id)->not->toBeNull();
    expect($passagem->status)->toBe(StatusPassagem::EMITIDA);
    expect($passagem->classe)->toBe('economica');
    expect($passagem->assentoCamarote)->toBe('A12');
    expect($passagem->qrCode)->not->toBeEmpty();
    expect($passagem->passageiroId)->toBe((string) $this->passageiro->id);
});

test('passagem: confirmar emitida', function (): void {
    $passagem = $this->passagemService->emitirDeReserva(
        reservaId: (string) $this->reserva->id,
        classe: 'executiva',
        assentoCamarote: 'B05',
    );

    expect($passagem->status)->toBe(StatusPassagem::EMITIDA);

    $this->passagemService->confirmar((string) $passagem->id);

    $confirmada = $this->passagemService->encontrar((string) $passagem->id);
    expect($confirmada->status)->toBe(StatusPassagem::CONFIRMADA);
});

test('passagem: check-in com documento verificado', function (): void {
    $passagem = $this->passagemService->emitirDeReserva(
        reservaId: (string) $this->reserva->id,
        classe: 'economica',
    );

    $this->passagemService->confirmar((string) $passagem->id);

    $this->checkinService->executarCheckin(
        passagemId: (string) $passagem->id,
        documentoId: (string) $this->documento->id,
        bagagensData: [],
    );

    $checkin = $this->passagemService->encontrar((string) $passagem->id);
    expect($checkin->status)->toBe(StatusPassagem::EMBARCADO);
    expect($checkin->documentoUsadoId)->toBe((string) $this->documento->id);
});

test('passagem: check-out após check-in', function (): void {
    $passagem = $this->passagemService->emitirDeReserva(
        reservaId: (string) $this->reserva->id,
        classe: 'economica',
    );
    $this->passagemService->confirmar((string) $passagem->id);
    $this->checkinService->executarCheckin(
        passagemId: (string) $passagem->id,
        documentoId: (string) $this->documento->id,
        bagagensData: [],
    );

    $this->checkinService->executarCheckout((string) $passagem->id);

    $checkout = $this->passagemService->encontrar((string) $passagem->id);
    expect($checkout->status)->toBe(StatusPassagem::DESEMBARCADO);
});

test('passagem: no-show marca corretamente', function (): void {
    $passagem = $this->passagemService->emitirDeReserva(
        reservaId: (string) $this->reserva->id,
        classe: 'economica',
    );
    $this->passagemService->confirmar((string) $passagem->id);

    $this->passagemService->marcarNoShow((string) $passagem->id);

    $noShow = $this->passagemService->encontrar((string) $passagem->id);
    expect($noShow->status)->toBe(StatusPassagem::NO_SHOW);
});

test('passagem: cancelar', function (): void {
    $passagem = $this->passagemService->emitirDeReserva(
        reservaId: (string) $this->reserva->id,
        classe: 'economica',
    );

    $this->passagemService->cancelar((string) $passagem->id);

    $cancelada = $this->passagemService->encontrar((string) $passagem->id);
    expect($cancelada->status)->toBe(StatusPassagem::CANCELADA);
});

test('passagem: buscar por QR code para check-in terminal', function (): void {
    $passagem = $this->passagemService->emitirDeReserva(
        reservaId: (string) $this->reserva->id,
        classe: 'economica',
    );
    $this->passagemService->confirmar((string) $passagem->id);

    $encontrada = $this->checkinService->buscarPassagemParaCheckin($passagem->qrCode);
    expect($encontrada)->not->toBeNull();
    expect($encontrada->id)->toBe((string) $passagem->id);

    // QR inexistente
    $naoEncontrada = $this->checkinService->buscarPassagemParaCheckin('QR-INEXISTENTE-123');
    expect($naoEncontrada)->toBeNull();
});

test('passagem: validar para embarque', function (): void {
    $passagem = $this->passagemService->emitirDeReserva(
        reservaId: (string) $this->reserva->id,
        classe: 'economica',
    );
    $this->passagemService->confirmar((string) $passagem->id);

    $validacao = $this->checkinService->validarParaEmbarque((string) $passagem->id);
    expect($validacao['valido'])->toBeTrue();
    expect($validacao['motivo'])->toBe('OK');

    // Após check-in
    $this->checkinService->executarCheckin(
        passagemId: (string) $passagem->id,
        documentoId: (string) $this->documento->id,
        bagagensData: [],
    );

    $validacao = $this->checkinService->validarParaEmbarque((string) $passagem->id);
    expect($validacao['valido'])->toBeFalse(); // Já embarcado
});
