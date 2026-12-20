<?php

declare(strict_types=1);

namespace App\Domain\Passageiros\Services;

use App\Domain\Passageiros\Entities\Reserva;
use App\Domain\Passageiros\Repositories\PassageiroRepositoryInterface;
use App\Domain\Passageiros\Repositories\ReservaRepositoryInterface;
use App\Domain\Shared\DomainException;
use App\Domain\Shared\ValueObjects\ValorAOA;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class ReservaService
{
    public function __construct(
        private readonly ReservaRepositoryInterface $reservaRepo,
        private readonly PassageiroRepositoryInterface $passageiroRepo,
    ) {}

    public function listar(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        return $this->reservaRepo->all($perPage, $filters);
    }

    public function buscar(string $termo, int $perPage = 15): LengthAwarePaginator
    {
        return $this->reservaRepo->search($termo, $perPage);
    }

    public function encontrar(string $id): ?Reserva
    {
        return $this->reservaRepo->findById($id);
    }

    public function encontrarPorCodigo(string $codigo): ?Reserva
    {
        return $this->reservaRepo->findByCodigoReserva($codigo);
    }

    public function listarPorPassageiro(string $passageiroId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->reservaRepo->findByPassageiroId($passageiroId, $perPage);
    }

    public function listarPorPartida(string $partidaId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->reservaRepo->findByPartidaId($partidaId, $perPage);
    }

    public function listarPendentes(int $perPage = 15): LengthAwarePaginator
    {
        return $this->reservaRepo->findPendentes($perPage);
    }

    public function listarExpiradas(int $perPage = 15): LengthAwarePaginator
    {
        return $this->reservaRepo->findExpiradas($perPage);
    }

    public function criar(
        string $passageiroId,
        ?string $partidaId = null,
        ValorAOA $valorTotal = new ValorAOA(0),
        ?CarbonImmutable $expiraEm = null,
    ): Reserva {
        $passageiro = $this->passageiroRepo->findById($passageiroId);

        if (! $passageiro) {
            throw new DomainException("Passageiro {$passageiroId} não encontrado");
        }

        $reserva = Reserva::criar(
            passageiroId: $passageiroId,
            partidaId: $partidaId,
            valorTotal: $valorTotal,
            expiraEm: $expiraEm,
        );

        return $this->reservaRepo->create($reserva);
    }

    public function confirmar(string $reservaId, string $formaPagamento): Reserva
    {
        $reserva = $this->reservaRepo->findById($reservaId);

        if (! $reserva) {
            throw new DomainException("Reserva {$reservaId} não encontrada");
        }

        if (! $reserva->podeConfirmar()) {
            throw new DomainException("Reserva não pode ser confirmada (status: {$reserva->status})");
        }

        $confirmada = $reserva->confirmar($formaPagamento);
        $sucesso = $this->reservaRepo->update($confirmada);

        if (! $sucesso) {
            throw new DomainException("Falha ao confirmar reserva {$reservaId}");
        }

        return $this->reservaRepo->findById($reservaId) ?? $confirmada;
    }

    public function cancelar(string $reservaId): Reserva
    {
        $reserva = $this->reservaRepo->findById($reservaId);

        if (! $reserva) {
            throw new DomainException("Reserva {$reservaId} não encontrada");
        }

        if ($reserva->estaConfirmada()) {
            throw new DomainException('Reserva confirmada não pode ser cancelada, use reembolso');
        }

        $cancelada = $reserva->cancelar();
        $sucesso = $this->reservaRepo->update($cancelada);

        if (! $sucesso) {
            throw new DomainException("Falha ao cancelar reserva {$reservaId}");
        }

        return $this->reservaRepo->findById($reservaId) ?? $cancelada;
    }

    public function expirar(string $reservaId): Reserva
    {
        $reserva = $this->reservaRepo->findById($reservaId);

        if (! $reserva) {
            throw new DomainException("Reserva {$reservaId} não encontrada");
        }

        $expirada = $reserva->expirar();
        $sucesso = $this->reservaRepo->update($expirada);

        if (! $sucesso) {
            throw new DomainException("Falha ao expirar reserva {$reservaId}");
        }

        return $this->reservaRepo->findById($reservaId) ?? $expirada;
    }

    public function atribuirPartida(string $reservaId, string $partidaId): Reserva
    {
        $reserva = $this->reservaRepo->findById($reservaId);

        if (! $reserva) {
            throw new DomainException("Reserva {$reservaId} não encontrada");
        }

        if (! $reserva->estaConfirmada()) {
            throw new DomainException('Apenas reservas confirmadas podem ser atribuídas a uma partida');
        }

        $atualizada = $reserva->atribuirPartida($partidaId);
        $sucesso = $this->reservaRepo->update($atualizada);

        if (! $sucesso) {
            throw new DomainException("Falha ao atribuir partida à reserva {$reservaId}");
        }

        return $this->reservaRepo->findById($reservaId) ?? $atualizada;
    }

    public function processarExpiradas(): int
    {
        $expiradas = $this->reservaRepo->findExpiradas(1000);
        $count = 0;

        foreach ($expiradas as $reserva) {
            if ($reserva->estaPendente() && $reserva->estaExpirada()) {
                $this->expirar((string) $reserva->id);
                $count++;
            }
        }

        return $count;
    }
}
