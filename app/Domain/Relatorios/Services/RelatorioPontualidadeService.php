<?php

declare(strict_types=1);

namespace App\Domain\Relatorios\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Capsule\Manager as DB;

final class RelatorioPontualidadeService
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
            ->whereNotNull('viagens.data_chegada_real')
            ->whereNotNull('viagens.data_chegada_prevista')
            ->select([
                'viagens.id',
                'viagens.codigo',
                'viagens.status',
                'viagens.data_partida',
                'viagens.data_chegada_prevista',
                'viagens.data_chegada_real',
                'navios.nome as navio_nome',
                'po.nome as origem_nome',
                'pd.nome as destino_nome',
            ]);

        FiltrosRelatorio::aplicar($query, $filtros, 'viagens.data_partida');

        $rows = $query->orderByDesc('viagens.data_partida')->get();

        $linhas = [];
        $atrasos = [];
        $pontuais = 0;
        foreach ($rows as $v) {
            $prevista = CarbonImmutable::parse($v->data_chegada_prevista);
            $real = CarbonImmutable::parse($v->data_chegada_real);
            $diffMin = (int) $prevista->diffInMinutes($real, false);
            $atrasado = $diffMin > 5;
            if (! $atrasado) {
                $pontuais++;
            }
            if ($diffMin > 0) {
                $atrasos[] = $diffMin;
            }
            $linhas[] = [
                'viagem' => (string) $v->codigo,
                'navio' => (string) ($v->navio_nome ?? '-'),
                'rota' => trim((string) ($v->origem_nome ?? '?')).' → '.trim((string) ($v->destino_nome ?? '?')),
                'partida' => $v->data_partida ? CarbonImmutable::parse($v->data_partida)->format('d/m/Y H:i') : '-',
                'eta' => $prevista->format('d/m/Y H:i'),
                'ata' => $real->format('d/m/Y H:i'),
                'desvio_min' => $diffMin,
                'desvio' => $this->formatarDesvio($diffMin),
                'pontual' => ! $atrasado,
            ];
        }

        $total = count($linhas);
        $mediaAtraso = count($atrasos) > 0 ? (int) round(array_sum($atrasos) / count($atrasos)) : 0;

        return [
            'linhas' => $linhas,
            'totais' => [
                'viagens' => $total,
                'pontuais' => $pontuais,
                'atrasadas' => $total - $pontuais,
                'taxa_pontualidade' => $total > 0 ? round(($pontuais / $total) * 100, 1) : 0.0,
                'atraso_medio_min' => $mediaAtraso,
                'atraso_medio' => $this->formatarDesvio($mediaAtraso),
            ],
        ];
    }

    private function formatarDesvio(int $minutos): string
    {
        $sinal = $minutos > 0 ? '+' : ($minutos < 0 ? '-' : '');
        $abs = abs($minutos);
        $h = intdiv($abs, 60);
        $m = $abs % 60;
        if ($h > 0) {
            return $sinal.$h.'h '.str_pad((string) $m, 2, '0', STR_PAD_LEFT).'m';
        }

        return $sinal.$m.' min';
    }
}
