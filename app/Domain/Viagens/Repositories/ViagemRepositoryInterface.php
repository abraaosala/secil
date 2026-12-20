<?php

declare(strict_types=1);

namespace App\Domain\Viagens\Repositories;

use App\Domain\Viagens\Entities\Viagem;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ViagemRepositoryInterface
{
    public function all(int $perPage = 15, array $filters = []): LengthAwarePaginator;

    public function findById(string $id): ?Viagem;

    public function findByCodigo(string $codigo): ?Viagem;

    /** @return Viagem[] */
    public function findByStatus(string $status): array;

    /** @return Viagem[] */
    public function findByData(CarbonImmutable $data): array;

    /** @return Viagem[] */
    public function findProximas(int $limit = 10): array;

    public function create(Viagem $viagem): Viagem;

    public function update(Viagem $viagem): bool;

    public function delete(string $id): bool;

    public function search(string $termo, int $perPage = 15): LengthAwarePaginator;

    public function count(): int;

    public function countByStatus(string $status): int;
}
