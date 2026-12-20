<?php

declare(strict_types=1);

namespace App\Domain\Passageiros\Repositories;

use App\Domain\Passageiros\Entities\Reserva;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ReservaRepositoryInterface
{
    public function all(int $perPage = 15, array $filters = []): LengthAwarePaginator;

    public function findById(string $id): ?Reserva;

    public function findByCodigoReserva(string $codigo): ?Reserva;

    public function findByPassageiroId(string $passageiroId, int $perPage = 15): LengthAwarePaginator;

    public function findByPartidaId(string $partidaId, int $perPage = 15): LengthAwarePaginator;

    public function findPendentes(int $perPage = 15): LengthAwarePaginator;

    public function findExpiradas(int $perPage = 15): LengthAwarePaginator;

    public function create(Reserva $reserva): Reserva;

    public function update(Reserva $reserva): bool;

    public function delete(string $id): bool;

    public function search(string $termo, int $perPage = 15): LengthAwarePaginator;
}
