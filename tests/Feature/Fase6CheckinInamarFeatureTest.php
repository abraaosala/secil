<?php

declare(strict_types=1);

use App\Domain\Checkin\Entities\RelatorioBordo;
use App\Domain\Checkin\Jobs\ProcessarRelatoriosBordoJob;
use App\Domain\Checkin\Repositories\EloquentAlertaOperacionalRepository;
use App\Domain\Checkin\Repositories\EloquentAuditoriaCheckinRepository;
use App\Domain\Checkin\Repositories\EloquentRelatorioBordoRepository;
use App\Domain\Checkin\Services\AlertaOperacionalService;
use App\Domain\Checkin\Services\AuditoriaCheckinService;
use App\Domain\Checkin\Services\InamarSubmissionService;
use App\Domain\Checkin\Services\ManifestoBordoService;
use App\Domain\Checkin\Services\RelatorioBordoService;
use App\Domain\Checkin\ValueObjects\CheckinContexto;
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
use App\Domain\Shared\DomainException;
use App\Domain\Shared\Enums\AcaoAuditoria;
use App\Domain\Shared\Enums\StatusRelatorioBordo;
use App\Domain\Shared\Enums\TipoAlertaOperacional;
use App\Domain\Shared\ValueObjects\TipoDocumentoAngola;
use App\Domain\Shared\ValueObjects\ValorAOA;
use App\Domain\Viagens\Repositories\EloquentViagemRepository;
use App\Domain\Viagens\Services\ViagemService;
use App\Http\Controllers\Admin\AlertaOperacionalController;
use App\Http\Controllers\Admin\AuditoriaCheckinController;
use App\Http\Controllers\Admin\ManifestoBordoController;
use App\Http\Controllers\Admin\RelatorioBordoController;
use App\Http\Controllers\TerminalController;
use App\Infrastructure\Persistence\Eloquent\Checkin\AlertaOperacional as EloquentAlerta;
use App\Infrastructure\Persistence\Eloquent\Checkin\AuditoriaCheckin as EloquentAuditoria;
use App\Infrastructure\Persistence\Eloquent\Checkin\RelatorioBordo as EloquentRelatorio;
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
use Illuminate\Http\Request;

uses()->group('feature');

$limparFase6 = function (): void {
    EloquentAlerta::query()->delete();
    EloquentAuditoria::query()->delete();
    EloquentRelatorio::query()->delete();
    EloquentBagagem::query()->delete();
    EloquentPassagem::query()->delete();
    EloquentDocumentoPax::query()->delete();
    EloquentReserva::query()->delete();
    EloquentPassageiro::query()->delete();
    EloquentTripulante::query()->delete();
    EloquentRequisito::query()->delete();
    EloquentViagem::query()->delete();
    EloquentNavio::query()->delete();
};

beforeEach(function () use ($limparFase6): void {
    $limparFase6();

    $navioRepo = new EloquentNavioRepository;
    $viagemRepo = new EloquentViagemRepository;
    $passageiroRepo = new EloquentPassageiroRepository;
    $reservaRepo = new EloquentReservaRepository;
    $passagemRepo = new EloquentPassagemRepository;
    $bagagemRepo = new EloquentBagagemRepository;
    $documentoRepo = new EloquentDocumentoPaxRepository;
    $auditoriaRepo = new EloquentAuditoriaCheckinRepository;
    $relatorioRepo = new EloquentRelatorioBordoRepository;
    $alertaRepo = new EloquentAlertaOperacionalRepository;

    $this->viagemRepo = $viagemRepo;
    $this->passageiroRepo = $passageiroRepo;
    $this->passagemRepo = $passagemRepo;
    $this->documentoRepo = $documentoRepo;
    $this->bagagemRepo = $bagagemRepo;
    $this->auditoriaRepo = $auditoriaRepo;
    $this->relatorioRepo = $relatorioRepo;
    $this->alertaRepo = $alertaRepo;
    $this->secret = (string) $GLOBALS['container']->make('config')->get('inamar.assinatura_secret', 'secil-inamar-dev-secret-2026');

    $this->passageiroService = new PassageiroService($passageiroRepo, $documentoRepo);
    $this->reservaService = new ReservaService($reservaRepo, $passageiroRepo);
    $this->passagemService = new PassagemService($passagemRepo, $reservaRepo, $documentoRepo);
    $this->bagagemService = new BagagemService($bagagemRepo, $passagemRepo);
    $this->checkinService = new CheckinPassageiroService($passagemRepo, $documentoRepo, $bagagemRepo, $reservaRepo, $auditoriaRepo);
    $this->auditoriaService = new AuditoriaCheckinService($auditoriaRepo);
    $this->manifestoService = new ManifestoBordoService($viagemRepo);
    $this->inamarService = new InamarSubmissionService(['api_url' => '']);
    $this->relatorioService = new RelatorioBordoService($relatorioRepo, $this->manifestoService, $this->inamarService, $this->secret);
    $this->alertaService = new AlertaOperacionalService($alertaRepo);

    $navio = (new NavioService($navioRepo))->criar(
        nome: 'Navio Fase Seis',
        imo: '9074729',
        capacidadePassageiros: 200,
        capacidadeTripulacao: 20,
    );
    $partida = CarbonImmutable::now()->addDay()->setTime(8, 0);
    $viagem = (new ViagemService($viagemRepo, $navioRepo))->criar(
        codigo: 'VIA-F6-001',
        navioId: (string) $navio->id,
        portoOrigemId: '1',
        portoDestinoId: '2',
        dataPartida: $partida,
        dataChegadaPrevista: $partida->copy()->addHours(6),
        tarifaEconomica: ValorAOA::deKwanzas(50000),
    );
    EloquentViagem::whereKey($viagem->id)->update(['status' => 'embarcando']);
    $this->viagem = $viagemRepo->findById((string) $viagem->id);

    $this->passageiro = $this->passageiroService->criar(
        nomeCompleto: 'Joana Fase Seis',
        dataNascimento: CarbonImmutable::parse('1990-03-15'),
        telefone: '+244900222333',
        email: 'joana.f6@teste.com',
        nacionalidade: 'Angolana',
    );
    $reserva = $this->reservaService->criar((string) $this->passageiro->id, (string) $this->viagem->id, ValorAOA::deKwanzas(50000), CarbonImmutable::now()->addDay());
    $this->reservaService->confirmar((string) $reserva->id, 'multicaixa');
    $this->documento = $this->passageiroService->adicionarDocumento(
        (string) $this->passageiro->id,
        TipoDocumentoAngola::bi(),
        '001234567LA099',
        CarbonImmutable::parse('2020-01-01'),
        CarbonImmutable::parse('2030-01-01'),
        'SME',
        null,
    );
    $this->passageiroService->verificarDocumento((string) $this->documento->id);
    $this->passagem = $this->passagemService->emitirDeReserva((string) $reserva->id, 'economica', 'B2');
    $this->passagemService->confirmar((string) $this->passagem->id);

    $this->contexto = new CheckinContexto(
        origem: 'terminal',
        terminal: 'TERMINAL-LUANDA-01',
        usuarioId: '7',
        operador: 'Ana Operadora',
        motivo: null,
        ip: '127.0.0.1',
    );
});

afterEach(function () use ($limparFase6): void {
    $limparFase6();
});

test('check-in regista auditoria completa com quem, quando, terminal e motivo', function (): void {
    $this->checkinService->executarCheckin(
        passagemId: (string) $this->passagem->id,
        documentoId: (string) $this->documento->id,
        bagagensData: [['tipo' => 'mala', 'peso_kg' => 18.5, 'dimensoes' => '70x40x25', 'etiqueta_rfid' => 'RFID-F6-01']],
        contexto: $this->contexto,
    );

    $aud = EloquentAuditoria::query()->where('passagem_id', $this->passagem->id)->where('acao', AcaoAuditoria::CHECKIN->value)->first();

    expect($aud)->not->toBeNull();
    expect($aud->terminal)->toBe('TERMINAL-LUANDA-01');
    expect($aud->operador)->toBe('Ana Operadora');
    expect((string) $aud->usuario_id)->toBe('7');
    expect($aud->status_anterior)->toBe('confirmada');
    expect($aud->status_novo)->toBe('embarcado');
    expect($aud->motivo)->toContain('Check-in confirmado');
    expect($aud->ocorrido_em)->not->toBeNull();
    expect(json_decode((string) $aud->metadata_json, true)['bagagens'])->toBe(1);

    $entidades = $this->auditoriaService->porPassagem((string) $this->passagem->id);
    expect($entidades)->toHaveCount(1);
    expect($entidades->first()->acao)->toBe(AcaoAuditoria::CHECKIN);
});

test('falha de check-in regista auditoria com o motivo da rejeição', function (): void {
    $outro = $this->passageiroService->criar('Outro Passageiro', CarbonImmutable::parse('1988-02-02'), null, null, 'Angolana');
    $docOutro = $this->passageiroService->adicionarDocumento(
        (string) $outro->id,
        TipoDocumentoAngola::bi(),
        '009998877LA011',
        CarbonImmutable::parse('2020-01-01'),
        CarbonImmutable::parse('2030-01-01'),
        'SME',
        null,
    );
    $this->passageiroService->verificarDocumento((string) $docOutro->id);

    try {
        $this->checkinService->executarCheckin((string) $this->passagem->id, (string) $docOutro->id, [], $this->contexto);
        $this->fail('Era esperada DomainException');
    } catch (DomainException $e) {
        expect($e->getMessage())->not->toBeEmpty();
    }

    $aud = EloquentAuditoria::query()->where('acao', AcaoAuditoria::FALHA_CHECKIN->value)->first();
    expect($aud)->not->toBeNull();
    expect($aud->terminal)->toBe('TERMINAL-LUANDA-01');
    expect($aud->motivo)->not->toBeEmpty();
});

test('check-out e falha de check-out são auditados', function (): void {
    $this->checkinService->executarCheckin((string) $this->passagem->id, (string) $this->documento->id, [], $this->contexto);
    $contextoAdmin = new CheckinContexto(origem: 'admin', terminal: 'ADMIN-WEB', operador: 'Administrador', motivo: 'Desembarque no destino');
    $this->checkinService->executarCheckout((string) $this->passagem->id, $contextoAdmin);

    $checkout = EloquentAuditoria::query()->where('acao', AcaoAuditoria::CHECKOUT->value)->first();
    expect($checkout)->not->toBeNull();
    expect($checkout->status_anterior)->toBe('embarcado');
    expect($checkout->status_novo)->toBe('desembarcado');
    expect($checkout->terminal)->toBe('ADMIN-WEB');

    try {
        $this->checkinService->executarCheckout((string) $this->passagem->id, $contextoAdmin);
        $this->fail('Era esperada DomainException');
    } catch (DomainException) {
        // esperado
    }

    expect(EloquentAuditoria::query()->where('acao', AcaoAuditoria::FALHA_CHECKOUT->value)->count())->toBe(1);
});

test('endpoint do terminal captura o identificador do cabeçalho X-Terminal-Id', function (): void {
    $request = Request::create(
        '/terminal/checkin/'.$this->passagem->id,
        'POST',
        ['documento_id' => (string) $this->documento->id],
        [],
        [],
        ['HTTP_X_TERMINAL_ID' => 'TERMINAL-LOBITO-02', 'REMOTE_ADDR' => '10.0.0.9'],
    );

    $controller = new TerminalController(
        $this->checkinService,
        $this->passageiroRepo,
        $this->documentoRepo,
        $this->bagagemRepo,
    );
    $response = $controller->checkin($request, (string) $this->passagem->id);

    expect($response->getStatusCode())->toBe(200);
    $aud = EloquentAuditoria::query()->where('acao', AcaoAuditoria::CHECKIN->value)->first();
    expect($aud->terminal)->toBe('TERMINAL-LOBITO-02');
    expect($aud->ip)->toBe('10.0.0.9');
});

test('relatório de bordo é gerado com hash SHA256 e assinatura HMAC verificáveis', function (): void {
    $this->checkinService->executarCheckin((string) $this->passagem->id, (string) $this->documento->id, [], $this->contexto);

    $r1 = $this->relatorioService->gerar((string) $this->viagem->id, $this->contexto);
    $hash = hash('sha256', RelatorioBordo::payloadParaJson($r1->payload));
    $assinatura = hash_hmac('sha256', $hash, $this->secret);

    expect($r1->status)->toBe(StatusRelatorioBordo::PENDENTE);
    expect($r1->versao)->toBe(1);
    expect($r1->hashSha256)->toBe($hash);
    expect($r1->assinaturaSha256)->toBe($assinatura);
    expect($r1->geradoPor)->toBe('Ana Operadora');
    expect($this->relatorioService->verificarIntegridade((string) $r1->id))->toBeTrue();
    expect($r1->payload['passagens'][0]['status'])->toBe('embarcado');

    $r2 = $this->relatorioService->gerar((string) $this->viagem->id);
    expect($r2->versao)->toBe(2);
    expect($r2->codigo)->not->toBe($r1->codigo);
});

test('envio INAMAR em simulação e estados aceite/rejeitado', function (): void {
    $r1 = $this->relatorioService->gerar((string) $this->viagem->id);
    $enviado = $this->relatorioService->submeter((string) $r1->id);

    expect($enviado->status)->toBe(StatusRelatorioBordo::ENVIADO);
    expect($enviado->protocoloInamar)->toStartWith('INAMAR-SIM-');
    expect($enviado->enviadoEm)->not->toBeNull();

    $aceite = $this->relatorioService->registrarResposta((string) $r1->id, StatusRelatorioBordo::ACEITE);
    expect($aceite->status)->toBe(StatusRelatorioBordo::ACEITE);

    $r2 = $this->relatorioService->gerar((string) $this->viagem->id);
    $this->relatorioService->submeter((string) $r2->id);
    $rejeitado = $this->relatorioService->registrarResposta((string) $r2->id, StatusRelatorioBordo::REJEITADO, resposta: 'Manifesto incompleto');

    expect($rejeitado->status)->toBe(StatusRelatorioBordo::REJEITADO);
    expect($rejeitado->respostaInamar)->toBe('Manifesto incompleto');

    $job = new ProcessarRelatoriosBordoJob($this->relatorioRepo, $this->relatorioService, $this->alertaService, [
        'api_url' => '',
        'intervalo_envio_minutos' => 0,
        'limite_resposta_minutos' => 30,
    ]);
    $job->executar();

    $alertas = $this->alertaService->listar(['status' => 'aberta']);
    $tipos = $alertas->map(fn ($a) => $a->tipo)->all();
    expect($tipos)->toContain(TipoAlertaOperacional::RELATORIO_REJEITADO);
    // Deduplicação: segunda execução não duplica alertas
    $antes = $alertas->count();
    $job->executar();
    expect($this->alertaService->listar(['status' => 'aberta'])->count())->toBe($antes);
});

test('job processa fila pendente e deteta assinatura SHA256 adulterada', function (): void {
    $config = [
        'api_url' => '',
        'intervalo_envio_minutos' => 0,
        'limite_resposta_minutos' => 30,
    ];
    $job = new ProcessarRelatoriosBordoJob($this->relatorioRepo, $this->relatorioService, $this->alertaService, $config);

    $resultado = $job->executar();
    expect($resultado['gerados'])->toBe(1);
    expect($resultado['enviados'])->toBe(1);
    expect($resultado['respostas'])->toBe(1);

    $relatorio = $this->relatorioRepo->ultimoPorViagem((string) $this->viagem->id);
    expect($relatorio->status)->toBe(StatusRelatorioBordo::ACEITE);

    EloquentRelatorio::whereKey($relatorio->id)->update(['hash_sha256' => str_repeat('0', 64)]);
    expect($this->relatorioService->verificarIntegridade((string) $relatorio->id))->toBeFalse();

    $job->executar();
    $tipos = $this->alertaService->listar(['status' => 'aberta'])->map(fn ($a) => $a->tipo)->all();
    expect($tipos)->toContain(TipoAlertaOperacional::ASSINATURA_INVALIDA);
});

test('páginas administrativas de auditoria, relatórios e alertas renderizam', function (): void {
    $this->checkinService->executarCheckin((string) $this->passagem->id, (string) $this->documento->id, [], $this->contexto);
    $relatorio = $this->relatorioService->gerar((string) $this->viagem->id, $this->contexto);
    $this->relatorioService->submeter((string) $relatorio->id);
    $this->relatorioService->registrarResposta((string) $relatorio->id, StatusRelatorioBordo::REJEITADO, resposta: 'Erro de conferência');
    (new ProcessarRelatoriosBordoJob($this->relatorioRepo, $this->relatorioService, $this->alertaService, ['api_url' => '', 'intervalo_envio_minutos' => 0]))
        ->executar();

    $auditoriaPage = (new AuditoriaCheckinController($this->auditoriaService))->index(Request::create('/admin/auditoria'));
    expect($auditoriaPage->getStatusCode())->toBe(200);
    expect((string) $auditoriaPage->getContent())->toContain('TERMINAL-LUANDA-01');

    $passagemPage = (new AuditoriaCheckinController($this->auditoriaService))->passagem((string) $this->passagem->id);
    expect((string) $passagemPage->getContent())->toContain('Linha do Tempo');

    $manifesto = $GLOBALS['container']->make(ManifestoBordoController::class);
    $manifestoPage = $manifesto->show((string) $this->viagem->id);
    expect((string) $manifestoPage->getContent())->toContain('Relatório de Bordo / INAMAR');
    expect((string) $manifestoPage->getContent())->toContain('Auditoria de Check-in/out');

    $dados = json_decode((string) $manifesto->dados((string) $this->viagem->id)->getContent(), true);
    expect($dados['relatorio']['codigo'])->toBe($relatorio->codigo);
    expect($dados['relatorio']['status'])->toBe('rejeitado');

    $relatoriosPage = $GLOBALS['container']->make(RelatorioBordoController::class)->index(Request::create('/admin/relatorios'));
    expect((string) $relatoriosPage->getContent())->toContain($relatorio->codigo);

    $detalhePage = $GLOBALS['container']->make(RelatorioBordoController::class)->show((string) $relatorio->id);
    expect((string) $detalhePage->getContent())->toContain('Resumo do Payload Assinado');

    $alertasPage = (new AlertaOperacionalController($this->alertaService))->index(Request::create('/admin/alertas'));
    expect((string) $alertasPage->getContent())->toContain('Relat&oacute;rio rejeitado pela INAMAR');
});
