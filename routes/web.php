<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\AlertaOperacionalController;
use App\Http\Controllers\Admin\AuditoriaCheckinController;
use App\Http\Controllers\Admin\BagagemController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ManifestoBordoController;
use App\Http\Controllers\Admin\NavioController;
use App\Http\Controllers\Admin\NotificacaoController;
use App\Http\Controllers\Admin\PassageiroController;
use App\Http\Controllers\Admin\PassagemController;
use App\Http\Controllers\Admin\RelatorioBordoController;
use App\Http\Controllers\Admin\RelatorioGerencialController;
use App\Http\Controllers\Admin\ReservaController;
use App\Http\Controllers\Admin\TripulacaoMinimaController;
use App\Http\Controllers\Admin\ViagemController;
use App\Http\Controllers\Admin\WebhookLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\TerminalController;
use App\Http\Controllers\Webhook\PortalVendasWebhookController;
use App\Support\Facades\Route;

// Webhook do Portal de Vendas: autenticado por HMAC/Bearer (sem sessão nem CSRF).
Route::post('/webhook/portal-vendas', PortalVendasWebhookController::class)
    ->name('webhook.portal-vendas')
    ->middleware(['security', 'throttle:60,60']);

Route::middleware(['security', 'csrf'])->group(function () {
    // Public / Auth routes
    Route::get('/', function () {
        return view('welcome');
    });

    Route::get('/login', [AuthController::class, 'showLogin'])->name('login')->middleware('guest');
    Route::post('/login', [AuthController::class, 'login'])->middleware(['guest', 'throttle:10,60']);
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.shortcut')->middleware(['auth', 'authorize']);

    // Admin routes
    Route::prefix('admin')->name('admin.')->middleware(['auth', 'authorize'])->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('home');
        Route::get('/dashboard/data', [DashboardController::class, 'data'])->name('dashboard.data');
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Passageiros
        Route::get('passageiros', [PassageiroController::class, 'index'])->name('passageiros.index');
        Route::get('passageiros/create', [PassageiroController::class, 'create'])->name('passageiros.create');
        Route::post('passageiros', [PassageiroController::class, 'store'])->name('passageiros.store');
        Route::get('passageiros/{id}', [PassageiroController::class, 'show'])->name('passageiros.show');
        Route::get('passageiros/{id}/edit', [PassageiroController::class, 'edit'])->name('passageiros.edit');
        Route::post('passageiros/{id}', [PassageiroController::class, 'update'])->name('passageiros.update');
        Route::post('passageiros/{id}/delete', [PassageiroController::class, 'destroy'])->name('passageiros.destroy');

        // Passageiro Documentos
        Route::post('passageiros/{id}/documentos', [PassageiroController::class, 'adicionarDocumento'])->name('passageiros.documentos.store');
        Route::post('passageiros/{passageiroId}/documentos/{documentoId}/verificar', [PassageiroController::class, 'verificarDocumento'])->name('passageiros.documentos.verificar');

        // Reservas
        Route::get('reservas', [ReservaController::class, 'index'])->name('reservas.index');
        Route::get('reservas/create', [ReservaController::class, 'create'])->name('reservas.create');
        Route::post('reservas', [ReservaController::class, 'store'])->name('reservas.store');
        Route::get('reservas/{id}', [ReservaController::class, 'show'])->name('reservas.show');
        Route::post('reservas/{id}/confirmar', [ReservaController::class, 'confirmar'])->name('reservas.confirmar');
        Route::post('reservas/{id}/cancelar', [ReservaController::class, 'cancelar'])->name('reservas.cancelar');
        Route::post('reservas/{id}/expirar', [ReservaController::class, 'expirar'])->name('reservas.expirar');
        Route::post('reservas/{id}/partida', [ReservaController::class, 'atribuirPartida'])->name('reservas.partida');
        Route::post('reservas/processar-expiradas', [ReservaController::class, 'processarExpiradas'])->name('reservas.processar-expiradas');

        // Passagens
        Route::get('passagens', [PassagemController::class, 'index'])->name('passagens.index');
        Route::get('passagens/{id}', [PassagemController::class, 'show'])->name('passagens.show');
        Route::post('passagens/emitir', [PassagemController::class, 'emitir'])->name('passagens.emitir');
        Route::post('passagens/{id}/confirmar', [PassagemController::class, 'confirmar'])->name('passagens.confirmar');
        Route::post('passagens/{id}/checkin', [PassagemController::class, 'checkin'])->name('passagens.checkin');
        Route::post('passagens/{id}/checkout', [PassagemController::class, 'checkout'])->name('passagens.checkout');
        Route::post('passagens/{id}/no-show', [PassagemController::class, 'noShow'])->name('passagens.no-show');
        Route::post('passagens/{id}/cancelar', [PassagemController::class, 'cancelar'])->name('passagens.cancelar');
        Route::post('passagens/{id}/assento', [PassagemController::class, 'atribuirAssento'])->name('passagens.assento');

        // Check-in Terminal (API)
        Route::get('checkin/buscar', [PassagemController::class, 'buscar'])->name('checkin.buscar');
        Route::get('checkin/{id}/validar', [PassagemController::class, 'validarEmbarque'])->name('checkin.validar');

        // Bagagens
        Route::get('bagagens', [BagagemController::class, 'index'])->name('bagagens.index');
        Route::get('bagagens/create', [BagagemController::class, 'create'])->name('bagagens.create');
        Route::post('bagagens', [BagagemController::class, 'store'])->name('bagagens.store');
        Route::get('bagagens/{id}', [BagagemController::class, 'show'])->name('bagagens.show');
        Route::post('bagagens/{id}/embarcar', [BagagemController::class, 'embarcar'])->name('bagagens.embarcar');
        Route::post('bagagens/{id}/desembarcar', [BagagemController::class, 'desembarcar'])->name('bagagens.desembarcar');
        Route::post('bagagens/{id}/entregar', [BagagemController::class, 'entregar'])->name('bagagens.entregar');
        Route::post('bagagens/{id}/extraviar', [BagagemController::class, 'extraviar'])->name('bagagens.extraviar');
        Route::post('bagagens/{id}/peso', [BagagemController::class, 'atualizarPeso'])->name('bagagens.peso');
        Route::get('bagagens/excesso/{passagemId}', [BagagemController::class, 'excesso'])->name('bagagens.excesso');

        // Navios
        Route::get('navios', [NavioController::class, 'index'])->name('navios.index');
        Route::get('navios/create', [NavioController::class, 'create'])->name('navios.create');
        Route::post('navios', [NavioController::class, 'store'])->name('navios.store');
        Route::get('navios/{id}', [NavioController::class, 'show'])->name('navios.show');
        Route::get('navios/{id}/edit', [NavioController::class, 'edit'])->name('navios.edit');
        Route::post('navios/{id}', [NavioController::class, 'update'])->name('navios.update');
        Route::post('navios/{id}/delete', [NavioController::class, 'destroy'])->name('navios.destroy');
        Route::post('navios/{id}/status', [NavioController::class, 'alterarStatus'])->name('navios.status');

        // Viagens
        Route::get('viagens', [ViagemController::class, 'index'])->name('viagens.index');
        Route::get('viagens/create', [ViagemController::class, 'create'])->name('viagens.create');
        Route::post('viagens', [ViagemController::class, 'store'])->name('viagens.store');
        Route::get('viagens/{id}', [ViagemController::class, 'show'])->name('viagens.show');
        Route::get('viagens/{id}/edit', [ViagemController::class, 'edit'])->name('viagens.edit');
        Route::post('viagens/{id}', [ViagemController::class, 'update'])->name('viagens.update');
        Route::post('viagens/{id}/delete', [ViagemController::class, 'destroy'])->name('viagens.destroy');
        Route::get('viagens/{id}/manifesto', [ManifestoBordoController::class, 'show'])->name('viagens.manifesto');
        Route::get('viagens/{id}/manifesto/dados', [ManifestoBordoController::class, 'dados'])->name('viagens.manifesto.dados');
        Route::get('viagens/{id}/manifesto/pdf', [ManifestoBordoController::class, 'pdf'])->name('viagens.manifesto.pdf');
        Route::post('viagens/{id}/manifesto/relatorio', [RelatorioBordoController::class, 'gerar'])->name('viagens.manifesto.relatorio');
        Route::post('viagens/{id}/manifesto/enviar', [RelatorioBordoController::class, 'enviarViagem'])->name('viagens.manifesto.enviar');

        // Auditoria de check-in/out
        Route::get('auditoria', [AuditoriaCheckinController::class, 'index'])->name('auditoria.index');
        Route::get('auditoria/passagem/{id}', [AuditoriaCheckinController::class, 'passagem'])->name('auditoria.passagem');

        // Relatórios de bordo e INAMAR
        Route::get('relatorios', [RelatorioBordoController::class, 'index'])->name('relatorios.index');
        Route::post('relatorios/processar', [RelatorioBordoController::class, 'processar'])->name('relatorios.processar');
        Route::get('relatorios/{id}', [RelatorioBordoController::class, 'show'])->name('relatorios.show');

        // Relatórios gerenciais (ocupação/receita/pontualidade/no-show)
        Route::get('relatorios-gerenciais', [RelatorioGerencialController::class, 'index'])->name('relatorios.gerenciais');
        Route::get('relatorios-gerenciais/export/csv', [RelatorioGerencialController::class, 'exportCsv'])->name('relatorios.gerenciais.csv');
        Route::get('relatorios-gerenciais/export/pdf', [RelatorioGerencialController::class, 'exportPdf'])->name('relatorios.gerenciais.pdf');
        Route::post('relatorios/{id}/enviar', [RelatorioBordoController::class, 'enviar'])->name('relatorios.enviar');
        Route::post('relatorios/{id}/resposta', [RelatorioBordoController::class, 'resposta'])->name('relatorios.resposta');

        // Alertas operacionais
        Route::get('alertas', [AlertaOperacionalController::class, 'index'])->name('alertas.index');
        Route::post('alertas/{id}/resolver', [AlertaOperacionalController::class, 'resolver'])->name('alertas.resolver');

        // Notificações multi-canal e integrações
        Route::get('notificacoes', [NotificacaoController::class, 'index'])->name('notificacoes.index');
        Route::post('notificacoes/processar', [NotificacaoController::class, 'processar'])->name('notificacoes.processar');
        Route::post('notificacoes/teste', [NotificacaoController::class, 'enviarTeste'])->name('notificacoes.teste');
        Route::get('webhooks', [WebhookLogController::class, 'index'])->name('webhooks.index');

        // Viagem Status Transitions
        Route::post('viagens/{id}/abrir-checkin', [ViagemController::class, 'abrirCheckin'])->name('viagens.abrir-checkin');
        Route::post('viagens/{id}/iniciar-embarque', [ViagemController::class, 'iniciarEmbarque'])->name('viagens.iniciar-embarque');
        Route::post('viagens/{id}/partir', [ViagemController::class, 'partir'])->name('viagens.partir');
        Route::post('viagens/{id}/em-transito', [ViagemController::class, 'emTransito'])->name('viagens.em-transito');
        Route::post('viagens/{id}/chegar', [ViagemController::class, 'chegar'])->name('viagens.chegar');
        Route::post('viagens/{id}/concluir', [ViagemController::class, 'concluir'])->name('viagens.concluir');
        Route::post('viagens/{id}/cancelar', [ViagemController::class, 'cancelar'])->name('viagens.cancelar');

        // Tripulação Mínima
        Route::prefix('tripulacao')->name('tripulacao.')->group(function () {
            // Requisitos por navio
            Route::get('navio/{navioId}', [TripulacaoMinimaController::class, 'requisitos'])->name('requisitos');
            Route::post('navio/{navioId}/requisitos', [TripulacaoMinimaController::class, 'criarRequisito'])->name('requisitos.store');
            Route::post('requisito/{id}', [TripulacaoMinimaController::class, 'atualizarRequisito'])->name('requisitos.update');
            Route::post('requisito/{id}/delete', [TripulacaoMinimaController::class, 'removerRequisito'])->name('requisitos.destroy');

            // Tripulantes embarcados por viagem
            Route::get('viagem/{viagemId}', [TripulacaoMinimaController::class, 'tripulantes'])->name('tripulantes');
            Route::post('viagem/{viagemId}/tripulantes', [TripulacaoMinimaController::class, 'adicionarTripulante'])->name('tripulantes.store');
            Route::post('tripulante/{tripulanteId}/validar', [TripulacaoMinimaController::class, 'validarTripulante'])->name('tripulante.validar');
            Route::post('tripulante/{id}/delete', [TripulacaoMinimaController::class, 'removerTripulante'])->name('tripulante.destroy');
            Route::get('viagem/{viagemId}/validacao', [TripulacaoMinimaController::class, 'validacaoInamar'])->name('validacao');

            // Listar viagens para gerenciar tripulação (com filtro opcional de navio)
            Route::get('viagens', function () {
                return redirect(url('/admin/viagens'));
            })->name('viagens');
        });
    });

    // Check-in Terminal (interface de terminal, requer papel autorizado)
    Route::prefix('terminal')->name('terminal.')->middleware(['auth', 'authorize'])->group(function () {
        Route::get('/', function () {
            return view('terminal.index');
        })->name('index');

        Route::get('checkin/{qrCode?}', function (?string $qrCode = null) {
            return view('terminal.checkin', ['qrCode' => $qrCode]);
        })->name('checkin');

        Route::middleware('throttle:40,60')->group(function () {
            Route::post('checkin/buscar', [TerminalController::class, 'buscar'])->name('checkin.buscar');
            Route::post('checkin/{id}', [TerminalController::class, 'checkin'])->name('checkin.executar');
            Route::post('checkout/{id}', [TerminalController::class, 'checkout'])->name('checkout.executar');
        });
    });
});
