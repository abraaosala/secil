<?php

declare(strict_types=1);

namespace App\Domain\Passageiros\Entities;

use App\Domain\Shared\BaseEntity;
use App\Domain\Shared\Traits\HasUlid;
use App\Domain\Shared\ValueObjects\CodigoReserva;
use App\Domain\Shared\ValueObjects\ValorAOA;
use Carbon\CarbonImmutable;

/**
 * @property string|null $id
 * @property CodigoReserva $codigoReserva
 * @property string $passageiroId
 * @property string|null $partidaId
 * @property string $status
 * @property CarbonImmutable $dataReserva
 * @property ValorAOA $valorTotal
 * @property string|null $formaPagamento
 * @property CarbonImmutable|null $expiraEm
 * @property CarbonImmutable|null $createdAt
 * @property CarbonImmutable|null $updatedAt
 */
final class Reserva extends BaseEntity
{
    use HasUlid;

    public const STATUS_PENDENTE = 'pendente';

    public const STATUS_CONFIRMADA = 'confirmada';

    public const STATUS_CANCELADA = 'cancelada';

    public const STATUS_EXPIRADA = 'expirada';

    public function __construct(
        ?string $id = null,
        public readonly CodigoReserva $codigoReserva = new CodigoReserva(''),
        public readonly string $passageiroId = '',
        public readonly ?string $partidaId = null,
        public readonly string $status = self::STATUS_PENDENTE,
        public readonly CarbonImmutable $dataReserva = new CarbonImmutable,
        public readonly ValorAOA $valorTotal = new ValorAOA(0),
        public readonly ?string $formaPagamento = null,
        public readonly ?CarbonImmutable $expiraEm = null,
        ?CarbonImmutable $createdAt = null,
        ?CarbonImmutable $updatedAt = null,
    ) {
        parent::__construct($id, $createdAt, $updatedAt);
    }

    public static function criar(
        string $passageiroId,
        ?string $partidaId = null,
        ValorAOA $valorTotal = new ValorAOA(0),
        ?CarbonImmutable $expiraEm = null,
    ): self {
        return new self(
            id: null,
            codigoReserva: CodigoReserva::gerar(),
            passageiroId: $passageiroId,
            partidaId: $partidaId,
            status: self::STATUS_PENDENTE,
            dataReserva: CarbonImmutable::now(),
            valorTotal: $valorTotal,
            expiraEm: $expiraEm,
        );
    }

    public function confirmar(string $formaPagamento): self
    {
        return new self(
            id: $this->id,
            codigoReserva: $this->codigoReserva,
            passageiroId: $this->passageiroId,
            partidaId: $this->partidaId,
            status: self::STATUS_CONFIRMADA,
            dataReserva: $this->dataReserva,
            valorTotal: $this->valorTotal,
            formaPagamento: $formaPagamento,
            expiraEm: $this->expiraEm,
            createdAt: $this->createdAt,
            updatedAt: CarbonImmutable::now(),
        );
    }

    public function cancelar(): self
    {
        return new self(
            id: $this->id,
            codigoReserva: $this->codigoReserva,
            passageiroId: $this->passageiroId,
            partidaId: $this->partidaId,
            status: self::STATUS_CANCELADA,
            dataReserva: $this->dataReserva,
            valorTotal: $this->valorTotal,
            formaPagamento: $this->formaPagamento,
            expiraEm: $this->expiraEm,
            createdAt: $this->createdAt,
            updatedAt: CarbonImmutable::now(),
        );
    }

    public function expirar(): self
    {
        return new self(
            id: $this->id,
            codigoReserva: $this->codigoReserva,
            passageiroId: $this->passageiroId,
            partidaId: $this->partidaId,
            status: self::STATUS_EXPIRADA,
            dataReserva: $this->dataReserva,
            valorTotal: $this->valorTotal,
            formaPagamento: $this->formaPagamento,
            expiraEm: $this->expiraEm,
            createdAt: $this->createdAt,
            updatedAt: CarbonImmutable::now(),
        );
    }

    public function atribuirPartida(string $partidaId): self
    {
        return new self(
            id: $this->id,
            codigoReserva: $this->codigoReserva,
            passageiroId: $this->passageiroId,
            partidaId: $partidaId,
            status: $this->status,
            dataReserva: $this->dataReserva,
            valorTotal: $this->valorTotal,
            formaPagamento: $this->formaPagamento,
            expiraEm: $this->expiraEm,
            createdAt: $this->createdAt,
            updatedAt: CarbonImmutable::now(),
        );
    }

    public function estaPendente(): bool
    {
        return $this->status === self::STATUS_PENDENTE;
    }

    public function estaConfirmada(): bool
    {
        return $this->status === self::STATUS_CONFIRMADA;
    }

    public function estaExpirada(): bool
    {
        if ($this->status === self::STATUS_EXPIRADA) {
            return true;
        }
        if ($this->expiraEm && $this->expiraEm->isPast()) {
            return true;
        }

        return false;
    }

    public function podeConfirmar(): bool
    {
        return $this->estaPendente() && ! $this->estaExpirada();
    }
}
