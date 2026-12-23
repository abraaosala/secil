<?php

declare(strict_types=1);

namespace App\Domain\Checkin\Repositories;

use App\Domain\Checkin\Entities\AlertaOperacional;
use App\Domain\Shared\Enums\TipoAlertaOperacional;
use Illuminate\Support\Collection;

interface AlertaOperacionalRepositoryInterface
{
    public function create(AlertaOperacional $alerta): AlertaOperacional;

    public function findAberta(
        TipoAlertaOperacional $tipo,
        ?string $viagemId = null,
        ?string $passagemId = null,
        ?string $relatorioId = null,
    ): ?AlertaOperacional;

    public function findById(string $id): ?AlertaOperacional;

    /** @return Collection<int, AlertaOperacional> */
    public function listar(array $filtros = [], int $limite = 200): Collection;

    public function resolver(string $id, string $resolvidaPor): ?AlertaOperacional;
}
