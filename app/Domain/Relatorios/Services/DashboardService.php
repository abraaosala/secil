<?php

declare(strict_types=1);

namespace App\Domain\Relatorios\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Capsule\Manager as DB;

final class DashboardService
{
    /**
     * @return array<string, mixed>
     */
    public function metricas(): array
    {
        $hoje = CarbonImmutable::now()->startOfDay();
        $agora = CarbonImmutable::now();

        $aBordoAgora = (int) DB::table('passagens')
            ->where('status', 'embarcado')
            ->count();

        $viagensAtivas = DB::table('viagens')
            ->leftJoin('navios', 'navios.id', '=', 'viagens.navio_id')
            ->leftJoin('portos as po', 'po.id', '=', 'viagens.porto_origem_id')
            ->leftJoin('portos as pd', 'pd.id', '=', 'viagens.porto_destino_id')
            ->whereIn('viagens.status', ['checkin_aberto', 'embarcando', 'partida', 'em_transito', 'chegada'])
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
            ])
            ->orderBy('viagens.data_partida')
            ->get();

        $ocupacaoPorViagem = [];
        foreach ($viagensAtivas as $viagem) {
            $embarcados = (int) DB::table('passagens')
                ->where('partida_id', $viagem->id)
                ->whereIn('status', ['emitida', 'confirmada', 'embarcado', 'desembarcado'])
                ->count();
            $capacidade = (int) ($viagem->capacidade_passageiros ?? 0);
            $ocupacaoPorViagem[] = [
                'id' => (int) $viagem->id,
                'codigo' => (string) $viagem->codigo,
                'navio' => (string) ($viagem->navio_nome ?? 'Navio'),
                'rota' => trim((string) ($viagem->origem_nome ?? '?')).' → '.trim((string) ($viagem->destino_nome ?? '?')),
                'status' => (string) $viagem->status,
                'data_partida' => $viagem->data_partida,
                'embarcados' => $embarcados,
                'capacidade' => $capacidade,
                'percentual' => $capacidade > 0 ? round(($embarcados / $capacidade) * 100, 1) : 0.0,
            ];
        }

        $certificados30 = $this->contarCertificadosAVencer(30);
        $certificados15 = $this->contarCertificadosAVencer(15);
        $certificados5 = $this->contarCertificadosAVencer(5);
        $certificadosVencidos = $this->contarCertificadosVencidos();

        $totalPassagensNoShowBase = (int) DB::table('passagens')
            ->whereIn('status', ['confirmada', 'embarcado', 'desembarcado', 'no_show'])
            ->count();
        $totalNoShow = (int) DB::table('passagens')->where('status', 'no_show')->count();
        $noShowRate = $totalPassagensNoShowBase > 0 ? round(($totalNoShow / $totalPassagensNoShowBase) * 100, 1) : 0.0;

        $receitaDia = $this->somarReceita($hoje, $hoje->endOfDay());
        $receitaSemana = $this->somarReceita($hoje->startOfWeek(), $hoje->endOfWeek());
        $receitaMes = $this->somarReceita($hoje->startOfMonth(), $hoje->endOfMonth());

        $ocupacao7Dias = $this->ocupacaoUltimosDias(7);
        $receita30Dias = $this->receitaUltimosDias(30);
        $noShowPorRota = $this->noShowPorRota();

        $proximasViagens = DB::table('viagens')
            ->leftJoin('navios', 'navios.id', '=', 'viagens.navio_id')
            ->leftJoin('portos as po', 'po.id', '=', 'viagens.porto_origem_id')
            ->leftJoin('portos as pd', 'pd.id', '=', 'viagens.porto_destino_id')
            ->where('viagens.data_partida', '>=', $agora->subHours(6)->format('Y-m-d H:i:s'))
            ->whereNotIn('viagens.status', ['cancelada', 'concluida'])
            ->select(['viagens.id', 'viagens.codigo', 'viagens.status', 'viagens.data_partida', 'navios.nome as navio_nome', 'po.nome as origem_nome', 'pd.nome as destino_nome'])
            ->orderBy('viagens.data_partida')
            ->limit(6)
            ->get();

        $certificadosLista = $this->certificadosAVencerLista(30, 8);

        return [
            'gerado_em' => $agora->format('d/m/Y H:i:s'),
            'a_bordo_agora' => $aBordoAgora,
            'ocupacao_por_viagem' => $ocupacaoPorViagem,
            'certificados' => [
                'vencidos' => $certificadosVencidos,
                'ate_30' => $certificados30,
                'ate_15' => $certificados15,
                'ate_5' => $certificados5,
                'lista' => $certificadosLista,
            ],
            'no_show' => [
                'total' => $totalNoShow,
                'base' => $totalPassagensNoShowBase,
                'rate' => $noShowRate,
            ],
            'receita' => [
                'dia' => $receitaDia,
                'semana' => $receitaSemana,
                'mes' => $receitaMes,
            ],
            'series' => [
                'ocupacao_7_dias' => $ocupacao7Dias,
                'receita_30_dias' => $receita30Dias,
                'no_show_por_rota' => $noShowPorRota,
            ],
            'proximas_viagens' => $proximasViagens,
        ];
    }

    private function contarCertificadosAVencer(int $dias): int
    {
        $hoje = CarbonImmutable::now()->startOfDay()->format('Y-m-d');
        $limite = CarbonImmutable::now()->addDays($dias)->endOfDay()->format('Y-m-d');

        $pax = (int) DB::table('documentos_pax')
            ->whereNotNull('data_validade')
            ->whereBetween('data_validade', [$hoje, $limite])
            ->count();

        $trip = (int) DB::table('tripulacao_embarcada')
            ->whereNotNull('documento_validade')
            ->whereBetween('documento_validade', [$hoje, $limite])
            ->count();

        return $pax + $trip;
    }

    private function contarCertificadosVencidos(): int
    {
        $hoje = CarbonImmutable::now()->startOfDay()->format('Y-m-d');

        $pax = (int) DB::table('documentos_pax')
            ->whereNotNull('data_validade')
            ->where('data_validade', '<', $hoje)
            ->count();

        $trip = (int) DB::table('tripulacao_embarcada')
            ->whereNotNull('documento_validade')
            ->where('documento_validade', '<', $hoje)
            ->count();

        return $pax + $trip;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function certificadosAVencerLista(int $dias, int $limit): array
    {
        $hoje = CarbonImmutable::now()->startOfDay()->format('Y-m-d');
        $limite = CarbonImmutable::now()->addDays($dias)->endOfDay()->format('Y-m-d');

        $pax = DB::table('documentos_pax')
            ->join('passageiros', 'passageiros.id', '=', 'documentos_pax.passageiro_id')
            ->whereNotNull('documentos_pax.data_validade')
            ->where('documentos_pax.data_validade', '<=', $limite)
            ->selectRaw("'Passageiro' as tipo, passageiros.nome_completo as titular, documentos_pax.tipo as documento, documentos_pax.numero as numero, documentos_pax.data_validade as validade")
            ->get()
            ->all();

        $trip = DB::table('tripulacao_embarcada')
            ->whereNotNull('documento_validade')
            ->where('documento_validade', '<=', $limite)
            ->selectRaw("'Tripulante' as tipo, nome_completo as titular, COALESCE(documento_tipo,'Documento') as documento, documento_numero as numero, documento_validade as validade")
            ->get()
            ->all();

        $todos = array_merge($pax, $trip);
        usort($todos, fn ($a, $b) => strcmp((string) $a->validade, (string) $b->validade));

        $resultado = [];
        foreach (array_slice($todos, 0, $limit) as $item) {
            $validade = CarbonImmutable::parse((string) $item->validade)->startOfDay();
            $diasRestantes = (int) CarbonImmutable::now()->startOfDay()->diffInDays($validade, false);
            $resultado[] = [
                'tipo' => (string) $item->tipo,
                'titular' => (string) $item->titular,
                'documento' => (string) $item->documento,
                'numero' => (string) ($item->numero ?? '-'),
                'validade' => $validade->format('d/m/Y'),
                'dias' => $diasRestantes,
            ];
        }

        return $resultado;
    }

    private function somarReceita(CarbonImmutable $de, CarbonImmutable $ate): int
    {
        return (int) (DB::table('reservas')
            ->where('status', 'confirmada')
            ->whereBetween('data_reserva', [$de->format('Y-m-d H:i:s'), $ate->format('Y-m-d H:i:s')])
            ->sum('valor_total_centavos') ?? 0);
    }

    /**
     * @return array{labels: list<string>, values: list<float>}
     */
    private function ocupacaoUltimosDias(int $dias): array
    {
        $labels = [];
        $valores = [];
        for ($i = $dias - 1; $i >= 0; $i--) {
            $dia = CarbonImmutable::now()->subDays($i)->startOfDay();
            $seguinte = $dia->endOfDay();
            $capacidade = (int) (DB::table('viagens')
                ->join('navios', 'navios.id', '=', 'viagens.navio_id')
                ->whereBetween('viagens.data_partida', [$dia->format('Y-m-d H:i:s'), $seguinte->format('Y-m-d H:i:s')])
                ->whereNotIn('viagens.status', ['cancelada'])
                ->sum('navios.capacidade_passageiros') ?? 0);
            $ocupados = (int) DB::table('passagens')
                ->join('viagens', 'viagens.id', '=', 'passagens.partida_id')
                ->whereBetween('viagens.data_partida', [$dia->format('Y-m-d H:i:s'), $seguinte->format('Y-m-d H:i:s')])
                ->whereIn('passagens.status', ['emitida', 'confirmada', 'embarcado', 'desembarcado', 'no_show'])
                ->count();
            $labels[] = $dia->format('d/m');
            $valores[] = $capacidade > 0 ? round(($ocupados / $capacidade) * 100, 1) : 0.0;
        }

        return ['labels' => $labels, 'values' => $valores];
    }

    /**
     * @return array{labels: list<string>, values: list<int>}
     */
    private function receitaUltimosDias(int $dias): array
    {
        $labels = [];
        $valores = [];
        for ($i = $dias - 1; $i >= 0; $i--) {
            $dia = CarbonImmutable::now()->subDays($i)->startOfDay();
            $labels[] = $dia->format('d/m');
            $valores[] = $this->somarReceita($dia, $dia->endOfDay());
        }

        return ['labels' => $labels, 'values' => $valores];
    }

    /**
     * @return array{labels: list<string>, values: list<float>}
     */
    private function noShowPorRota(): array
    {
        $rows = DB::table('passagens')
            ->join('viagens', 'viagens.id', '=', 'passagens.partida_id')
            ->leftJoin('portos as po', 'po.id', '=', 'viagens.porto_origem_id')
            ->leftJoin('portos as pd', 'pd.id', '=', 'viagens.porto_destino_id')
            ->whereIn('passagens.status', ['confirmada', 'embarcado', 'desembarcado', 'no_show'])
            ->selectRaw("CONCAT(COALESCE(po.nome,'?'), ' → ', COALESCE(pd.nome,'?')) as rota")
            ->selectRaw("SUM(CASE WHEN passagens.status = 'no_show' THEN 1 ELSE 0 END) as no_shows")
            ->selectRaw('COUNT(*) as total')
            ->groupBy('po.nome', 'pd.nome')
            ->orderByDesc('no_shows')
            ->limit(6)
            ->get();

        $labels = [];
        $values = [];
        foreach ($rows as $row) {
            $total = (int) $row->total;
            $labels[] = (string) $row->rota;
            $values[] = $total > 0 ? round(((int) $row->no_shows / $total) * 100, 1) : 0.0;
        }

        return ['labels' => $labels, 'values' => $values];
    }
}
