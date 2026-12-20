<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Passageiros\Repositories\PassageiroRepositoryInterface;
use App\Domain\Passageiros\Repositories\ReservaRepositoryInterface;
use App\Domain\Passageiros\Services\ReservaService;
use App\Domain\Shared\DomainException;
use App\Domain\Shared\ValueObjects\ValorAOA;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ReservaController
{
    public function __construct(
        private readonly ReservaService $service,
        private readonly ReservaRepositoryInterface $repo,
        private readonly PassageiroRepositoryInterface $passageiroRepo,
    ) {}

    public function index(Request $request): Response
    {
        $perPage = (int) ($request->query('per_page') ?? 15);
        $search = $request->query('q');
        $status = $request->query('status');
        $passageiroId = $request->query('passageiro_id');
        $partidaId = $request->query('partida_id');

        $filters = [];
        if ($status) {
            $filters['status'] = $status;
        }
        if ($passageiroId) {
            $filters['passageiro_id'] = $passageiroId;
        }
        if ($partidaId) {
            $filters['partida_id'] = $partidaId;
        }

        $reservas = $search
            ? $this->service->buscar($search, $perPage)
            : $this->service->listar($perPage, $filters);

        return new Response(view('admin.reservas.index', [
            'reservas' => $reservas,
            'search' => $search,
            'status' => $status,
            'passageiroId' => $passageiroId,
            'partidaId' => $partidaId,
        ]));
    }

    public function create(Request $request): Response
    {
        $passageiroId = $request->query('passageiro_id');
        $passageiro = null;

        if ($passageiroId) {
            $passageiro = $this->passageiroRepo->findById($passageiroId);
        }

        return new Response(view('admin.reservas.create', [
            'passageiro' => $passageiro,
        ]));
    }

    public function store(Request $request): Response
    {
        $validated = $request->validate([
            'passageiro_id' => 'required|exists:passageiros,id',
            'partida_id' => 'nullable|exists:viagens,id',
            'valor_total_kz' => 'nullable|numeric|min:0',
            'expira_em' => 'nullable|date|after:now',
        ]);

        $valorTotal = ValorAOA::deKwanzas((float) ($validated['valor_total_kz'] ?? 0));

        $reserva = $this->service->criar(
            passageiroId: $validated['passageiro_id'],
            partidaId: $validated['partida_id'] ?? null,
            valorTotal: $valorTotal,
            expiraEm: isset($validated['expira_em'])
                ? CarbonImmutable::parse($validated['expira_em'])
                : null,
        );

        flash()->success('Reserva criada com sucesso');

        return redirect(url('/admin/reservas/'.$reserva->id));
    }

    public function show(string $id): Response
    {
        $reserva = $this->service->encontrar($id);

        if (! $reserva) {
            abort(404, 'Reserva não encontrada');
        }

        $passageiro = $this->passageiroRepo->findById($reserva->passageiroId);

        return new Response(view('admin.reservas.show', [
            'reserva' => $reserva,
            'passageiro' => $passageiro,
        ]));
    }

    public function confirmar(Request $request, string $id): Response
    {
        $validated = $request->validate([
            'forma_pagamento' => 'required|in:multicaixa,referencia_multicaixa,cartao,dinheiro,transferencia,outro',
        ]);

        try {
            $this->service->confirmar($id, $validated['forma_pagamento']);

            flash()->success('Reserva confirmada com sucesso');

            return redirect(url('/admin/reservas/'.$id));
        } catch (DomainException $e) {
            flash()->error($e->getMessage());

            return back();
        }
    }

    public function cancelar(string $id): Response
    {
        try {
            $this->service->cancelar($id);

            flash()->success('Reserva cancelada com sucesso');

            return redirect(url('/admin/reservas'));
        } catch (DomainException $e) {
            flash()->error($e->getMessage());

            return back();
        }
    }

    public function expirar(string $id): Response
    {
        try {
            $this->service->expirar($id);

            flash()->success('Reserva expirada com sucesso');

            return redirect(url('/admin/reservas'));
        } catch (DomainException $e) {
            flash()->error($e->getMessage());

            return back();
        }
    }

    public function atribuirPartida(Request $request, string $id): Response
    {
        $validated = $request->validate([
            'partida_id' => 'required|exists:viagens,id',
        ]);

        try {
            $this->service->atribuirPartida($id, $validated['partida_id']);

            flash()->success('Partida atribuída com sucesso');

            return redirect(url('/admin/reservas/'.$id));
        } catch (DomainException $e) {
            flash()->error($e->getMessage());

            return back();
        }
    }

    public function processarExpiradas(): Response
    {
        $count = $this->service->processarExpiradas();

        flash()->success("{$count} reservas expiradas processadas");

        return redirect(url('/admin/reservas'));
    }
}
