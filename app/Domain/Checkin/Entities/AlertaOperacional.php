<?php

declare(strict_types=1);

namespace App\Domain\Checkin\Entities;

use App\Domain\Shared\BaseEntity;
use App\Domain\Shared\Enums\TipoAlertaOperacional;
use Carbon\CarbonImmutable;

final class AlertaOperacional extends BaseEntity
{
    public function __construct(
        ?string $id = null,
        public readonly TipoAlertaOperacional $tipo = TipoAlertaOperacional::RELATORIO_PENDENTE,
        public readonly string $severidade = 'aviso',
        public readonly string $status = 'aberta',
        public readonly ?string $viagemId = null,
        public readonly ?string $passagemId = null,
        public readonly ?string $relatorioId = null,
        public readonly string $titulo = '',
        public readonly ?string $mensagem = null,
        public readonly ?CarbonImmutable $resolvidaEm = null,
        public readonly ?string $resolvidaPor = null,
        ?CarbonImmutable $createdAt = null,
        ?CarbonImmutable $updatedAt = null,
    ) {
        parent::__construct($id, $createdAt, $updatedAt);
    }

    public function estaAberta(): bool
    {
        return $this->status === 'aberta';
    }
}
