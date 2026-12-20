<?php

declare(strict_types=1);

namespace App\Domain\Passageiros\Repositories;

use App\Domain\Passageiros\Entities\Passageiro;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface PassageiroRepositoryInterface
{
    public function all(int $perPage = 15, array $filters = []): LengthAwarePaginator;

    public function findById(string $id): ?Passageiro;

    public function findByEmail(string $email): ?Passageiro;

    public function create(Passageiro $passageiro): Passageiro;

    public function update(Passageiro $passageiro): bool;

    public function delete(string $id): bool;

    public function search(string $termo, int $perPage = 15): LengthAwarePaginator;

    public function count(): int;
}
