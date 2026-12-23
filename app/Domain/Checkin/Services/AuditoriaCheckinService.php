<?php

declare(strict_types=1);

namespace App\Domain\Checkin\Services;

use App\Domain\Checkin\Entities\AuditoriaCheckin;
use App\Domain\Checkin\Repositories\AuditoriaCheckinRepositoryInterface;
use App\Domain\Checkin\ValueObjects\CheckinContexto;
use App\Domain\Shared\Enums\AcaoAuditoria;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class AuditoriaCheckinService
{
    public function __construct(
        private readonly AuditoriaCheckinRepositoryInterface $repo,
    ) {}

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function registrar(
        string $passagemId,
        AcaoAuditoria $acao,
        CheckinContexto $contexto,
        ?string $viagemId = null,
        ?string $statusAnterior = null,
        ?string $statusNovo = null,
        ?string $documentoId = null,
        ?string $motivo = null,
        array $metadata = [],
    ): AuditoriaCheckin {
        return $this->repo->create(new AuditoriaCheckin(
            passagemId: $passagemId,
            viagemId: $viagemId,
            acao: $acao,
            origem: $contexto->origem,
            terminal: $contexto->terminal,
            usuarioId: $contexto->usuarioId,
            operador: $contexto->operador,
            statusAnterior: $statusAnterior,
            statusNovo: $statusNovo,
            documentoId: $documentoId,
            motivo: mb_substr($motivo ?? $contexto->motivo ?? '', 0, 255) ?: null,
            ip: $contexto->ip,
            metadata: $metadata !== [] ? $metadata : null,
            ocorridoEm: new CarbonImmutable,
        ));
    }

    /** @return Collection<int, AuditoriaCheckin> */
    public function porPassagem(string $passagemId, int $limite = 100): Collection
    {
        return $this->repo->findByPassagem($passagemId, $limite);
    }

    /** @return Collection<int, AuditoriaCheckin> */
    public function porViagem(string $viagemId, int $limite = 200): Collection
    {
        return $this->repo->findByViagem($viagemId, $limite);
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return Collection<int, AuditoriaCheckin>
     */
    public function listar(array $filtros = []): Collection
    {
        return $this->repo->search($filtros);
    }
}
