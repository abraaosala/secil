<?php

declare(strict_types=1);

namespace App\Domain\Relatorios\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Capsule\Manager as DB;

final class RelatorioReceitaService
{
    /**
     * @param  array<string, mixed>  $filtros
     * @return array{linhas: list<array<string, mixed>>, totais: array<string, mixed>}
     */
    public function gerar(array $filtros = []): array
    {
        $query = DB::table('reservas')
            ->leftJoin('passageiros', 'passageiros.id', '=', 'reservas.passageiro_id')
            ->leftJoin('viagens', 'viagens.id', '=', 'reservas.partida_id')
            ->leftJoin('navios', 'navios.id', '=', 'viagens.navio_id')
            ->leftJoin('portos as po', 'po.id', '=', 'viagens.porto_origem_id')
            ->leftJoin('portos as pd', 'pd.id', '=', 'viagens.porto_destino_id')
            ->where('reservas.status', 'confirmada')
            ->select([
                'reservas.id',
                'reservas.codigo_reserva',
                'reservas.data_reserva',
                'reservas.valor_total_centavos',
                'reservas.forma_pagamento',
                'passageiros.nome_completo as passageiro',
                'viagens.codigo as viagem_codigo',
                'navios.nome as navio_nome',
                'po.nome as origem_nome',
                'pd.nome as destino_nome',
            ]);

        FiltrosRelatorio::aplicar($query, $filtros, 'reservas.data_reserva', true);

        $rows = $query->orderByDesc('reservas.data_reserva')->get();

        $linhas = [];
        $totalCentavos = 0;
        foreach ($rows as $r) {
            $centavos = (int) ($r->valor_total_centavos ?? 0);
            $totalCentavos += $centavos;
            $linhas[] = [
                'codigo' => (string) $r->codigo_reserva,
                'data' => $r->data_reserva ? CarbonImmutable::parse($r->data_reserva)->format('d/m/Y H:i') : '-',
                'passageiro' => (string) ($r->passageiro ?? '-'),
                'viagem' => (string) ($r->viagem_codigo ?? '-'),
                'rota' => $r->origem_nome ? ((string) $r->origem_nome.' → '.(string) ($r->destino_nome ?? '?')) : '-',
                'navio' => (string) ($r->navio_nome ?? '-'),
                'forma_pagamento' => (string) ($r->forma_pagamento ?? '-'),
                'valor_centavos' => $centavos,
                'valor' => $this->formatarKz($centavos),
            ];
        }

        return [
            'linhas' => $linhas,
            'totais' => [
                'quantidade' => count($linhas),
                'valor_centavos' => $totalCentavos,
                'valor' => $this->formatarKz($totalCentavos),
            ],
        ];
    }

    public function formatarKz(int $centavos): string
    {
        $kwanzas = (int) floor($centavos / 100);

        return number_format($kwanzas, 0, ',', '.').' Kz';
    }
}
