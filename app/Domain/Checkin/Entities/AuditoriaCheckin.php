<?php

declare(strict_types=1);

namespace App\Domain\Checkin\Entities;

use App\Domain\Shared\BaseEntity;
use App\Domain\Shared\Enums\AcaoAuditoria;
use Carbon\CarbonImmutable;

final class AuditoriaCheckin extends BaseEntity
{
    public function __construct(
        ?string $id = null,
        public readonly string $passagemId = '',
        public readonly ?string $viagemId = null,
        public readonly AcaoAuditoria $acao = AcaoAuditoria::CHECKIN,
        public readonly string $origem = 'terminal',
        public readonly ?string $terminal = null,
        public readonly ?string $usuarioId = null,
        public readonly ?string $operador = null,
        public readonly ?string $statusAnterior = null,
        public readonly ?string $statusNovo = null,
        public readonly ?string $documentoId = null,
        public readonly ?string $motivo = null,
        public readonly ?string $ip = null,
        public readonly ?array $metadata = null,
        public readonly ?CarbonImmutable $ocorridoEm = null,
        ?CarbonImmutable $createdAt = null,
        ?CarbonImmutable $updatedAt = null,
    ) {
        parent::__construct($id, $createdAt, $updatedAt);
    }
}
