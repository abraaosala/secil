<?php

declare(strict_types=1);

namespace App\Domain\Navios\Services;

use App\Domain\Navios\Entities\Navio;
use App\Domain\Navios\Repositories\NavioRepositoryInterface;
use App\Domain\Shared\DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class NavioService
{
    public function __construct(
        private readonly NavioRepositoryInterface $navioRepo,
    ) {}

    public function listar(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        return $this->navioRepo->all($perPage, $filters);
    }

    public function buscar(string $termo, int $perPage = 15): LengthAwarePaginator
    {
        if (empty(trim($termo))) {
            return $this->navioRepo->all($perPage);
        }

        return $this->navioRepo->search($termo, $perPage);
    }

    public function encontrar(string $id): ?Navio
    {
        return $this->navioRepo->findById($id);
    }

    public function encontrarPorImo(string $imo): ?Navio
    {
        return $this->navioRepo->findByImo($imo);
    }

    public function listarAtivos(): array
    {
        return $this->navioRepo->findAtivos();
    }

    public function criar(
        string $nome,
        ?string $imo = null,
        string $bandeira = 'Angola',
        string $tipo = Navio::TIPO_FERRY,
        int $capacidadePassageiros = 0,
        int $capacidadeTripulacao = 0,
        ?float $comprimentoM = null,
        ?float $larguraM = null,
        ?float $caladoM = null,
        ?int $anoConstrucao = null,
        string $status = Navio::STATUS_ATIVO,
        ?string $observacoes = null,
    ): Navio {
        $navio = Navio::criar(
            nome: $nome,
            imo: $imo,
            bandeira: $bandeira,
            tipo: $tipo,
            capacidadePassageiros: $capacidadePassageiros,
            capacidadeTripulacao: $capacidadeTripulacao,
            comprimentoM: $comprimentoM,
            larguraM: $larguraM,
            caladoM: $caladoM,
            anoConstrucao: $anoConstrucao,
            status: $status,
            observacoes: $observacoes,
        );

        return $this->navioRepo->create($navio);
    }

    public function atualizar(Navio $navio): Navio
    {
        $existente = $this->navioRepo->findById((string) $navio->id);

        if (! $existente) {
            throw new DomainException("Navio {$navio->id} não encontrado");
        }

        $sucesso = $this->navioRepo->update($navio);

        if (! $sucesso) {
            throw new DomainException("Falha ao atualizar navio {$navio->id}");
        }

        return $this->navioRepo->findById((string) $navio->id) ?? $navio;
    }

    public function alterarStatus(string $id, string $status): Navio
    {
        $navio = $this->navioRepo->findById($id);

        if (! $navio) {
            throw new DomainException("Navio {$id} não encontrado");
        }

        $atualizado = $navio->comStatus($status);
        $this->navioRepo->update($atualizado);

        return $this->navioRepo->findById($id) ?? $atualizado;
    }

    public function deletar(string $id): void
    {
        $navio = $this->navioRepo->findById($id);

        if (! $navio) {
            throw new DomainException("Navio {$id} não encontrado");
        }

        // Verificar se tem viagens associadas
        // (Poderia verificar via repository, mas o FK RESTRICT no DB vai impedir)

        if (! $this->navioRepo->delete($id)) {
            throw new DomainException("Falha ao deletar navio {$id}");
        }
    }

    public function total(): int
    {
        return $this->navioRepo->count();
    }

    public function totalAtivos(): int
    {
        return $this->navioRepo->countAtivos();
    }

    public function listarViagens(string $navioId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->navioRepo->findViagensByNavio($navioId, $perPage);
    }
}
