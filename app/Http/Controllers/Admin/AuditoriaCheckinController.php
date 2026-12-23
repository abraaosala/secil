<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Checkin\Services\AuditoriaCheckinService;
use App\Domain\Shared\Enums\AcaoAuditoria;
use App\Infrastructure\Persistence\Eloquent\Navios\Viagem;
use App\Infrastructure\Persistence\Eloquent\Passageiros\Passagem;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class AuditoriaCheckinController
{
    public function __construct(
        private readonly AuditoriaCheckinService $auditoriaService,
    ) {}

    public function index(Request $request): Response
    {
        $filtros = [
            'acao' => trim((string) $request->query('acao', '')),
            'origem' => trim((string) $request->query('origem', '')),
            'terminal' => trim((string) $request->query('terminal', '')),
            'viagem_id' => trim((string) $request->query('viagem_id', '')),
            'passagem_id' => trim((string) $request->query('passagem_id', '')),
            'de' => trim((string) $request->query('de', '')),
            'ate' => trim((string) $request->query('ate', '')),
        ];

        $auditorias = $this->auditoriaService->listar(array_filter($filtros, fn ($v) => $v !== ''));

        $viagens = Viagem::query()->orderByDesc('data_partida')->limit(200)->get();
        $viagensMap = $viagens->pluck('codigo', 'id')->all();

        $linhas = [];
        foreach ($auditorias as $aud) {
            $linhas[] = [
                'id' => $aud->id,
                'ocorrido_em' => $aud->ocorridoEm?->format('d/m/Y H:i:s') ?? '-',
                'acao' => $aud->acao->value,
                'acao_label' => $aud->acao->label(),
                'origem' => $aud->origem,
                'terminal' => $aud->terminal ?? '-',
                'operador' => $aud->operador ?? '-',
                'passagem_id' => $aud->passagemId,
                'viagem_codigo' => $aud->viagemId !== null ? ($viagensMap[$aud->viagemId] ?? '#'.$aud->viagemId) : '-',
                'status_anterior' => $aud->statusAnterior ?? '-',
                'status_novo' => $aud->statusNovo ?? '-',
                'motivo' => $aud->motivo ?? '-',
                'ip' => $aud->ip ?? '-',
            ];
        }

        $acoes = [];
        foreach (AcaoAuditoria::cases() as $acao) {
            $acoes[$acao->value] = $acao->label();
        }

        return new Response(view('admin.auditoria.index', [
            'linhas' => $linhas,
            'filtros' => $filtros,
            'viagens' => $viagens,
            'acoes' => $acoes,
            'total' => count($linhas),
        ]));
    }

    public function passagem(string $passagemId): Response
    {
        $passagem = Passagem::query()
            ->with(['passageiro', 'documentoUsado', 'reserva'])
            ->find($passagemId);

        $auditorias = $this->auditoriaService->porPassagem($passagemId);
        $linhas = [];
        foreach ($auditorias as $aud) {
            $linhas[] = [
                'id' => $aud->id,
                'ocorrido_em' => $aud->ocorridoEm?->format('d/m/Y H:i:s') ?? '-',
                'acao' => $aud->acao->value,
                'acao_label' => $aud->acao->label(),
                'origem' => $aud->origem,
                'terminal' => $aud->terminal ?? '-',
                'operador' => $aud->operador ?? '-',
                'status_anterior' => $aud->statusAnterior ?? '-',
                'status_novo' => $aud->statusNovo ?? '-',
                'motivo' => $aud->motivo ?? '-',
                'ip' => $aud->ip ?? '-',
                'metadata' => $aud->metadata,
            ];
        }

        return new Response(view('admin.auditoria.passagem', [
            'passagem' => $passagem,
            'passagemId' => $passagemId,
            'linhas' => $linhas,
        ]));
    }
}
