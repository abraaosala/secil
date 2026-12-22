<?php

declare(strict_types=1);

namespace App\Domain\Checkin\Repositories;

use App\Domain\Checkin\Entities\AuditoriaCheckin;
use Illuminate\Support\Collection;

interface AuditoriaCheckinRepositoryInterface
{
    public function create(AuditoriaCheckin $auditoria): AuditoriaCheckin;

    /** @return Collection<int, AuditoriaCheckin> */
    public function findByPassagem(string $passagemId, int $limite = 100): Collection;

    /** @return Collection<int, AuditoriaCheckin> */
    public function findByViagem(string $viagemId, int $limite = 200): Collection;

    /**
     * @param  array<string, mixed>  $filtros
     * @return Collection<int, AuditoriaCheckin>
     */
    public function search(array $filtros = [], int $limite = 200): Collection;
}
