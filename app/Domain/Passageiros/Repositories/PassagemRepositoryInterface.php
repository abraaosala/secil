<?php

declare(strict_types=1);

namespace App\Domain\Passageiros\Repositories;

use App\Domain\Passageiros\Entities\Passagem;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface PassagemRepositoryInterface
{
    public function all(int $perPage = 15, array $filters = []): LengthAwarePaginator;

    public function findById(string $id): ?Passagem;

    public function findByQrCode(string $qrCode): ?Passagem;

    public function findByReservaId(string $reservaId): ?Passagem;

    public function findByPartidaId(string $partidaId, int $perPage = 15): LengthAwarePaginator;

    public function findByPassageiroPartida(string $passageiroId, string $partidaId): ?Passagem;

    /** @return Passagem[] */
    public function findByPassageiroId(string $passageiroId): array;

    public function findByStatus(string $status, int $perPage = 15): LengthAwarePaginator;

    public function findEmbarcadasByPartida(string $partidaId): array;

    public function create(Passagem $passagem): Passagem;

    public function update(Passagem $passagem): bool;

    public function delete(string $id): bool;

    public function countByPartida(string $partidaId): int;
}
