<?php

declare(strict_types=1);

use App\Domain\Navios\Repositories\EloquentNavioRepository;
use App\Domain\Navios\Services\NavioService;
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
use App\Domain\TripulacaoMinima\Repositories\EloquentTripulacaoMinimaRepository;
use App\Domain\TripulacaoMinima\Services\TripulacaoMinimaService;
use App\Domain\Viagens\Repositories\EloquentViagemRepository;
use App\Domain\Viagens\Services\ViagemService;
use App\Http\Controllers\Admin\ManifestoBordoController;
use App\Infrastructure\Persistence\Eloquent\Navios\Navio as EloquentNavio;
use App\Infrastructure\Persistence\Eloquent\Navios\RequisitoTripulacaoMinima as EloquentRequisito;
use App\Infrastructure\Persistence\Eloquent\Navios\TripulacaoEmbarcada as EloquentTripulante;
use App\Infrastructure\Persistence\Eloquent\Navios\Viagem as EloquentViagem;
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
    EloquentTripulante::query()->delete();
    EloquentRequisito::query()->delete();
    EloquentViagem::query()->delete();
    EloquentNavio::query()->delete();

    $this->navioRepo = new EloquentNavioRepository;
    $this->viagemRepo = new EloquentViagemRepository;
    $this->passageiroRepo = new EloquentPassageiroRepository;
    $this->reservaRepo = new EloquentReservaRepository;
    $this->passagemRepo = new EloquentPassagemRepository;
    $this->bagagemRepo = new EloquentBagagemRepository;
    $this->documentoRepo = new EloquentDocumentoPaxRepository;
    $tripRepo = new EloquentTripulacaoMinimaRepository;

    $this->navioService = new NavioService($this->navioRepo);
    $this->viagemService = new ViagemService($this->viagemRepo, $this->navioRepo);
    $this->passageiroService = new PassageiroService($this->passageiroRepo, $this->documentoRepo);
    $this->reservaService = new ReservaService($this->reservaRepo, $this->passageiroRepo);
    $this->passagemService = new PassagemService($this->passagemRepo, $this->reservaRepo, $this->documentoRepo);
    $this->bagagemService = new BagagemService($this->bagagemRepo, $this->passagemRepo);
    $this->checkinService = new CheckinPassageiroService($this->passagemRepo, $this->documentoRepo, $this->bagagemRepo, $this->reservaRepo);
    $this->tripService = new TripulacaoMinimaService($tripRepo, $this->navioRepo, $this->viagemRepo);

    $this->navio = $this->navioService->criar(nome: 'Navio Manifesto', imo: '9074729', capacidadePassageiros: 200, capacidadeTripulacao: 20);
    $partida = CarbonImmutable::now()->addDays(1)->setTime(8, 0);
    $this->viagem = $this->viagemService->criar(
        codigo: 'VIA-MAN-001',
        navioId: (string) $this->navio->id,
        portoOrigemId: '1',
        portoDestinoId: '2',
        dataPartida: $partida,
        dataChegadaPrevista: $partida->copy()->addHours(6),
        tarifaEconomica: ValorAOA::deKwanzas(50000),
    );

    $passageiro = $this->passageiroService->criar(
        nomeCompleto: 'Maria Manifesto',
        dataNascimento: CarbonImmutable::parse('1992-05-10'),
        telefone: '+244900111222',
        email: 'maria.manifesto@teste.com',
        nacionalidade: 'Angolana',
    );
    $reserva = $this->reservaService->criar((string) $passageiro->id, (string) $this->viagem->id, ValorAOA::deKwanzas(50000), CarbonImmutable::now()->addDay());
    $this->reservaService->confirmar((string) $reserva->id, 'multicaixa');
    $doc = $this->passageiroService->adicionarDocumento((string) $passageiro->id, TipoDocumentoAngola::bi(), '001234567LA042', CarbonImmutable::parse('2020-01-01'), CarbonImmutable::parse('2030-01-01'), 'SME', null);
    $this->passageiroService->verificarDocumento((string) $doc->id);
    $passagem = $this->passagemService->emitirDeReserva((string) $reserva->id, 'economica', 'A1');
    $this->passagemService->confirmar((string) $passagem->id);
    $this->checkinService->executarCheckin((string) $passagem->id, (string) $doc->id, []);
    $this->bagagemService->registrar((string) $passagem->id, 'mala', 22.5, '70x40x25', 'RFID-MAN-1');

    $this->tripService->adicionarTripulante((string) $this->viagem->id, 'Comandante', 'Joao Comandante', 'REG-001', 'BI', '000111222LA033', CarbonImmutable::now()->addYear());
});

test('manifesto de bordo: pagina html mostra passageiros e tripulacao', function (): void {
    $controller = $GLOBALS['container']->make(ManifestoBordoController::class);
    $response = $controller->show((string) $this->viagem->id);

    expect($response->getStatusCode())->toBe(200);
    $html = (string) $response->getContent();
    expect($html)->toContain('Manifesto de Bordo');
    expect($html)->toContain('VIA-MAN-001');
    expect($html)->toContain('Maria Manifesto');
    expect($html)->toContain('Joao Comandante');
});

test('manifesto de bordo: endpoint dados retorna totais e listas', function (): void {
    $controller = $GLOBALS['container']->make(ManifestoBordoController::class);
    $response = $controller->dados((string) $this->viagem->id);

    expect($response->getStatusCode())->toBe(200);
    $payload = json_decode((string) $response->getContent(), true);

    expect($payload['totais']['passagens'])->toBe(1);
    expect($payload['totais']['embarcados'])->toBe(1);
    expect($payload['totais']['tripulantes'])->toBe(1);
    expect($payload['totais']['bagagens'])->toBe(1);
    expect($payload['passagens'][0]['passageiro'])->toBe('Maria Manifesto');
    expect($payload['tripulantes'][0]['nome'])->toBe('Joao Comandante');
});

test('manifesto de bordo: pdf INAMAR e gerado', function (): void {
    $controller = $GLOBALS['container']->make(ManifestoBordoController::class);
    $response = $controller->pdf((string) $this->viagem->id);

    expect($response->getStatusCode())->toBe(200);
    expect($response->headers->get('Content-Type'))->toBe('application/pdf');
    $content = (string) $response->getContent();
    expect(str_starts_with($content, '%PDF'))->toBeTrue();
    expect(strlen($content))->toBeGreaterThan(1000);
});
