<?php

declare(strict_types=1);

namespace App\Domain\Navios\Repositories;

use App\Domain\Navios\Entities\Navio;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface NavioRepositoryInterface
{
    public function all(int $perPage = 15, array $filters = []): LengthAwarePaginator;

    public function findById(string $id): ?Navio;

    public function findByImo(string $imo): ?Navio;

    public function findAtivos(): array;

    public function findViagensByNavio(string $navioId, int $perPage = 15): LengthAwarePaginator;

    public function create(Navio $navio): Navio;

    public function update(Navio $navio): bool;

    public function delete(string $id): bool;

    public function search(string $termo, int $perPage = 15): LengthAwarePaginator;

    public function count(): int;

    public function countAtivos(): int;
}
