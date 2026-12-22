<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Checkin\ValueObjects\CheckinContexto;
use App\Domain\Passageiros\Entities\Passagem;
use App\Domain\Passageiros\Repositories\BagagemRepositoryInterface;
use App\Domain\Passageiros\Repositories\DocumentoPaxRepositoryInterface;
use App\Domain\Passageiros\Repositories\PassageiroRepositoryInterface;
use App\Domain\Passageiros\Services\CheckinPassageiroService;
use App\Domain\Shared\DomainException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\JsonResponse;

final class TerminalController
{
    public function __construct(
        private readonly CheckinPassageiroService $checkinService,
        private readonly PassageiroRepositoryInterface $passageiroRepo,
        private readonly DocumentoPaxRepositoryInterface $documentoRepo,
        private readonly BagagemRepositoryInterface $bagagemRepo,
    ) {}

    public function buscar(Request $request): JsonResponse
    {
        $termo = $request->input('q');

        if (empty(trim((string) $termo))) {
            return new JsonResponse(['passagem' => null]);
        }

        $passagem = $this->checkinService->buscarPassagemParaCheckin((string) $termo);

        if (! $passagem) {
            return new JsonResponse(['passagem' => null]);
        }

        return new JsonResponse([
            'passagem' => $this->formatarPassagem($passagem),
        ]);
    }

    public function checkin(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'documento_id' => 'required|string',
            'bagagens' => 'nullable|array',
            'bagagens.*.tipo' => 'nullable|in:mala,mochila,caixa,outro',
            'bagagens.*.peso_kg' => 'nullable|numeric|min:0',
            'bagagens.*.dimensoes' => 'nullable|string|max:60',
            'bagagens.*.etiqueta_rfid' => 'nullable|string|max:60',
        ]);

        try {
            $resultado = $this->checkinService->executarCheckin(
                passagemId: $id,
                documentoId: $validated['documento_id'],
                bagagensData: $validated['bagagens'] ?? [],
                contexto: CheckinContexto::paraTerminal($request),
            );

            return new JsonResponse([
                'success' => true,
                'message' => 'Check-in realizado com sucesso',
                'passagem' => $this->formatarPassagem($resultado['passagem']),
            ]);
        } catch (DomainException $e) {
            return new JsonResponse([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    public function checkout(Request $request, string $id): JsonResponse
    {
        try {
            $passagem = $this->checkinService->executarCheckout($id, CheckinContexto::paraTerminal($request));

            return new JsonResponse([
                'success' => true,
                'message' => 'Check-out realizado com sucesso',
                'passagem' => $this->formatarPassagem($passagem),
            ]);
        } catch (DomainException $e) {
            return new JsonResponse([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    private function formatarPassagem(Passagem $passagem): array
    {
        $passageiro = $this->passageiroRepo->findById($passagem->passageiroId);
        $documento = $passagem->documentoUsadoId
            ? $this->documentoRepo->findById($passagem->documentoUsadoId)
            : null;
        $bagagens = $this->bagagemRepo->findByPassagemId((string) $passagem->id);

        return [
            'id' => $passagem->id,
            'qrCode' => $passagem->qrCode,
            'classe' => $passagem->classe,
            'status' => $passagem->status->value,
            'assento_camarote' => $passagem->assentoCamarote,
            'documento_usado_id' => $passagem->documentoUsadoId,
            'documento_usado' => $documento
                ? strtoupper($documento->tipo->valor).': '.$documento->numero
                : null,
            'passageiro' => [
                'id' => $passageiro?->id,
                'nome_completo' => $passageiro?->nomeCompleto ?? 'Desconhecido',
                'nacionalidade' => $passageiro?->nacionalidade ?? '—',
            ],
            'bagagens' => $bagagens->map(fn ($bagagem) => [
                'id' => $bagagem->id,
                'tipo' => $bagagem->tipo,
                'peso_kg' => $bagagem->pesoKg,
                'dimensoes' => $bagagem->dimensoes,
                'etiqueta_rfid' => $bagagem->etiquetaRfid,
                'status' => $bagagem->status,
            ])->all(),
        ];
    }
}
