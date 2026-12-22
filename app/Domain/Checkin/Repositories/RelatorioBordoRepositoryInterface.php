<?php

declare(strict_types=1);

namespace App\Domain\Checkin\Repositories;

use App\Domain\Checkin\Entities\RelatorioBordo;
use Illuminate\Support\Collection;

interface RelatorioBordoRepositoryInterface
{
    public function create(RelatorioBordo $relatorio): RelatorioBordo;

    public function update(RelatorioBordo $relatorio): RelatorioBordo;

    public function findById(string $id): ?RelatorioBordo;

    public function ultimoPorViagem(string $viagemId): ?RelatorioBordo;

    /** @return Collection<int, RelatorioBordo> */
    public function porViagem(string $viagemId): Collection;

    /**
     * @param  array<string, mixed>  $filtros
     * @return Collection<int, RelatorioBordo>
     */
    public function search(array $filtros = [], int $limite = 200): Collection;
}
