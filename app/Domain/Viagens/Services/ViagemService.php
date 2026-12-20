<?php

declare(strict_types=1);

namespace App\Domain\Viagens\Services;

use App\Domain\Navios\Repositories\NavioRepositoryInterface;
use App\Domain\Shared\DomainException;
use App\Domain\Shared\ValueObjects\ValorAOA;
use App\Domain\Viagens\Entities\Viagem;
use App\Domain\Viagens\Repositories\ViagemRepositoryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class ViagemService
{
    public function __construct(
        private readonly ViagemRepositoryInterface $viagemRepo,
        private readonly NavioRepositoryInterface $navioRepo,
    ) {}

    public function listar(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        return $this->viagemRepo->all($perPage, $filters);
    }

    public function buscar(string $termo, int $perPage = 15): LengthAwarePaginator
    {
        if (empty(trim($termo))) {
            return $this->viagemRepo->all($perPage);
        }

        return $this->viagemRepo->search($termo, $perPage);
    }

    public function encontrar(string $id): ?Viagem
    {
        return $this->viagemRepo->findById($id);
    }

    public function encontrarPorCodigo(string $codigo): ?Viagem
    {
        return $this->viagemRepo->findByCodigo($codigo);
    }

    /** @return Viagem[] */
    public function listarPorStatus(string $status): array
    {
        return $this->viagemRepo->findByStatus($status);
    }

    /** @return Viagem[] */
    public function listarPorData(CarbonImmutable $data): array
    {
        return $this->viagemRepo->findByData($data);
    }

    /** @return Viagem[] */
    public function listarProximas(int $limit = 10): array
    {
        return $this->viagemRepo->findProximas($limit);
    }

    public function criar(
        string $codigo,
        string $navioId,
        string $portoOrigemId,
        string $portoDestinoId,
        CarbonImmutable $dataPartida,
        ?CarbonImmutable $dataChegadaPrevista,
        ValorAOA $tarifaEconomica,
        ?ValorAOA $tarifaExecutiva = null,
        ?string $observacoes = null,
    ): Viagem {
        // Validar navio existe e está ativo
        $navio = $this->navioRepo->findById($navioId);

        if (! $navio) {
            throw new DomainException("Navio {$navioId} não encontrado");
        }

        if (! $navio->podeOperar()) {
            throw new DomainException("Navio {$navio->nome} não pode operar (status: {$navio->status})");
        }

        // Validar portos diferentes
        if ($portoOrigemId === $portoDestinoId) {
            throw new DomainException('Porto de origem e destino devem ser diferentes');
        }

        // Validar data partida futura
        if ($dataPartida <= CarbonImmutable::now()) {
            throw new DomainException('Data de partida deve ser futura');
        }

        $viagem = Viagem::criar(
            codigo: $codigo,
            navioId: $navioId,
            portoOrigemId: $portoOrigemId,
            portoDestinoId: $portoDestinoId,
            dataPartida: $dataPartida,
            dataChegadaPrevista: $dataChegadaPrevista,
            tarifaEconomica: $tarifaEconomica,
            tarifaExecutiva: $tarifaExecutiva,
            observacoes: $observacoes,
        );

        return $this->viagemRepo->create($viagem);
    }

    public function atualizar(Viagem $viagem): Viagem
    {
        $existente = $this->viagemRepo->findById((string) $viagem->id);

        if (! $existente) {
            throw new DomainException("Viagem {$viagem->id} não encontrada");
        }

        if ($existente->isFinalizada()) {
            throw new DomainException('Viagem finalizada não pode ser alterada');
        }

        // Validar navio se mudou
        if ($viagem->navioId !== $existente->navioId) {
            $navio = $this->navioRepo->findById($viagem->navioId);
            if (! $navio || ! $navio->podeOperar()) {
                throw new DomainException('Navio selecionado não pode operar');
            }
        }

        $sucesso = $this->viagemRepo->update($viagem);

        if (! $sucesso) {
            throw new DomainException("Falha ao atualizar viagem {$viagem->id}");
        }

        return $this->viagemRepo->findById((string) $viagem->id) ?? $viagem;
    }

    public function abrirCheckin(string $id): Viagem
    {
        $viagem = $this->viagemRepo->findById($id);

        if (! $viagem) {
            throw new DomainException("Viagem {$id} não encontrada");
        }

        $atualizada = $viagem->abrirCheckin();
        $this->viagemRepo->update($atualizada);

        return $this->viagemRepo->findById($id) ?? $atualizada;
    }

    public function iniciarEmbarque(string $id): Viagem
    {
        $viagem = $this->viagemRepo->findById($id);

        if (! $viagem) {
            throw new DomainException("Viagem {$id} não encontrada");
        }

        $atualizada = $viagem->iniciarEmbarque();
        $this->viagemRepo->update($atualizada);

        return $this->viagemRepo->findById($id) ?? $atualizada;
    }

    public function partir(string $id): Viagem
    {
        $viagem = $this->viagemRepo->findById($id);

        if (! $viagem) {
            throw new DomainException("Viagem {$id} não encontrada");
        }

        $atualizada = $viagem->partir();
        $this->viagemRepo->update($atualizada);

        return $this->viagemRepo->findById($id) ?? $atualizada;
    }

    public function emTransito(string $id): Viagem
    {
        $viagem = $this->viagemRepo->findById($id);

        if (! $viagem) {
            throw new DomainException("Viagem {$id} não encontrada");
        }

        $atualizada = $viagem->emTransito();
        $this->viagemRepo->update($atualizada);

        return $this->viagemRepo->findById($id) ?? $atualizada;
    }

    public function chegar(string $id, ?CarbonImmutable $dataChegadaReal = null): Viagem
    {
        $viagem = $this->viagemRepo->findById($id);

        if (! $viagem) {
            throw new DomainException("Viagem {$id} não encontrada");
        }

        $atualizada = $viagem->chegar($dataChegadaReal);
        $this->viagemRepo->update($atualizada);

        return $this->viagemRepo->findById($id) ?? $atualizada;
    }

    public function concluir(string $id): Viagem
    {
        $viagem = $this->viagemRepo->findById($id);

        if (! $viagem) {
            throw new DomainException("Viagem {$id} não encontrada");
        }

        $atualizada = $viagem->concluir();
        $this->viagemRepo->update($atualizada);

        return $this->viagemRepo->findById($id) ?? $atualizada;
    }

    public function cancelar(string $id): Viagem
    {
        $viagem = $this->viagemRepo->findById($id);

        if (! $viagem) {
            throw new DomainException("Viagem {$id} não encontrada");
        }

        $atualizada = $viagem->cancelar();
        $this->viagemRepo->update($atualizada);

        return $this->viagemRepo->findById($id) ?? $atualizada;
    }

    public function deletar(string $id): void
    {
        $viagem = $this->viagemRepo->findById($id);

        if (! $viagem) {
            throw new DomainException("Viagem {$id} não encontrada");
        }

        if ($viagem->isFinalizada()) {
            throw new DomainException('Viagem finalizada não pode ser deletada');
        }

        if (! $this->viagemRepo->delete($id)) {
            throw new DomainException("Falha ao deletar viagem {$id}");
        }
    }

    public function total(): int
    {
        return $this->viagemRepo->count();
    }

    public function totalPorStatus(string $status): int
    {
        return $this->viagemRepo->countByStatus($status);
    }
}
