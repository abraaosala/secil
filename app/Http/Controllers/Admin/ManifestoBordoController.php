<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Checkin\Entities\RelatorioBordo;
use App\Domain\Checkin\Services\AlertaOperacionalService;
use App\Domain\Checkin\Services\AuditoriaCheckinService;
use App\Domain\Checkin\Services\ManifestoBordoService;
use App\Domain\Checkin\Services\RelatorioBordoService;
use App\Domain\Checkin\ValueObjects\CheckinContexto;
use App\Domain\Shared\Enums\StatusRelatorioBordo;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class ManifestoBordoController
{
    public function __construct(
        private readonly ManifestoBordoService $manifestoService,
        private readonly RelatorioBordoService $relatorioService,
        private readonly AuditoriaCheckinService $auditoriaService,
        private readonly AlertaOperacionalService $alertaService,
    ) {}

    public function show(string $viagemId): Response
    {
        $dados = $this->manifestoService->carregarDados($viagemId);
        $dados['relatorios'] = $this->relatorioService->listar(['viagem_id' => $viagemId]);
        $dados['ultimoRelatorio'] = $dados['relatorios']->first();
        $dados['auditorias'] = $this->auditoriaService->porViagem($viagemId, 20);
        $dados['alertas'] = $this->alertaService->listar(['viagem_id' => $viagemId, 'status' => 'aberta']);

        return new Response(view('admin.viagens.manifesto', $dados));
    }

    public function dados(string $viagemId): JsonResponse
    {
        $dados = $this->manifestoService->carregarDados($viagemId);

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

        $ultimoRelatorio = $this->relatorioService->ultimoPorViagem($viagemId);

        return new JsonResponse([
            'totais' => $dados['totais'],
            'passagens' => $passagens,
            'tripulantes' => $tripulantes,
            'relatorio' => $ultimoRelatorio !== null ? [
                'id' => $ultimoRelatorio->id,
                'codigo' => $ultimoRelatorio->codigo,
                'status' => $ultimoRelatorio->status->value,
                'status_label' => $ultimoRelatorio->status->label(),
                'protocolo_inamar' => $ultimoRelatorio->protocoloInamar,
                'gerado_em' => $ultimoRelatorio->geradoEm?->format('d/m/Y H:i:s'),
                'enviado_em' => $ultimoRelatorio->enviadoEm?->format('d/m/Y H:i:s'),
                'hash_sha256' => $ultimoRelatorio->hashSha256,
                'assinatura_sha256' => $ultimoRelatorio->assinaturaSha256,
            ] : null,
            'atualizado_em' => now()->format('H:i:s'),
        ]);
    }

    public function gerarRelatorio(string $viagemId, ?CheckinContexto $contexto = null): RelatorioBordo
    {
        return $this->relatorioService->gerar($viagemId, $contexto);
    }

    public function enviarRelatorio(string $relatorioId, ?CheckinContexto $contexto = null): RelatorioBordo
    {
        return $this->relatorioService->submeter($relatorioId);
    }

    public function registrarRespostaInamar(string $relatorioId, StatusRelatorioBordo $estado, ?string $resposta = null): RelatorioBordo
    {
        return $this->relatorioService->registrarResposta($relatorioId, $estado, resposta: $resposta);
    }

    /** @return Collection<int, RelatorioBordo> */
    public function listarRelatorios(array $filtros = []): Collection
    {
        return $this->relatorioService->listar($filtros);
    }

    public function encontrarRelatorio(string $id): ?RelatorioBordo
    {
        return $this->relatorioService->findById($id);
    }

    public function pdf(string $viagemId): Response
    {
        $dados = $this->manifestoService->carregarDados($viagemId);
        $dados['geradoEm'] = now()->format('d/m/Y H:i:s');
        $dados['relatorio'] = $this->relatorioService->ultimoPorViagem($viagemId);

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
}
