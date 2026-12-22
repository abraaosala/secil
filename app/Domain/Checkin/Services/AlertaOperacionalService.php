<?php

declare(strict_types=1);

namespace App\Domain\Checkin\Services;

use App\Domain\Checkin\Entities\AlertaOperacional;
use App\Domain\Checkin\Repositories\AlertaOperacionalRepositoryInterface;
use App\Domain\Shared\Enums\TipoAlertaOperacional;
use Illuminate\Support\Collection;

final class AlertaOperacionalService
{
    public function __construct(
        private readonly AlertaOperacionalRepositoryInterface $repo,
    ) {}

    public function abrir(
        TipoAlertaOperacional $tipo,
        string $titulo,
        ?string $mensagem = null,
        ?string $viagemId = null,
        ?string $passagemId = null,
        ?string $relatorioId = null,
        string $severidade = 'aviso',
    ): AlertaOperacional {
        $existente = $this->repo->findAberta($tipo, $viagemId, $passagemId, $relatorioId);

        if ($existente !== null) {
            return $existente;
        }

        return $this->repo->create(new AlertaOperacional(
            tipo: $tipo,
            severidade: $severidade,
            status: 'aberta',
            viagemId: $viagemId,
            passagemId: $passagemId,
            relatorioId: $relatorioId,
            titulo: mb_substr($titulo, 0, 180),
            mensagem: $mensagem !== null ? mb_substr($mensagem, 0, 2000) : null,
        ));
    }

    /** @return Collection<int, AlertaOperacional> */
    public function listar(array $filtros = []): Collection
    {
        return $this->repo->listar($filtros);
    }

    public function resolver(string $id, string $resolvidaPor): ?AlertaOperacional
    {
        return $this->repo->resolver($id, $resolvidaPor);
    }
}
