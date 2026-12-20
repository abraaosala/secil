<?php

declare(strict_types=1);

namespace App\Domain\Passageiros\Repositories;

use App\Domain\Passageiros\Entities\DocumentoPax;
use Illuminate\Support\Collection;

interface DocumentoPaxRepositoryInterface
{
    public function findById(string $id): ?DocumentoPax;

    public function findByPassageiroId(string $passageiroId): Collection;

    public function findByTipoNumero(string $tipo, string $numero): ?DocumentoPax;

    public function findByNumero(string $numero): ?DocumentoPax;

    public function create(DocumentoPax $documento): DocumentoPax;

    public function update(DocumentoPax $documento): bool;

    public function delete(string $id): bool;

    /** @return Collection<int, DocumentoPax> */
    public function findExpiring(int $dias = 30): Collection;
}
