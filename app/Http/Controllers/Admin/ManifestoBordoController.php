<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Viagens\Repositories\ViagemRepositoryInterface;
use App\Infrastructure\Persistence\Eloquent\Navios\Navio as EloquentNavio;
use App\Infrastructure\Persistence\Eloquent\Navios\TripulacaoEmbarcada;
use App\Infrastructure\Persistence\Eloquent\Passageiros\Passagem as EloquentPassagem;
use App\Infrastructure\Persistence\Eloquent\Porto as EloquentPorto;
use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class ManifestoBordoController
{
    public function __construct(
        private readonly ViagemRepositoryInterface $viagemRepo,
    ) {}

    public function show(string $viagemId): Response
    {
        $dados = $this->carregarDados($viagemId);

        return new Response(view('admin.viagens.manifesto', $dados));
    }

    public function dados(string $viagemId): JsonResponse
    {
        $dados = $this->carregarDados($viagemId);

        $passagens = [];
        foreach ($dados['passagens'] as $p) {
            $passagens[] = [
                'id' => $p->id,
                'passageiro' => $p->passageiro?->nome_completo ?? '-',
                'documento' => $p->documentoUsado ? (($p->documentoUsado->tipo ?? '').' '.($p->documentoUsado->numero ?? '')) : '-',
                'classe' => $p->classe,
                'assento' => $p->assento_camarote ?: '-',
                'status' => $p->status,
                'bagagens' => $p->bagagens->count(),
                'peso_bagagens' => (float) $p->bagagens->sum('peso_kg'),
            ];
        }

        $tripulantes = [];
        foreach ($dados['tripulantes'] as $t) {
            $tripulantes[] = [
                'id' => $t->id,
                'nome' => $t->nome_completo,
                'cargo' => $t->cargo,
                'documento' => trim(($t->documento_tipo ?? '').' '.($t->documento_numero ?? '')),
                'validado_inamar' => (bool) $t->validado_inamar,
            ];
        }

        return new JsonResponse([
            'totais' => $dados['totais'],
            'passagens' => $passagens,
            'tripulantes' => $tripulantes,
            'atualizado_em' => now()->format('H:i:s'),
        ]);
    }

    public function pdf(string $viagemId): Response
    {
        $dados = $this->carregarDados($viagemId);
        $dados['geradoEm'] = now()->format('d/m/Y H:i:s');

        $html = view('admin.viagens.manifesto-pdf', $dados);

        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isHtml5ParserEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $filename = 'manifesto-bordo-'.preg_replace('/[^A-Za-z0-9_-]/', '-', (string) $dados['viagem']->codigo).'.pdf';

        return new Response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function carregarDados(string $viagemId): array
    {
        $viagem = $this->viagemRepo->findById($viagemId);

        if (! $viagem) {
            abort(404, 'Viagem nao encontrada');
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
                'peso_bagagens_kg' => $pesoTotalBagagens,
            ],
        ];
    }
}
