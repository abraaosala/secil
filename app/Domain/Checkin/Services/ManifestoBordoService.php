<?php

declare(strict_types=1);

namespace App\Domain\Checkin\Services;

use App\Domain\Viagens\Repositories\ViagemRepositoryInterface;
use App\Infrastructure\Persistence\Eloquent\Navios\Navio as EloquentNavio;
use App\Infrastructure\Persistence\Eloquent\Navios\TripulacaoEmbarcada;
use App\Infrastructure\Persistence\Eloquent\Passageiros\Passagem as EloquentPassagem;
use App\Infrastructure\Persistence\Eloquent\Porto as EloquentPorto;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Fonte única dos dados do manifesto de bordo (UI, PDF INAMAR e relatórios assinados).
 */
final class ManifestoBordoService
{
    public function __construct(
        private readonly ViagemRepositoryInterface $viagemRepo,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function carregarDados(string $viagemId): array
    {
        $viagem = $this->viagemRepo->findById($viagemId);

        if (! $viagem) {
            throw new NotFoundHttpException('Viagem não encontrada');
        }

        $navio = EloquentNavio::find($viagem->navioId);
        $portoOrigem = EloquentPorto::find($viagem->portoOrigemId);
        $portoDestino = EloquentPorto::find($viagem->portoDestinoId);

        $passagens = EloquentPassagem::query()
            ->with(['passageiro', 'documentoUsado', 'bagagens', 'reserva'])
            ->where('partida_id', $viagemId)
            ->orderByRaw("CASE status WHEN 'embarcado' THEN 0 WHEN 'confirmada' THEN 1 WHEN 'emitida' THEN 2 WHEN 'desembarcado' THEN 3 WHEN 'no_show' THEN 4 WHEN 'cancelada' THEN 5 ELSE 9 END")
            ->orderBy('assento_camarote')
            ->get();

        $tripulantes = TripulacaoEmbarcada::query()
            ->where('viagem_id', $viagemId)
            ->orderBy('cargo')
            ->orderBy('nome_completo')
            ->get();

        $totalPassagens = $passagens->count();
        $embarcados = $passagens->where('status', 'embarcado')->count();
        $desembarcados = $passagens->where('status', 'desembarcado')->count();
        $confirmados = $passagens->where('status', 'confirmada')->count();
        $emitidos = $passagens->where('status', 'emitida')->count();
        $noShow = $passagens->where('status', 'no_show')->count();
        $cancelados = $passagens->where('status', 'cancelada')->count();

        $totalBagagens = 0;
        $pesoTotalBagagens = 0.0;
        foreach ($passagens as $passagem) {
            foreach ($passagem->bagagens as $bagagem) {
                $totalBagagens++;
                $pesoTotalBagagens += (float) $bagagem->peso_kg;
            }
        }

        return [
            'viagem' => $viagem,
            'navio' => $navio,
            'portoOrigem' => $portoOrigem,
            'portoDestino' => $portoDestino,
            'passagens' => $passagens,
            'tripulantes' => $tripulantes,
            'totais' => [
                'passagens' => $totalPassagens,
                'embarcados' => $embarcados,
                'desembarcados' => $desembarcados,
                'confirmados' => $confirmados,
                'emitidos' => $emitidos,
                'no_show' => $noShow,
                'cancelados' => $cancelados,
                'pendentes' => $confirmados + $emitidos,
                'tripulantes' => $tripulantes->count(),
                'bagagens' => $totalBagagens,
                'peso_bagagens_kg' => round($pesoTotalBagagens, 2),
            ],
        ];
    }

    /**
     * Payload canónico para geração/verificação da assinatura SHA256 do relatório INAMAR.
     * Não inclui campos voláteis (hora de geração), garantindo determinismo para o mesmo estado.
     *
     * @return array<string, mixed>
     */
    public function dadosParaRelatorio(string $viagemId): array
    {
        $dados = $this->carregarDados($viagemId);
        $viagem = $dados['viagem'];

        $passagensPayload = [];
        foreach ($dados['passagens']->sortBy('id')->values() as $p) {
            $doc = $p->documentoUsado;
            $passagensPayload[] = [
                'id' => (string) $p->id,
                'passageiro' => (string) ($p->passageiro?->nome_completo ?? ''),
                'documento_tipo' => (string) ($doc?->tipo ?? ''),
                'documento_numero' => (string) ($doc?->numero ?? ''),
                'classe' => (string) $p->classe,
                'assento' => (string) ($p->assento_camarote ?? ''),
                'status' => (string) $p->status,
                'bagagens' => $p->bagagens->count(),
                'peso_bagagens_kg' => round((float) $p->bagagens->sum('peso_kg'), 2),
            ];
        }

        $tripulantesPayload = [];
        foreach ($dados['tripulantes']->sortBy('id')->values() as $t) {
            $tripulantesPayload[] = [
                'id' => (string) $t->id,
                'nome' => (string) $t->nome_completo,
                'cargo' => (string) $t->cargo,
                'documento_tipo' => (string) ($t->documento_tipo ?? ''),
                'documento_numero' => (string) ($t->documento_numero ?? ''),
                'validado_inamar' => (bool) $t->validado_inamar,
            ];
        }

        return [
            'viagem' => [
                'id' => (string) $viagem->id,
                'codigo' => (string) $viagem->codigo,
                'navio' => (string) ($dados['navio']?->nome ?? $viagem->navioId),
                'porto_origem' => (string) ($dados['portoOrigem']?->nome ?? $viagem->portoOrigemId),
                'porto_destino' => (string) ($dados['portoDestino']?->nome ?? $viagem->portoDestinoId),
                'data_partida' => $viagem->dataPartida?->toIso8601String(),
                'status' => (string) $viagem->status,
            ],
            'totais' => $dados['totais'],
            'passagens' => $passagensPayload,
            'tripulantes' => $tripulantesPayload,
        ];
    }
}
