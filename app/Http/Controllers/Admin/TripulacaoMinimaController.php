<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Navios\Repositories\NavioRepositoryInterface;
use App\Domain\Shared\DomainException;
use App\Domain\TripulacaoMinima\Repositories\TripulacaoMinimaRepositoryInterface;
use App\Domain\TripulacaoMinima\Services\TripulacaoMinimaService;
use App\Domain\Viagens\Repositories\ViagemRepositoryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class TripulacaoMinimaController
{
    public function __construct(
        private readonly TripulacaoMinimaService $service,
        private readonly TripulacaoMinimaRepositoryInterface $repo,
        private readonly NavioRepositoryInterface $navioRepo,
        private readonly ViagemRepositoryInterface $viagemRepo,
    ) {}

    // ========== Requisitos (por navio) ==========

    public function requisitos(string $navioId): Response
    {
        $navio = $this->navioRepo->findById($navioId);

        if (! $navio) {
            abort(404, 'Navio não encontrado');
        }

        $requisitos = $this->service->listarRequisitos($navioId);

        return new Response(view('admin.tripulacao.requisitos', [
            'navio' => $navio,
            'requisitos' => $requisitos,
        ]));
    }

    public function criarRequisito(Request $request, string $navioId): Response
    {
        $navio = $this->navioRepo->findById($navioId);

        if (! $navio) {
            abort(404, 'Navio não encontrado');
        }

        $validated = $request->validate([
            'cargo' => 'required|string|max:60',
            'quantidade_minima' => 'required|integer|min:1|max:50',
            'obrigatorio_inamar' => 'nullable|boolean',
        ]);

        try {
            $this->service->definirRequisito(
                navioId: $navioId,
                cargo: $validated['cargo'],
                quantidadeMinima: (int) $validated['quantidade_minima'],
                obrigatorioInamar: (bool) ($validated['obrigatorio_inamar'] ?? true),
            );

            flash()->success('Requisito de tripulação definido com sucesso');
        } catch (DomainException $e) {
            flash()->error($e->getMessage());
        }

        return back();
    }

    public function atualizarRequisito(Request $request, string $id): Response
    {
        $requisito = $this->repo->findRequisitoById($id);

        if (! $requisito) {
            abort(404, 'Requisito não encontrado');
        }

        $validated = $request->validate([
            'cargo' => 'required|string|max:60',
            'quantidade_minima' => 'required|integer|min:1|max:50',
            'obrigatorio_inamar' => 'nullable|boolean',
        ]);

        try {
            $atualizado = $requisito->comQuantidade((int) $validated['quantidade_minima']);
            $this->repo->update($atualizado);

            flash()->success('Requisito atualizado com sucesso');
        } catch (DomainException $e) {
            flash()->error($e->getMessage());
        }

        return back();
    }

    public function removerRequisito(string $id): Response
    {
        $requisito = $this->repo->findRequisitoById($id);

        if (! $requisito) {
            abort(404, 'Requisito não encontrado');
        }

        try {
            $this->service->removerRequisito($id);
            flash()->success('Requisito removido com sucesso');
        } catch (DomainException $e) {
            flash()->error($e->getMessage());
        }

        return back();
    }

    // ========== Tripulantes embarcados (por viagem) ==========

    public function tripulantes(string $viagemId): Response
    {
        $viagem = $this->viagemRepo->findById($viagemId);

        if (! $viagem) {
            abort(404, 'Viagem não encontrada');
        }

        $navio = $this->navioRepo->findById($viagem->navioId);
        $tripulantes = $this->service->listarTripulantes($viagemId);
        $validacao = $this->service->validarTripulacaoMinima($viagemId);
        $pendentes = $this->service->listarPendentesValidacao($viagemId);

        return new Response(view('admin.tripulacao.tripulantes', [
            'viagem' => $viagem,
            'navio' => $navio,
            'tripulantes' => $tripulantes,
            'validacao' => $validacao,
            'pendentes' => $pendentes,
        ]));
    }

    public function adicionarTripulante(Request $request, string $viagemId): Response
    {
        $viagem = $this->viagemRepo->findById($viagemId);

        if (! $viagem) {
            abort(404, 'Viagem não encontrada');
        }

        $validated = $request->validate([
            'cargo' => 'required|string|max:60',
            'nome_completo' => 'required|string|max:180',
            'numero_registro' => 'nullable|string|max:60',
            'documento_tipo' => 'nullable|in:cdc,passaporte,bi,outro',
            'documento_numero' => 'nullable|string|max:60',
            'documento_validade' => 'nullable|date|after_or_equal:today',
        ]);

        try {
            $this->service->adicionarTripulante(
                viagemId: $viagemId,
                cargo: $validated['cargo'],
                nomeCompleto: $validated['nome_completo'],
                numeroRegistro: $validated['numero_registro'] ?? null,
                documentoTipo: $validated['documento_tipo'] ?? null,
                documentoNumero: $validated['documento_numero'] ?? null,
                documentoValidade: isset($validated['documento_validade'])
                    ? CarbonImmutable::parse($validated['documento_validade'])
                    : null,
            );

            flash()->success('Tripulante adicionado com sucesso');
        } catch (DomainException $e) {
            flash()->error($e->getMessage());
        }

        return back();
    }

    public function validarTripulante(Request $request, string $tripulanteId): Response
    {
        $tripulante = $this->repo->findById($tripulanteId);

        if (! $tripulante) {
            abort(404, 'Tripulante não encontrado');
        }

        // Use authenticated user as validator
        $user = $request->user();
        $validadoPor = $user ? $user->name : 'Sistema';

        try {
            $this->service->validarTripulante($tripulanteId, $validadoPor);
            flash()->success('Tripulante validado para INAMAR');
        } catch (DomainException $e) {
            flash()->error($e->getMessage());
        }

        return back();
    }

    public function removerTripulante(string $id): Response
    {
        $tripulante = $this->repo->findById($id);

        if (! $tripulante) {
            abort(404, 'Tripulante não encontrado');
        }

        try {
            $this->service->removerTripulante($id);
            flash()->success('Tripulante removido com sucesso');
        } catch (DomainException $e) {
            flash()->error($e->getMessage());
        }

        return back();
    }

    public function validacaoInamar(string $viagemId): Response
    {
        $viagem = $this->viagemRepo->findById($viagemId);

        if (! $viagem) {
            abort(404, 'Viagem não encontrada');
        }

        $navio = $this->navioRepo->findById($viagem->navioId);
        $validacao = $this->service->validarTripulacaoMinima($viagemId);

        return new Response(view('admin.tripulacao.validacao', [
            'viagem' => $viagem,
            'navio' => $navio,
            'validacao' => $validacao,
        ]));
    }
}
