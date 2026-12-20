<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Navios\Entities\Navio;
use App\Domain\Navios\Repositories\NavioRepositoryInterface;
use App\Domain\Navios\Services\NavioService;
use App\Domain\Shared\DomainException;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class NavioController
{
    public function __construct(
        private readonly NavioService $service,
        private readonly NavioRepositoryInterface $repo,
    ) {}

    public function index(Request $request): Response
    {
        $perPage = (int) ($request->query('per_page') ?? 15);
        $search = $request->query('q');
        $status = $request->query('status');

        $filters = [];
        if ($status) {
            $filters['status'] = $status;
        }

        $navios = $search
            ? $this->service->buscar($search, $perPage)
            : $this->service->listar($perPage, $filters);

        return new Response(view('admin.navios.index', [
            'navios' => $navios,
            'search' => $search,
            'status' => $status,
        ]));
    }

    public function create(): Response
    {
        return new Response(view('admin.navios.create'));
    }

    public function store(Request $request): Response
    {
        $validated = $request->validate([
            'nome' => 'required|string|max:120',
            'imo' => 'nullable|string|size:7',
            'bandeira' => 'nullable|string|max:60',
            'tipo' => 'required|in:ferry,catamara,carga,misto',
            'capacidade_passageiros' => 'required|integer|min:0|max:5000',
            'capacidade_tripulacao' => 'nullable|integer|min:0|max:200',
            'comprimento_m' => 'nullable|numeric|min:0|max:500',
            'largura_m' => 'nullable|numeric|min:0|max:100',
            'calado_m' => 'nullable|numeric|min:0|max:30',
            'ano_construcao' => 'nullable|integer|min:1900|max:'.(int) date('Y'),
            'status' => 'nullable|in:ativo,inativo,manutencao,descomissionado',
            'observacoes' => 'nullable|string',
        ]);

        try {
            $navio = $this->service->criar(
                nome: $validated['nome'],
                imo: $validated['imo'] ?? null,
                bandeira: $validated['bandeira'] ?? 'Angola',
                tipo: $validated['tipo'],
                capacidadePassageiros: (int) $validated['capacidade_passageiros'],
                capacidadeTripulacao: (int) ($validated['capacidade_tripulacao'] ?? 0),
                comprimentoM: isset($validated['comprimento_m']) ? (float) $validated['comprimento_m'] : null,
                larguraM: isset($validated['largura_m']) ? (float) $validated['largura_m'] : null,
                caladoM: isset($validated['calado_m']) ? (float) $validated['calado_m'] : null,
                anoConstrucao: isset($validated['ano_construcao']) ? (int) $validated['ano_construcao'] : null,
                status: $validated['status'] ?? Navio::STATUS_ATIVO,
                observacoes: $validated['observacoes'] ?? null,
            );

            flash()->success('Navio criado com sucesso');

            return redirect(url('/admin/navios/'.$navio->id));
        } catch (DomainException $e) {
            flash()->error($e->getMessage());

            return back()->withInput();
        }
    }

    public function show(string $id): Response
    {
        $navio = $this->service->encontrar($id);

        if (! $navio) {
            abort(404, 'Navio não encontrado');
        }

        $viagens = $this->service->listarViagens($id, 10);

        return new Response(view('admin.navios.show', [
            'navio' => $navio,
            'viagens' => $viagens,
        ]));
    }

    public function edit(string $id): Response
    {
        $navio = $this->service->encontrar($id);

        if (! $navio) {
            abort(404, 'Navio não encontrado');
        }

        return new Response(view('admin.navios.edit', [
            'navio' => $navio,
        ]));
    }

    public function update(Request $request, string $id): Response
    {
        $navio = $this->service->encontrar($id);

        if (! $navio) {
            abort(404, 'Navio não encontrado');
        }

        $validated = $request->validate([
            'nome' => 'required|string|max:120',
            'imo' => 'nullable|string|size:7',
            'bandeira' => 'nullable|string|max:60',
            'tipo' => 'required|in:ferry,catamara,carga,misto',
            'capacidade_passageiros' => 'required|integer|min:0|max:5000',
            'capacidade_tripulacao' => 'nullable|integer|min:0|max:200',
            'comprimento_m' => 'nullable|numeric|min:0|max:500',
            'largura_m' => 'nullable|numeric|min:0|max:100',
            'calado_m' => 'nullable|numeric|min:0|max:30',
            'ano_construcao' => 'nullable|integer|min:1900|max:'.(int) date('Y'),
            'status' => 'nullable|in:ativo,inativo,manutencao,descomissionado',
            'observacoes' => 'nullable|string',
        ]);

        try {
            $atualizado = new Navio(
                id: $navio->id,
                nome: $validated['nome'],
                imo: $validated['imo'] ?? null,
                bandeira: $validated['bandeira'] ?? 'Angola',
                tipo: $validated['tipo'],
                capacidadePassageiros: (int) $validated['capacidade_passageiros'],
                capacidadeTripulacao: (int) ($validated['capacidade_tripulacao'] ?? 0),
                comprimentoM: isset($validated['comprimento_m']) ? (float) $validated['comprimento_m'] : null,
                larguraM: isset($validated['largura_m']) ? (float) $validated['largura_m'] : null,
                caladoM: isset($validated['calado_m']) ? (float) $validated['calado_m'] : null,
                anoConstrucao: isset($validated['ano_construcao']) ? (int) $validated['ano_construcao'] : null,
                status: $validated['status'] ?? Navio::STATUS_ATIVO,
                observacoes: $validated['observacoes'] ?? null,
                createdAt: $navio->createdAt,
                updatedAt: CarbonImmutable::now(),
            );

            $this->service->atualizar($atualizado);

            flash()->success('Navio atualizado com sucesso');

            return redirect(url('/admin/navios/'.$id));
        } catch (DomainException $e) {
            flash()->error($e->getMessage());

            return back()->withInput();
        }
    }

    public function destroy(string $id): Response
    {
        $navio = $this->service->encontrar($id);

        if (! $navio) {
            abort(404, 'Navio não encontrado');
        }

        try {
            $this->service->deletar($id);

            flash()->success('Navio removido com sucesso');
        } catch (DomainException $e) {
            flash()->error($e->getMessage());
        }

        return redirect(url('/admin/navios'));
    }

    public function alterarStatus(Request $request, string $id): Response
    {
        $validated = $request->validate([
            'status' => 'required|in:ativo,inativo,manutencao,descomissionado',
        ]);

        try {
            $this->service->alterarStatus($id, $validated['status']);

            flash()->success('Status do navio alterado com sucesso');
        } catch (DomainException $e) {
            flash()->error($e->getMessage());
        }

        return back();
    }
}
