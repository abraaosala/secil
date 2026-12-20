<?php

declare(strict_types=1);

namespace App\Domain\Passageiros\Repositories;

use App\Domain\Passageiros\Entities\Bagagem;
use Illuminate\Support\Collection;

interface BagagemRepositoryInterface
{
    public function findById(string $id): ?Bagagem;

    public function findByPassagemId(string $passagemId): Collection;

    public function findByEtiquetaRfid(string $etiquetaRfid): ?Bagagem;

    public function create(Bagagem $bagagem): Bagagem;

    public function update(Bagagem $bagagem): bool;

    public function delete(string $id): bool;

    public function findByStatus(string $status): Collection;

    public function countByPassagem(string $passagemId): int;
}
