<?php

declare(strict_types=1);

namespace App\Domain\Passageiros\Repositories;

use App\Domain\Passageiros\Entities\NecessidadeEspecial;
use Illuminate\Support\Collection;

interface NecessidadeEspecialRepositoryInterface
{
    public function findById(string $id): ?NecessidadeEspecial;

    public function findByPassageiroId(string $passageiroId): Collection;

    public function findByTipo(string $tipo): Collection;

    public function create(NecessidadeEspecial $necessidade): NecessidadeEspecial;

    public function update(NecessidadeEspecial $necessidade): bool;

    public function delete(string $id): bool;

    public function deleteByPassageiroId(string $passageiroId): bool;

    public function findRequerAtencao(string $passageiroId): Collection;
}
