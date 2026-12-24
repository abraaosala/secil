<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Relatorios\Services\RelatorioExportService;
use App\Domain\Relatorios\Services\RelatorioNoShowService;
use App\Domain\Relatorios\Services\RelatorioOcupacaoService;
use App\Domain\Relatorios\Services\RelatorioPontualidadeService;
use App\Domain\Relatorios\Services\RelatorioReceitaService;
use App\Infrastructure\Persistence\Eloquent\Navios\Navio;
use App\Infrastructure\Persistence\Eloquent\Porto;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RelatorioGerencialController
{
    public function __construct(
        private readonly RelatorioOcupacaoService $ocupacao = new RelatorioOcupacaoService,
        private readonly RelatorioReceitaService $receita = new RelatorioReceitaService,
        private readonly RelatorioPontualidadeService $pontualidade = new RelatorioPontualidadeService,
        private readonly RelatorioNoShowService $noShow = new RelatorioNoShowService,
        private readonly RelatorioExportService $export = new RelatorioExportService,
    ) {}

    public function index(Request $request): Response
    {
        $tipo = $this->normalizarTipo((string) $request->query('tipo', 'ocupacao'));
        $filtros = $this->filtros($request);
        $dados = $this->gerar($tipo, $filtros);

        return new Response(view('admin.relatorios-gerenciais.index', [
            'tipo' => $tipo,
            'filtros' => $filtros,
            'dados' => $dados,
            'navios' => Navio::query()->orderBy('nome')->get(['id', 'nome']),
            'portos' => Porto::query()->orderBy('nome')->get(['id', 'nome']),
        ]));
    }

    public function exportCsv(Request $request): Response
    {
        $tipo = $this->normalizarTipo((string) $request->query('tipo', 'ocupacao'));
        $dados = $this->gerar($tipo, $this->filtros($request));
        [$cabecalhos, $linhas] = $this->paraTabela($tipo, $dados);

        return $this->export->csv('relatorio_'.$tipo, $cabecalhos, $linhas);
    }

    public function exportPdf(Request $request): Response
    {
        $tipo = $this->normalizarTipo((string) $request->query('tipo', 'ocupacao'));
        $filtros = $this->filtros($request);
        $dados = $this->gerar($tipo, $filtros);
        [$cabecalhos, $linhas] = $this->paraTabela($tipo, $dados);

        return $this->export->pdf('admin.relatorios-gerenciais.pdf', [
            'tipo' => $tipo,
            'titulo' => $this->titulo($tipo),
            'filtros' => $filtros,
            'dados' => $dados,
            'cabecalhos' => $cabecalhos,
            'linhas' => $linhas,
            'geradoEm' => date('d/m/Y H:i'),
        ], 'relatorio_'.$tipo);
    }

    /**
     * @return array<string, string>
     */
    private function filtros(Request $request): array
    {
        return [
            'de' => trim((string) $request->query('de', '')),
            'ate' => trim((string) $request->query('ate', '')),
            'navio_id' => trim((string) $request->query('navio_id', '')),
            'porto_origem_id' => trim((string) $request->query('porto_origem_id', '')),
            'porto_destino_id' => trim((string) $request->query('porto_destino_id', '')),
            'forma_pagamento' => trim((string) $request->query('forma_pagamento', '')),
            'apenas_no_show' => trim((string) $request->query('apenas_no_show', '1')),
        ];
    }

    /**
     * @param  array<string, string>  $filtros
     * @return array{linhas: list<array<string, mixed>>, totais: array<string, mixed>}
     */
    private function gerar(string $tipo, array $filtros): array
    {
        return match ($tipo) {
            'receita' => $this->receita->gerar($filtros),
            'pontualidade' => $this->pontualidade->gerar($filtros),
            'no_show' => $this->noShow->gerar($filtros),
            default => $this->ocupacao->gerar($filtros),
        };
    }

    private function normalizarTipo(string $tipo): string
    {
        return in_array($tipo, ['ocupacao', 'receita', 'pontualidade', 'no_show'], true) ? $tipo : 'ocupacao';
    }

    private function titulo(string $tipo): string
    {
        return match ($tipo) {
            'receita' => 'Relatório de Receita',
            'pontualidade' => 'Relatório de Pontualidade',
            'no_show' => 'Relatório de No-show',
            default => 'Relatório de Ocupação',
        };
    }

    /**
     * @param  array{linhas: list<array<string, mixed>>, totais: array<string, mixed>}  $dados
     * @return array{0: list<string>, 1: list<list<scalar|null>>}
     */
    private function paraTabela(string $tipo, array $dados): array
    {
        $cabecalhos = match ($tipo) {
            'receita' => ['Código', 'Data', 'Passageiro', 'Viagem', 'Rota', 'Navio', 'Pagamento', 'Valor (Kz)'],
            'pontualidade' => ['Viagem', 'Navio', 'Rota', 'Partida', 'ETA', 'ATA', 'Desvio', 'Pontual'],
            'no_show' => ['Passageiro', 'Viagem', 'Data partida', 'Navio', 'Rota', 'Classe', 'Estado'],
            default => ['Viagem', 'Data', 'Navio', 'Rota', 'Estado', 'Ocupados', 'Capacidade', 'Ocupação (%)'],
        };

        $linhas = [];
        foreach ($dados['linhas'] as $l) {
            $linhas[] = match ($tipo) {
                'receita' => [$l['codigo'], $l['data'], $l['passageiro'], $l['viagem'], $l['rota'], $l['navio'], $l['forma_pagamento'], $l['valor']],
                'pontualidade' => [$l['viagem'], $l['navio'], $l['rota'], $l['partida'], $l['eta'], $l['ata'], $l['desvio'], $l['pontual'] ? 'Sim' : 'Não'],
                'no_show' => [$l['passageiro'], $l['viagem'], $l['data_partida'], $l['navio'], $l['rota'], $l['classe'], $l['status']],
                default => [$l['viagem'], $l['data'], $l['navio'], $l['rota'], $l['status'], $l['ocupados'], $l['capacidade'], $l['percentual']],
            };
        }

        return [$cabecalhos, $linhas];
    }
}
