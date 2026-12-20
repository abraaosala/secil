<?php

declare(strict_types=1);

namespace App\Domain\Portos\Repositories;

use App\Infrastructure\Persistence\Eloquent\Porto;
use Illuminate\Database\Eloquent\Collection;

interface PortoRepositoryInterface
{
    public function all(): Collection;

    public function allAtivos(): Collection;

    public function findById(int $id): ?Porto;

    public function findByCodigoUnLocode(string $codigo): ?Porto;

    public function findOrFailByCodigoUnLocode(string $codigo): Porto;

    public function create(array $data): Porto;

    public function update(int $id, array $data): bool;

    public function delete(int $id): bool;

    public function search(string $query): Collection;
}
