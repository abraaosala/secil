<?php

declare(strict_types=1);

namespace App\Domain\Relatorios\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Capsule\Manager as DB;

final class RelatorioNoShowService
{
    /**
     * @param  array<string, mixed>  $filtros
     * @return array{linhas: list<array<string, mixed>>, totais: array<string, mixed>}
     */
    public function gerar(array $filtros = []): array
    {
        $query = DB::table('passagens')
            ->join('passageiros', 'passageiros.id', '=', 'passagens.passageiro_id')
            ->leftJoin('viagens', 'viagens.id', '=', 'passagens.partida_id')
            ->leftJoin('navios', 'navios.id', '=', 'viagens.navio_id')
            ->leftJoin('portos as po', 'po.id', '=', 'viagens.porto_origem_id')
            ->leftJoin('portos as pd', 'pd.id', '=', 'viagens.porto_destino_id')
            ->whereIn('passagens.status', ['confirmada', 'embarcado', 'desembarcado', 'no_show'])
            ->select([
                'passagens.id',
                'passagens.status',
                'passagens.qr_code',
                'passagens.classe',
                'passagens.updated_at',
                'passageiros.nome_completo as passageiro',
                'viagens.codigo as viagem_codigo',
                'viagens.data_partida',
                'navios.nome as navio_nome',
                'po.nome as origem_nome',
                'pd.nome as destino_nome',
            ]);

        FiltrosRelatorio::aplicar($query, $filtros, 'viagens.data_partida');
        $apenasNoShow = trim((string) ($filtros['apenas_no_show'] ?? '1'));
        if ($apenasNoShow === '1') {
            $query->where('passagens.status', 'no_show');
        }

        $rows = $query->orderByDesc('viagens.data_partida')->get();

        $linhas = [];
        $noShows = 0;
        foreach ($rows as $r) {
            $isNoShow = $r->status === 'no_show';
            if ($isNoShow) {
                $noShows++;
            }
            $linhas[] = [
                'passageiro' => (string) ($r->passageiro ?? '-'),
                'viagem' => (string) ($r->viagem_codigo ?? '-'),
                'data_partida' => $r->data_partida ? CarbonImmutable::parse($r->data_partida)->format('d/m/Y H:i') : '-',
                'navio' => (string) ($r->navio_nome ?? '-'),
                'rota' => trim((string) ($r->origem_nome ?? '?')).' → '.trim((string) ($r->destino_nome ?? '?')),
                'classe' => (string) ($r->classe ?? '-'),
                'status' => (string) $r->status,
            ];
        }

        $total = count($linhas);

        return [
            'linhas' => $linhas,
            'totais' => [
                'total' => $total,
                'no_shows' => $noShows,
                'taxa' => $total > 0 ? round(($noShows / $total) * 100, 1) : 0.0,
            ],
        ];
    }
}
