<?php

declare(strict_types=1);

uses()->group('feature', 'relatorios');

beforeEach(fn () => fase7BeforeEach());
afterEach(fn () => fase7Cleanup());

it('renders the management reports page for all four report types', function (): void {
    fase7SeedOperacao();

    foreach (['ocupacao', 'receita', 'pontualidade', 'no_show'] as $tipo) {
        $response = fase7Dispatch('GET', '/admin/relatorios-gerenciais?tipo='.$tipo);
        expect($response->getStatusCode())->toBe(200)
            ->and((string) $response->getContent())->toContain('Relatórios gerenciais')
            ->and((string) $response->getContent())->toContain('Exportar CSV')
            ->and((string) $response->getContent())->toContain('Exportar PDF');
    }
});

it('exports UTF-8 CSV for every report type with the expected headers and rows', function (): void {
    fase7SeedOperacao();

    $esperado = [
        'ocupacao' => ['Viagem', 'Data', 'Navio', 'Rota', 'F7-VG-001'],
        'receita' => ['Código', 'Data', 'Passageiro', 'F7R00000001'],
        'pontualidade' => ['Viagem', 'Navio', 'ETA', 'F7-VG-001'],
        'no_show' => ['Passageiro', 'Viagem', 'F7 Passageiro B'],
    ];

    foreach ($esperado as $tipo => $trechos) {
        $response = fase7Dispatch('GET', '/admin/relatorios-gerenciais/export/csv?tipo='.$tipo.'&de=2020-01-01');
        $conteudo = (string) $response->getContent();

        expect($response->getStatusCode())->toBe(200)
            ->and($response->headers->get('Content-Type'))->toContain('text/csv')
            ->and($response->headers->get('Content-Disposition'))->toContain('relatorio_'.$tipo)
            ->and(str_starts_with($conteudo, "\xEF\xBB\xBF"))->toBeTrue();

        foreach ($trechos as $trecho) {
            expect($conteudo)->toContain($trecho);
        }
    }
});

it('exports PDF for every report type', function (): void {
    fase7SeedOperacao();

    foreach (['ocupacao', 'receita', 'pontualidade', 'no_show'] as $tipo) {
        $response = fase7Dispatch('GET', '/admin/relatorios-gerenciais/export/pdf?tipo='.$tipo);
        $conteudo = (string) $response->getContent();

        expect($response->getStatusCode())->toBe(200)
            ->and($response->headers->get('Content-Type'))->toContain('application/pdf')
            ->and($response->headers->get('Content-Disposition'))->toContain('relatorio_'.$tipo)
            ->and(str_starts_with($conteudo, '%PDF'))->toBeTrue();
    }
});

it('ignores invalid report filter dates without failing', function (): void {
    $response = fase7Dispatch('GET', '/admin/relatorios-gerenciais/export/csv?tipo=ocupacao&de=nao-e-data&ate=0000-00-00&navio_id=abc');

    expect($response->getStatusCode())->toBe(200)
        ->and((string) $response->getContent())->toContain('Viagem;Data;Navio');
});

it('enforces authentication and relatorio_gerencial.ver on report exports', function (): void {
    fase7CreateUser('fase7.financeiro@secil.co.ao', 'financeiro');
    fase7CreateUser('fase7.balcao@secil.co.ao', 'balcao_checkin');

    $_SESSION = [];
    expect(fase7Dispatch('GET', '/admin/relatorios-gerenciais/export/csv')->getStatusCode())->toBe(302);

    expect(fase7Login('fase7.financeiro@secil.co.ao')->getStatusCode())->toBe(302);
    expect(fase7Dispatch('GET', '/admin/relatorios-gerenciais')->getStatusCode())->toBe(200)
        ->and(fase7Dispatch('GET', '/admin/relatorios-gerenciais/export/csv?tipo=receita')->getStatusCode())->toBe(200)
        ->and(fase7Dispatch('GET', '/admin/relatorios-gerenciais/export/pdf?tipo=receita')->getStatusCode())->toBe(200);

    $_SESSION = [];
    expect(fase7Login('fase7.balcao@secil.co.ao')->getStatusCode())->toBe(302);
    expect(fase7Dispatch('GET', '/admin/relatorios-gerenciais')->getStatusCode())->toBe(403)
        ->and(fase7Dispatch('GET', '/admin/relatorios-gerenciais/export/csv')->getStatusCode())->toBe(403)
        ->and(fase7Dispatch('GET', '/admin/relatorios-gerenciais/export/pdf')->getStatusCode())->toBe(403);
});
