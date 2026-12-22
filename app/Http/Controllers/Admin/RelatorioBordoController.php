<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Checkin\Jobs\ProcessarRelatoriosBordoJob;
use App\Domain\Checkin\ValueObjects\CheckinContexto;
use App\Domain\Shared\DomainException;
use App\Domain\Shared\Enums\StatusRelatorioBordo;
use App\Infrastructure\Persistence\Eloquent\Navios\Viagem;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RelatorioBordoController
{
    public function __construct(
        private readonly ManifestoBordoController $manifestoController,
        private readonly ProcessarRelatoriosBordoJob $job,
        private readonly string $secret,
    ) {}

    public function index(Request $request): Response
    {
        $status = trim((string) $request->query('status', ''));
        $filtros = $status !== '' ? ['status' => $status] : [];
        $relatorios = $this->manifestoController->listarRelatorios($filtros);

        $ids = [];
        foreach ($relatorios as $r) {
            $ids[] = $r->viagemId;
        }
        $viagensMap = Viagem::query()->whereIn('id', array_unique($ids))->pluck('codigo', 'id')->all();

        $linhas = [];
        foreach ($relatorios as $r) {
            $linhas[] = [
                'id' => $r->id,
                'codigo' => $r->codigo,
                'versao' => $r->versao,
                'viagem_id' => $r->viagemId,
                'viagem_codigo' => $viagensMap[$r->viagemId] ?? '#'.$r->viagemId,
                'status' => $r->status->value,
                'status_label' => $r->status->label(),
                'status_cor' => $r->status->cor(),
                'hash_resumido' => substr($r->hashSha256, 0, 16).'…',
                'assinatura_valida' => $r->verificarAssinatura($this->secret),
                'gerado_por' => $r->geradoPor ?? '-',
                'gerado_em' => $r->geradoEm?->format('d/m/Y H:i:s') ?? '-',
                'enviado_em' => $r->enviadoEm?->format('d/m/Y H:i:s') ?? '-',
                'protocolo_inamar' => $r->protocoloInamar ?? '-',
                'erro_envio' => $r->erroEnvio,
            ];
        }

        $statuses = [];
        foreach (StatusRelatorioBordo::cases() as $case) {
            $statuses[$case->value] = $case->label();
        }

        return new Response(view('admin.relatorios.index', [
            'linhas' => $linhas,
            'status' => $status,
            'statuses' => $statuses,
            'total' => count($linhas),
        ]));
    }

    public function gerar(Request $request, string $viagemId): Response
    {
        try {
            $relatorio = $this->manifestoController->gerarRelatorio(
                $viagemId,
                CheckinContexto::paraAdmin($request, 'Geração manual de relatório de bordo'),
            );
            flash()->success('Relatório '.$relatorio->codigo.' gerado com assinatura SHA256');
        } catch (DomainException $e) {
            flash()->error($e->getMessage());
        }

        return redirect(url('/admin/viagens/'.$viagemId.'/manifesto'));
    }

    public function enviarViagem(Request $request, string $viagemId): Response
    {
        try {
            $relatorio = $this->manifestoController->gerarRelatorio(
                $viagemId,
                CheckinContexto::paraAdmin($request, 'Geração para envio INAMAR'),
            );
            $enviado = $this->manifestoController->enviarRelatorio(
                (string) $relatorio->id,
                CheckinContexto::paraAdmin($request, 'Envio INAMAR pelo manifesto'),
            );
            flash()->success('Relatório '.$enviado->codigo.' enviado (estado: '.$enviado->status->label().')');
        } catch (DomainException $e) {
            flash()->error($e->getMessage());
        }

        return redirect(url('/admin/viagens/'.$viagemId.'/manifesto'));
    }

    public function show(string $id): Response
    {
        $relatorio = $this->manifestoController->encontrarRelatorio($id);

        if ($relatorio === null) {
            abort(404, 'Relatório de bordo não encontrado');
        }

        $viagem = Viagem::query()->find($relatorio->viagemId);

        return new Response(view('admin.relatorios.show', [
            'relatorio' => $relatorio,
            'viagem' => $viagem,
            'assinatura_valida' => $relatorio->verificarAssinatura($this->secret),
            'status_label' => $relatorio->status->label(),
        ]));
    }

    public function enviar(Request $request, string $id): Response
    {
        try {
            $relatorio = $this->manifestoController->enviarRelatorio($id, CheckinContexto::paraAdmin($request, 'Envio manual INAMAR'));
            flash()->success('Relatório '.$relatorio->codigo.' enviado (estado: '.$relatorio->status->label().')');
        } catch (DomainException $e) {
            flash()->error($e->getMessage());
        }

        return redirect(url('/admin/relatorios/'.$id));
    }

    public function resposta(Request $request, string $id): Response
    {
        $validated = $request->validate([
            'status' => 'required|in:aceite,rejeitado',
            'motivo' => 'nullable|string|max:2000',
        ]);

        try {
            $relatorio = $this->manifestoController->registrarRespostaInamar(
                $id,
                StatusRelatorioBordo::from($validated['status']),
                trim((string) ($validated['motivo'] ?? '')) ?: null,
            );
            flash()->success('Resposta INAMAR registada: '.$relatorio->status->label());
        } catch (DomainException $e) {
            flash()->error($e->getMessage());
        }

        return redirect(url('/admin/relatorios/'.$id));
    }

    public function processar(Request $request): Response
    {
        $resultado = $this->job->executar(CheckinContexto::paraAdmin($request, 'Processamento manual INAMAR'));

        flash()->success(sprintf(
            'Processamento concluído: %d gerados, %d enviados, %d respostas, %d alertas.',
            $resultado['gerados'],
            $resultado['enviados'],
            $resultado['respostas'],
            $resultado['alertas'],
        ));

        return redirect(url('/admin/relatorios'));
    }
}
