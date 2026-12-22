<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Checkin\Services\AlertaOperacionalService;
use App\Domain\Checkin\ValueObjects\CheckinContexto;
use App\Infrastructure\Persistence\Eloquent\Navios\Viagem;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class AlertaOperacionalController
{
    public function __construct(
        private readonly AlertaOperacionalService $alertas,
    ) {}

    public function index(Request $request): Response
    {
        $status = trim((string) $request->query('status', 'aberta'));
        $filtros = $status !== '' ? ['status' => $status] : [];
        $alertas = $this->alertas->listar($filtros);

        $ids = [];
        foreach ($alertas as $a) {
            if ($a->viagemId !== null) {
                $ids[] = $a->viagemId;
            }
        }
        $viagensMap = Viagem::query()->whereIn('id', array_unique($ids))->pluck('codigo', 'id')->all();

        $linhas = [];
        foreach ($alertas as $a) {
            $linhas[] = [
                'id' => $a->id,
                'tipo' => $a->tipo->value,
                'tipo_label' => $a->tipo->label(),
                'severidade' => $a->severidade,
                'status' => $a->status,
                'viagem_codigo' => $a->viagemId !== null ? ($viagensMap[$a->viagemId] ?? '#'.$a->viagemId) : '-',
                'titulo' => $a->titulo,
                'mensagem' => $a->mensagem ?? '-',
                'relatorio_id' => $a->relatorioId,
                'criado_em' => $a->createdAt?->format('d/m/Y H:i:s') ?? '-',
                'resolvida_em' => $a->resolvidaEm?->format('d/m/Y H:i:s'),
                'resolvida_por' => $a->resolvidaPor,
            ];
        }

        return new Response(view('admin.alertas.index', [
            'linhas' => $linhas,
            'status' => $status,
            'abertas' => $this->alertas->listar(['status' => 'aberta'])->count(),
        ]));
    }

    public function resolver(Request $request, string $id): Response
    {
        $contexto = CheckinContexto::paraAdmin($request, 'Alerta resolvido no painel');
        $alerta = $this->alertas->resolver($id, $contexto->operador ?? 'Administrador');

        if ($alerta === null) {
            flash()->error('Alerta não encontrado');
        } else {
            flash()->success('Alerta marcado como resolvido');
        }

        return back();
    }
}
