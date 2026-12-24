<?php

declare(strict_types=1);

/**
 * Mapa fail-closed de rotas para permissões.
 * Toda rota protegida por `authorize` deve constar aqui; rotas ausentes são negadas.
 */
return [
    'permissions' => [
        // Dashboard
        'admin.home' => 'dashboard.ver',
        'admin.dashboard' => 'dashboard.ver',
        'admin.dashboard.data' => 'dashboard.ver',
        'dashboard.shortcut' => 'dashboard.ver',

        // Passageiros
        'admin.passageiros.index' => 'passageiros.ver',
        'admin.passageiros.show' => 'passageiros.ver',
        'admin.passageiros.create' => 'passageiros.criar',
        'admin.passageiros.store' => 'passageiros.criar',
        'admin.passageiros.edit' => 'passageiros.editar',
        'admin.passageiros.update' => 'passageiros.editar',
        'admin.passageiros.destroy' => 'passageiros.excluir',
        'admin.passageiros.documentos.store' => 'passageiros.editar',
        'admin.passageiros.documentos.verificar' => 'passageiros.documentos.verificar',

        // Reservas
        'admin.reservas.index' => 'reservas.ver',
        'admin.reservas.show' => 'reservas.ver',
        'admin.reservas.create' => 'reservas.criar',
        'admin.reservas.store' => 'reservas.criar',
        'admin.reservas.confirmar' => 'reservas.confirmar',
        'admin.reservas.cancelar' => 'reservas.cancelar',
        'admin.reservas.expirar' => 'reservas.expirar',
        'admin.reservas.partida' => 'reservas.partida',
        'admin.reservas.processar-expiradas' => 'reservas.expirar',

        // Passagens e check-in administrativo
        'admin.passagens.index' => 'passagens.ver',
        'admin.passagens.show' => 'passagens.ver',
        'admin.passagens.emitir' => 'passagens.emitir',
        'admin.passagens.confirmar' => 'passagens.confirmar',
        'admin.passagens.checkin' => 'passagens.checkin',
        'admin.passagens.checkout' => 'passagens.checkout',
        'admin.passagens.no-show' => 'passagens.no_show',
        'admin.passagens.cancelar' => 'passagens.cancelar',
        'admin.passagens.assento' => 'passagens.assento',
        'admin.checkin.buscar' => 'checkin.ver_lista_bordo',
        'admin.checkin.validar' => 'checkin.ver_lista_bordo',

        // Bagagens
        'admin.bagagens.index' => 'bagagens.ver',
        'admin.bagagens.show' => 'bagagens.ver',
        'admin.bagagens.create' => 'bagagens.criar',
        'admin.bagagens.store' => 'bagagens.criar',
        'admin.bagagens.excesso' => 'bagagens.ver',
        'admin.bagagens.embarcar' => 'bagagens.operar',
        'admin.bagagens.desembarcar' => 'bagagens.operar',
        'admin.bagagens.entregar' => 'bagagens.operar',
        'admin.bagagens.extraviar' => 'bagagens.operar',
        'admin.bagagens.peso' => 'bagagens.peso',

        // Navios
        'admin.navios.index' => 'navios.ver',
        'admin.navios.show' => 'navios.ver',
        'admin.navios.create' => 'navios.criar',
        'admin.navios.store' => 'navios.criar',
        'admin.navios.edit' => 'navios.editar',
        'admin.navios.update' => 'navios.editar',
        'admin.navios.destroy' => 'navios.excluir',
        'admin.navios.status' => 'navios.status',

        // Viagens e manifesto
        'admin.viagens.index' => 'viagens.ver',
        'admin.viagens.show' => 'viagens.ver',
        'admin.viagens.create' => 'viagens.criar',
        'admin.viagens.store' => 'viagens.criar',
        'admin.viagens.edit' => 'viagens.editar',
        'admin.viagens.update' => 'viagens.editar',
        'admin.viagens.destroy' => 'viagens.excluir',
        'admin.viagens.abrir-checkin' => 'viagens.estado',
        'admin.viagens.iniciar-embarque' => 'viagens.estado',
        'admin.viagens.partir' => 'viagens.estado',
        'admin.viagens.em-transito' => 'viagens.estado',
        'admin.viagens.chegar' => 'viagens.estado',
        'admin.viagens.concluir' => 'viagens.estado',
        'admin.viagens.cancelar' => 'viagens.estado',
        'admin.viagens.manifesto' => 'viagens.manifesto.ver',
        'admin.viagens.manifesto.dados' => 'viagens.manifesto.ver',
        'admin.viagens.manifesto.pdf' => 'viagens.manifesto.ver',
        'admin.viagens.manifesto.relatorio' => 'relatorio_bordo.gerar',
        'admin.viagens.manifesto.enviar' => 'relatorio_bordo.enviar',

        // Auditoria, relatórios INAMAR e alertas
        'admin.auditoria.index' => 'auditoria.ver',
        'admin.auditoria.passagem' => 'auditoria.ver',
        'admin.relatorios.index' => 'relatorio_bordo.ver',
        'admin.relatorios.show' => 'relatorio_bordo.ver',
        'admin.relatorios.processar' => 'relatorio_bordo.processar',
        'admin.relatorios.enviar' => 'relatorio_bordo.enviar',
        'admin.relatorios.resposta' => 'relatorio_bordo.resposta',
        'admin.relatorios.gerenciais' => 'relatorio_gerencial.ver',
        'admin.relatorios.gerenciais.csv' => 'relatorio_gerencial.ver',
        'admin.relatorios.gerenciais.pdf' => 'relatorio_gerencial.ver',
        'admin.alertas.index' => 'alertas.ver',
        'admin.alertas.resolver' => 'alertas.resolver',

        // Notificações e integrações
        'admin.notificacoes.index' => 'notificacoes.ver',
        'admin.notificacoes.processar' => 'notificacoes.processar',
        'admin.notificacoes.teste' => 'notificacoes.enviar',
        'admin.webhooks.index' => 'webhooks.ver',

        // Tripulação mínima
        'admin.tripulacao.requisitos' => 'tripulacao.ver',
        'admin.tripulacao.tripulantes' => 'tripulacao.ver',
        'admin.tripulacao.validacao' => 'tripulacao.ver',
        'admin.tripulacao.viagens' => 'tripulacao.ver',
        'admin.tripulacao.requisitos.store' => 'tripulacao.editar',
        'admin.tripulacao.requisitos.update' => 'tripulacao.editar',
        'admin.tripulacao.requisitos.destroy' => 'tripulacao.editar',
        'admin.tripulacao.tripulantes.store' => 'tripulacao.editar',
        'admin.tripulacao.tripulante.destroy' => 'tripulacao.editar',
        'admin.tripulacao.tripulante.validar' => 'tripulacao.validar',

        // Terminal de check-in
        'terminal.index' => 'terminal.operar',
        'terminal.checkin' => 'terminal.operar',
        'terminal.checkin.buscar' => 'terminal.operar',
        'terminal.checkin.executar' => 'terminal.operar',
        'terminal.checkout.executar' => 'terminal.operar',
    ],
];
