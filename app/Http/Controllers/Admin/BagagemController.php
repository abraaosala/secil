<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Passageiros\Entities\Bagagem;
use App\Domain\Passageiros\Repositories\BagagemRepositoryInterface;
use App\Domain\Passageiros\Repositories\PassagemRepositoryInterface;
use App\Domain\Passageiros\Services\BagagemService;
use App\Domain\Shared\DomainException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class BagagemController
{
    public function __construct(
        private readonly BagagemService $service,
        private readonly BagagemRepositoryInterface $repo,
        private readonly PassagemRepositoryInterface $passagemRepo,
    ) {}

    public function index(Request $request): Response
    {
        $perPage = (int) ($request->query('per_page') ?? 15);
        $status = $request->query('status');
        $passagemId = $request->query('passagem_id');

        $bagagens = collect();

        if ($passagemId) {
            $bagagens = $this->service->listarPorPassagem($passagemId);
        } elseif ($status) {
            $bagagens = $this->service->listarPorStatus($status);
        } else {
            $bagagens = collect();
        }

        return new Response(view('admin.bagagens.index', [
            'bagagens' => $bagagens,
            'status' => $status,
            'passagemId' => $passagemId,
            'statusOptions' => [
                Bagagem::STATUS_REGISTRADA,
                Bagagem::STATUS_EMBARCADA,
                Bagagem::STATUS_DESEMBARCADA,
                Bagagem::STATUS_ENTREGUE,
                Bagagem::STATUS_EXTRAVIADA,
            ],
        ]));
    }

    public function create(Request $request): Response
    {
        $passagemId = $request->query('passagem_id');
        $passagem = null;

        if ($passagemId) {
            $passagem = $this->passagemRepo->findById($passagemId);
        }

        return new Response(view('admin.bagagens.create', [
            'passagem' => $passagem,
        ]));
    }

    public function store(Request $request): Response
    {
        $validated = $request->validate([
            'passagem_id' => 'required|exists:passagens,id',
            'tipo' => 'required|in:mala,mochila,caixa,outro',
            'peso_kg' => 'required|numeric|min:0|max:100',
            'dimensoes' => 'nullable|string|max:60',
            'etiqueta_rfid' => 'nullable|string|max:60|unique:bagagens,etiqueta_rfid',
        ]);

        try {
            $bagagem = $this->service->registrar(
                passagemId: $validated['passagem_id'],
                tipo: $validated['tipo'],
                pesoKg: (float) $validated['peso_kg'],
                dimensoes: $validated['dimensoes'] ?? null,
                etiquetaRfid: $validated['etiqueta_rfid'] ?? null,
            );

            flash()->success('Bagagem registrada com sucesso');

            return redirect(url('/admin/bagagens?passagem_id='.$bagagem->passagemId));
        } catch (DomainException $e) {
            flash()->error($e->getMessage());

            return back();
        }
    }

    public function show(string $id): Response
    {
        $bagagem = $this->service->encontrar($id);

        if (! $bagagem) {
            abort(404, 'Bagagem não encontrada');
        }

        $passagem = $this->passagemRepo->findById($bagagem->passagemId);

        return new Response(view('admin.bagagens.show', [
            'bagagem' => $bagagem,
            'passagem' => $passagem,
        ]));
    }

    public function embarcar(string $id): Response
    {
        try {
            $this->service->embarcar($id);

            flash()->success('Bagagem embarcada com sucesso');

            return back();
        } catch (DomainException $e) {
            flash()->error($e->getMessage());

            return back();
        }
    }

    public function desembarcar(string $id): Response
    {
        try {
            $this->service->desembarcar($id);

            flash()->success('Bagagem desembarcada com sucesso');

            return back();
        } catch (DomainException $e) {
            flash()->error($e->getMessage());

            return back();
        }
    }

    public function entregar(string $id): Response
    {
        try {
            $this->service->entregar($id);

            flash()->success('Bagagem entregue com sucesso');

            return back();
        } catch (DomainException $e) {
            flash()->error($e->getMessage());

            return back();
        }
    }

    public function extraviar(string $id): Response
    {
        try {
            $this->service->extraviar($id);

            flash()->success('Bagagem marcada como extraviada');

            return back();
        } catch (DomainException $e) {
            flash()->error($e->getMessage());

            return back();
        }
    }

    public function atualizarPeso(Request $request, string $id): Response
    {
        $validated = $request->validate([
            'peso_kg' => 'required|numeric|min:0|max:100',
        ]);

        try {
            $this->service->atualizarPeso($id, (float) $validated['peso_kg']);

            flash()->success('Peso atualizado com sucesso');

            return back();
        } catch (DomainException $e) {
            flash()->error($e->getMessage());

            return back();
        }
    }

    public function excesso(string $passagemId): Response
    {
        $passagem = $this->passagemRepo->findById($passagemId);

        if (! $passagem) {
            abort(404, 'Passagem não encontrada');
        }

        $excessoTotal = $this->service->calcularExcessoTotal($passagemId);
        $taxaTotal = $this->service->calcularTaxaExcessoTotal($passagemId);

        return new Response(view('admin.bagagens.excesso', [
            'passagem' => $passagem,
            'excessoTotal' => $excessoTotal,
            'taxaTotal' => $taxaTotal,
        ]));
    }
}
