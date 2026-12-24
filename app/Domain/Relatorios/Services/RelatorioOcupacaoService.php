<?php

declare(strict_types=1);

namespace App\Domain\Relatorios\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Capsule\Manager as DB;

final class RelatorioOcupacaoService
{
    /**
     * @param  array<string, mixed>  $filtros
     * @return array{linhas: list<array<string, mixed>>, totais: array<string, mixed>}
     */
    public function gerar(array $filtros = []): array
    {
        $query = DB::table('viagens')
            ->join('navios', 'navios.id', '=', 'viagens.navio_id')
            ->leftJoin('portos as po', 'po.id', '=', 'viagens.porto_origem_id')
            ->leftJoin('portos as pd', 'pd.id', '=', 'viagens.porto_destino_id')
            ->whereNotIn('viagens.status', ['cancelada'])
            ->select([
                'viagens.id',
                'viagens.codigo',
                'viagens.status',
                'viagens.data_partida',
                'viagens.navio_id',
                'navios.nome as navio_nome',
                'navios.capacidade_passageiros',
                'po.nome as origem_nome',
                'pd.nome as destino_nome',
            ]);

        FiltrosRelatorio::aplicar($query, $filtros, 'viagens.data_partida');

        $viagens = $query->orderByDesc('viagens.data_partida')->get();

        $linhas = [];
        $totalCapacidade = 0;
        $totalOcupados = 0;
        foreach ($viagens as $v) {
            $ocupados = (int) DB::table('passagens')
                ->where('partida_id', $v->id)
                ->whereIn('status', ['emitida', 'confirmada', 'embarcado', 'desembarcado', 'no_show'])
                ->count();
            $capacidade = (int) ($v->capacidade_passageiros ?? 0);
            $pct = $capacidade > 0 ? round(($ocupados / $capacidade) * 100, 1) : 0.0;
            $totalCapacidade += $capacidade;
            $totalOcupados += $ocupados;
            $linhas[] = [
                'viagem' => (string) $v->codigo,
                'data' => $v->data_partida ? CarbonImmutable::parse($v->data_partida)->format('d/m/Y H:i') : '-',
                'navio' => (string) ($v->navio_nome ?? '-'),
                'rota' => trim((string) ($v->origem_nome ?? '?')).' → '.trim((string) ($v->destino_nome ?? '?')),
                'status' => (string) $v->status,
                'ocupados' => $ocupados,
                'capacidade' => $capacidade,
                'percentual' => $pct,
            ];
        }

        return [
            'linhas' => $linhas,
            'totais' => [
                'viagens' => count($linhas),
                'ocupados' => $totalOcupados,
                'capacidade' => $totalCapacidade,
                'percentual' => $totalCapacidade > 0 ? round(($totalOcupados / $totalCapacidade) * 100, 1) : 0.0,
            ],
        ];
    }
}
