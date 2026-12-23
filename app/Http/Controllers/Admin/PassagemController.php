<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Checkin\Services\AuditoriaCheckinService;
use App\Domain\Checkin\ValueObjects\CheckinContexto;
use App\Domain\Passageiros\Repositories\DocumentoPaxRepositoryInterface;
use App\Domain\Passageiros\Repositories\PassagemRepositoryInterface;
use App\Domain\Passageiros\Repositories\ReservaRepositoryInterface;
use App\Domain\Passageiros\Services\CheckinPassageiroService;
use App\Domain\Passageiros\Services\PassagemService;
use App\Domain\Shared\DomainException;
use App\Domain\Shared\Enums\AcaoAuditoria;
use App\Domain\Shared\Enums\StatusPassagem;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class PassagemController
{
    public function __construct(
        private readonly PassagemService $service,
        private readonly CheckinPassageiroService $checkinService,
        private readonly PassagemRepositoryInterface $repo,
        private readonly ReservaRepositoryInterface $reservaRepo,
        private readonly DocumentoPaxRepositoryInterface $documentoRepo,
        private readonly ?AuditoriaCheckinService $auditoriaService = null,
    ) {}

    public function index(Request $request): Response
    {
        $perPage = (int) ($request->query('per_page') ?? 15);
        $search = $request->query('q');
        $status = $request->query('status');
        $classe = $request->query('classe');
        $partidaId = $request->query('partida_id');

        $filters = [];
        if ($status) {
            $filters['status'] = $status;
        }
        if ($classe) {
            $filters['classe'] = $classe;
        }
        if ($partidaId) {
            $filters['partida_id'] = $partidaId;
        }

        $passagens = $search
            ? $this->service->listar($perPage, $filters)
            : $this->service->listar($perPage, $filters);

        return new Response(view('admin.passagens.index', [
            'passagens' => $passagens,
            'search' => $search,
            'status' => $status,
            'classe' => $classe,
            'partidaId' => $partidaId,
            'statusOptions' => StatusPassagem::cases(),
        ]));
    }

    public function show(string $id): Response
    {
        $passagem = $this->service->encontrar($id);

        if (! $passagem) {
            abort(404, 'Passagem não encontrada');
        }

        $reserva = $this->reservaRepo->findById($passagem->reservaId);
        $documentos = $this->documentoRepo->findByPassageiroId($passagem->passageiroId)->toArray();
        $documentoUsado = $passagem->documentoUsadoId
            ? $this->documentoRepo->findById($passagem->documentoUsadoId)
            : null;

        $resumo = $this->checkinService->obterResumoCheckin($id);

        return new Response(view('admin.passagens.show', [
            'passagem' => $passagem,
            'reserva' => $reserva,
            'documentos' => $documentos,
            'documentoUsado' => $documentoUsado,
            'resumo' => $resumo,
            'statusOptions' => StatusPassagem::cases(),
        ]));
    }

    public function emitir(Request $request): Response
    {
        $validated = $request->validate([
            'reserva_id' => 'required|exists:reservas,id',
            'classe' => 'required|in:economica,executiva,vip',
            'assento_camarote' => 'nullable|string|max:20',
            'tarifa_id' => 'nullable|exists:tarifas,id',
        ]);

        try {
            $passagem = $this->service->emitirDeReserva(
                reservaId: $validated['reserva_id'],
                classe: $validated['classe'],
                assentoCamarote: $validated['assento_camarote'] ?? null,
                tarifaId: $validated['tarifa_id'] ?? null,
            );

            flash()->success('Passagem emitida com sucesso');

            return redirect(url('/admin/passagens/'.$passagem->id));
        } catch (DomainException $e) {
            flash()->error($e->getMessage());

            return back();
        }
    }

    public function confirmar(string $id): Response
    {
        try {
            $this->service->confirmar($id);

            flash()->success('Passagem confirmada com sucesso');

            return redirect(url('/admin/passagens/'.$id));
        } catch (DomainException $e) {
            flash()->error($e->getMessage());

            return back();
        }
    }

    public function checkin(Request $request, string $id): Response
    {
        $validated = $request->validate([
            'documento_id' => 'required|exists:documentos_pax,id',
            'bagagens' => 'nullable|array',
            'bagagens.*.tipo' => 'nullable|in:mala,mochila,caixa,outro',
            'bagagens.*.peso_kg' => 'nullable|numeric|min:0',
            'bagagens.*.dimensoes' => 'nullable|string|max:60',
            'bagagens.*.etiqueta_rfid' => 'nullable|string|max:60',
        ]);

        try {
            $this->checkinService->executarCheckin(
                passagemId: $id,
                documentoId: $validated['documento_id'],
                bagagensData: $validated['bagagens'] ?? [],
                contexto: CheckinContexto::paraAdmin($request, 'Check-in via painel administrativo'),
            );

            flash()->success('Check-in realizado com sucesso');

            return redirect(url('/admin/passagens/'.$id));
        } catch (DomainException $e) {
            flash()->error($e->getMessage());

            return back();
        }
    }

    public function checkout(Request $request, string $id): Response
    {
        try {
            $this->checkinService->executarCheckout($id, CheckinContexto::paraAdmin($request, 'Check-out via painel administrativo'));

            flash()->success('Check-out realizado com sucesso');

            return redirect(url('/admin/passagens/'.$id));
        } catch (DomainException $e) {
            flash()->error($e->getMessage());

            return back();
        }
    }

    public function noShow(Request $request, string $id): Response
    {
        try {
            $passagem = $this->service->marcarNoShow($id);

            $this->auditoriaService?->registrar(
                passagemId: $id,
                acao: AcaoAuditoria::NO_SHOW,
                contexto: CheckinContexto::paraAdmin($request, 'Marcado como no-show pelo painel'),
                viagemId: $passagem->partidaId,
                statusNovo: $passagem->status->value,
            );

            flash()->success('Passageiro marcado como no-show');

            return redirect(url('/admin/passagens/'.$id));
        } catch (DomainException $e) {
            flash()->error($e->getMessage());

            return back();
        }
    }

    public function cancelar(string $id): Response
    {
        try {
            $this->service->cancelar($id);

            flash()->success('Passagem cancelada com sucesso');

            return redirect(url('/admin/passagens'));
        } catch (DomainException $e) {
            flash()->error($e->getMessage());

            return back();
        }
    }

    public function atribuirAssento(Request $request, string $id): Response
    {
        $validated = $request->validate([
            'assento_camarote' => 'required|string|max:20',
        ]);

        try {
            $this->service->atribuirAssento($id, $validated['assento_camarote']);

            flash()->success('Assento atribuído com sucesso');

            return redirect(url('/admin/passagens/'.$id));
        } catch (DomainException $e) {
            flash()->error($e->getMessage());

            return back();
        }
    }

    public function buscar(Request $request): JsonResponse
    {
        $termo = $request->query('q');

        if (empty($termo)) {
            return new JsonResponse(['passagem' => null]);
        }

        $passagem = $this->checkinService->buscarPassagemParaCheckin($termo);

        if (! $passagem) {
            return new JsonResponse(['passagem' => null]);
        }

        $resumo = $this->checkinService->obterResumoCheckin((string) $passagem->id);

        return new JsonResponse([
            'passagem' => $passagem,
            'resumo' => $resumo,
        ]);
    }

    public function validarEmbarque(string $id): JsonResponse
    {
        $validacao = $this->checkinService->validarParaEmbarque($id);

        return new JsonResponse($validacao);
    }
}
