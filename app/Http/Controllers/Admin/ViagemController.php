<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Navios\Repositories\NavioRepositoryInterface;
use App\Domain\Portos\Repositories\PortoRepositoryInterface;
use App\Domain\Shared\DomainException;
use App\Domain\Shared\ValueObjects\ValorAOA;
use App\Domain\Viagens\Entities\Viagem;
use App\Domain\Viagens\Repositories\ViagemRepositoryInterface;
use App\Domain\Viagens\Services\ViagemService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ViagemController
{
    public function __construct(
        private readonly ViagemService $service,
        private readonly ViagemRepositoryInterface $repo,
        private readonly NavioRepositoryInterface $navioRepo,
        private readonly PortoRepositoryInterface $portoRepo,
    ) {}

    public function index(Request $request): Response
    {
        $perPage = (int) ($request->query('per_page') ?? 15);
        $search = $request->query('q');
        $status = $request->query('status');
        $navioId = $request->query('navio_id');

        $filters = [];
        if ($status) {
            $filters['status'] = $status;
        }
        if ($navioId) {
            $filters['navio_id'] = $navioId;
        }

        $viagens = $search
            ? $this->service->buscar($search, $perPage)
            : $this->service->listar($perPage, $filters);

        $navios = $this->navioRepo->findAtivos();
        $portos = $this->portoRepo->allAtivos();

        return new Response(view('admin.viagens.index', [
            'viagens' => $viagens,
            'navios' => $navios,
            'portos' => $portos,
            'search' => $search,
            'status' => $status,
            'navioId' => $navioId,
        ]));
    }

    public function create(): Response
    {
        $navios = $this->navioRepo->findAtivos();
        $portos = $this->portoRepo->allAtivos();

        return new Response(view('admin.viagens.create', [
            'navios' => $navios,
            'portos' => $portos,
        ]));
    }

    public function store(Request $request): Response
    {
        $validated = $request->validate([
            'codigo' => 'required|string|max:20|unique:viagens,codigo',
            'navio_id' => 'required|exists:navios,id',
            'porto_origem_id' => 'required|exists:portos,id',
            'porto_destino_id' => 'required|exists:portos,id|different:porto_origem_id',
            'data_partida' => 'required|date|after_or_equal:today',
            'data_chegada_prevista' => 'nullable|date|after_or_equal:data_partida',
            'tarifa_economica_kwanzas' => 'required|numeric|min:0',
            'tarifa_executiva_kwanzas' => 'nullable|numeric|min:0',
            'observacoes' => 'nullable|string',
        ]);

        try {
            $viagem = $this->service->criar(
                codigo: $validated['codigo'],
                navioId: (string) $validated['navio_id'],
                portoOrigemId: (string) $validated['porto_origem_id'],
                portoDestinoId: (string) $validated['porto_destino_id'],
                dataPartida: CarbonImmutable::parse($validated['data_partida']),
                dataChegadaPrevista: isset($validated['data_chegada_prevista'])
                    ? CarbonImmutable::parse($validated['data_chegada_prevista'])
                    : null,
                tarifaEconomica: ValorAOA::deKwanzas((float) $validated['tarifa_economica_kwanzas']),
                tarifaExecutiva: isset($validated['tarifa_executiva_kwanzas'])
                    ? ValorAOA::deKwanzas((float) $validated['tarifa_executiva_kwanzas'])
                    : null,
                observacoes: $validated['observacoes'] ?? null,
            );

            flash()->success('Viagem criada com sucesso');

            return redirect(url('/admin/viagens/'.$viagem->id));
        } catch (DomainException $e) {
            flash()->error($e->getMessage());

            return back()->withInput();
        }
    }

    public function show(string $id): Response
    {
        $viagem = $this->service->encontrar($id);

        if (! $viagem) {
            abort(404, 'Viagem não encontrada');
        }

        $navio = $this->navioRepo->findById($viagem->navioId);
        $portoOrigem = $this->portoRepo->findById($viagem->portoOrigemId);
        $portoDestino = $this->portoRepo->findById($viagem->portoDestinoId);

        return new Response(view('admin.viagens.show', [
            'viagem' => $viagem,
            'navio' => $navio,
            'portoOrigem' => $portoOrigem,
            'portoDestino' => $portoDestino,
        ]));
    }

    public function edit(string $id): Response
    {
        $viagem = $this->service->encontrar($id);

        if (! $viagem) {
            abort(404, 'Viagem não encontrada');
        }

        $navios = $this->navioRepo->findAtivos();
        $portos = $this->portoRepo->allAtivos();

        return new Response(view('admin.viagens.edit', [
            'viagem' => $viagem,
            'navios' => $navios,
            'portos' => $portos,
        ]));
    }

    public function update(Request $request, string $id): Response
    {
        $viagem = $this->service->encontrar($id);

        if (! $viagem) {
            abort(404, 'Viagem não encontrada');
        }

        $validated = $request->validate([
            'codigo' => 'required|string|max:20|unique:viagens,codigo,'.$id,
            'navio_id' => 'required|exists:navios,id',
            'porto_origem_id' => 'required|exists:portos,id',
            'porto_destino_id' => 'required|exists:portos,id|different:porto_origem_id',
            'data_partida' => 'required|date|after_or_equal:today',
            'data_chegada_prevista' => 'nullable|date|after_or_equal:data_partida',
            'tarifa_economica_kwanzas' => 'required|numeric|min:0',
            'tarifa_executiva_kwanzas' => 'nullable|numeric|min:0',
            'observacoes' => 'nullable|string',
        ]);

        try {
            $atualizada = new Viagem(
                id: $viagem->id,
                codigo: $validated['codigo'],
                navioId: (string) $validated['navio_id'],
                portoOrigemId: (string) $validated['porto_origem_id'],
                portoDestinoId: (string) $validated['porto_destino_id'],
                dataPartida: CarbonImmutable::parse($validated['data_partida']),
                dataChegadaPrevista: isset($validated['data_chegada_prevista'])
                    ? CarbonImmutable::parse($validated['data_chegada_prevista'])
                    : null,
                dataChegadaReal: $viagem->dataChegadaReal,
                status: $viagem->status,
                tarifaEconomica: ValorAOA::deKwanzas((float) $validated['tarifa_economica_kwanzas']),
                tarifaExecutiva: isset($validated['tarifa_executiva_kwanzas'])
                    ? ValorAOA::deKwanzas((float) $validated['tarifa_executiva_kwanzas'])
                    : null,
                observacoes: $validated['observacoes'] ?? null,
                createdAt: $viagem->createdAt,
                updatedAt: CarbonImmutable::now(),
            );

            $this->service->atualizar($atualizada);

            flash()->success('Viagem atualizada com sucesso');

            return redirect(url('/admin/viagens/'.$id));
        } catch (DomainException $e) {
            flash()->error($e->getMessage());

            return back()->withInput();
        }
    }

    public function destroy(string $id): Response
    {
        $viagem = $this->service->encontrar($id);

        if (! $viagem) {
            abort(404, 'Viagem não encontrada');
        }

        try {
            $this->service->cancelar($id);

            flash()->success('Viagem cancelada com sucesso');
        } catch (DomainException $e) {
            flash()->error($e->getMessage());
        }

        return redirect(url('/admin/viagens'));
    }

    // Status transitions
    public function abrirCheckin(string $id): Response
    {
        try {
            $this->service->abrirCheckin($id);
            flash()->success('Check-in aberto com sucesso');
        } catch (DomainException $e) {
            flash()->error($e->getMessage());
        }

        return back();
    }

    public function iniciarEmbarque(string $id): Response
    {
        try {
            $this->service->iniciarEmbarque($id);
            flash()->success('Embarque iniciado com sucesso');
        } catch (DomainException $e) {
            flash()->error($e->getMessage());
        }

        return back();
    }

    public function partir(string $id): Response
    {
        try {
            $this->service->partir($id);
            flash()->success('Viagem marcada como partida');
        } catch (DomainException $e) {
            flash()->error($e->getMessage());
        }

        return back();
    }

    public function emTransito(string $id): Response
    {
        try {
            $this->service->emTransito($id);
            flash()->success('Viagem em trânsito');
        } catch (DomainException $e) {
            flash()->error($e->getMessage());
        }

        return back();
    }

    public function chegar(string $id): Response
    {
        try {
            $this->service->chegar($id);
            flash()->success('Viagem chegada registrada');
        } catch (DomainException $e) {
            flash()->error($e->getMessage());
        }

        return back();
    }

    public function concluir(string $id): Response
    {
        try {
            $this->service->concluir($id);
            flash()->success('Viagem concluída com sucesso');
        } catch (DomainException $e) {
            flash()->error($e->getMessage());
        }

        return back();
    }

    public function cancelar(string $id): Response
    {
        try {
            $this->service->cancelar($id);
            flash()->success('Viagem cancelada');
        } catch (DomainException $e) {
            flash()->error($e->getMessage());
        }

        return back();
    }
}
