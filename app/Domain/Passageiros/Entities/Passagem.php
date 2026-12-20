<?php

declare(strict_types=1);

namespace App\Domain\Passageiros\Entities;

use App\Domain\Shared\BaseEntity;
use App\Domain\Shared\Enums\StatusPassagem;
use App\Domain\Shared\Traits\HasUlid;
use Carbon\CarbonImmutable;

/**
 * @property string|null $id
 * @property string $reservaId
 * @property string $passageiroId
 * @property string $partidaId
 * @property string $classe
 * @property string|null $assentoCamarote
 * @property string|null $tarifaId
 * @property StatusPassagem $status
 * @property string $qrCode
 * @property string|null $documentoUsadoId
 * @property CarbonImmutable|null $createdAt
 * @property CarbonImmutable|null $updatedAt
 */
final class Passagem extends BaseEntity
{
    use HasUlid;

    public function __construct(
        ?string $id = null,
        public readonly string $reservaId = '',
        public readonly string $passageiroId = '',
        public readonly string $partidaId = '',
        public readonly string $classe = 'economica',
        public readonly ?string $assentoCamarote = null,
        public readonly ?string $tarifaId = null,
        public readonly StatusPassagem $status = StatusPassagem::EMITIDA,
        public readonly string $qrCode = '',
        public readonly ?string $documentoUsadoId = null,
        ?CarbonImmutable $createdAt = null,
        ?CarbonImmutable $updatedAt = null,
    ) {
        parent::__construct($id, $createdAt, $updatedAt);
    }

    public static function emitir(
        string $reservaId,
        string $passageiroId,
        string $partidaId,
        string $classe = 'economica',
        ?string $assentoCamarote = null,
        ?string $tarifaId = null,
    ): self {
        return new self(
            id: null,
            reservaId: $reservaId,
            passageiroId: $passageiroId,
            partidaId: $partidaId,
            classe: $classe,
            assentoCamarote: $assentoCamarote,
            tarifaId: $tarifaId,
            status: StatusPassagem::EMITIDA,
            qrCode: self::gerarQrCode(),
        );
    }

    private static function gerarQrCode(): string
    {
        return 'PAX-'.strtoupper(bin2hex(random_bytes(8)));
    }

    public function confirmar(): self
    {
        return $this->mudarStatus(StatusPassagem::CONFIRMADA);
    }

    public function embarcar(string $documentoUsadoId): self
    {
        return new self(
            id: $this->id,
            reservaId: $this->reservaId,
            passageiroId: $this->passageiroId,
            partidaId: $this->partidaId,
            classe: $this->classe,
            assentoCamarote: $this->assentoCamarote,
            tarifaId: $this->tarifaId,
            status: StatusPassagem::EMBARCADO,
            qrCode: $this->qrCode,
            documentoUsadoId: $documentoUsadoId,
            createdAt: $this->createdAt,
            updatedAt: CarbonImmutable::now(),
        );
    }

    public function desembarcar(): self
    {
        return $this->mudarStatus(StatusPassagem::DESEMBARCADO);
    }

    public function cancelar(): self
    {
        return $this->mudarStatus(StatusPassagem::CANCELADA);
    }

    public function marcarNoShow(): self
    {
        return $this->mudarStatus(StatusPassagem::NO_SHOW);
    }

    private function mudarStatus(StatusPassagem $novoStatus): self
    {
        return new self(
            id: $this->id,
            reservaId: $this->reservaId,
            passageiroId: $this->passageiroId,
            partidaId: $this->partidaId,
            classe: $this->classe,
            assentoCamarote: $this->assentoCamarote,
            tarifaId: $this->tarifaId,
            status: $novoStatus,
            qrCode: $this->qrCode,
            documentoUsadoId: $this->documentoUsadoId,
            createdAt: $this->createdAt,
            updatedAt: CarbonImmutable::now(),
        );
    }

    public function podeFazerCheckin(): bool
    {
        return $this->status->podeFazerCheckin();
    }

    public function estaEmbarcada(): bool
    {
        return $this->status === StatusPassagem::EMBARCADO;
    }

    public function estaDesembarcada(): bool
    {
        return $this->status === StatusPassagem::DESEMBARCADO;
    }
}
