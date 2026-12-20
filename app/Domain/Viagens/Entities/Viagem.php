<?php

declare(strict_types=1);

namespace App\Domain\Viagens\Entities;

use App\Domain\Shared\BaseEntity;
use App\Domain\Shared\DomainException;
use App\Domain\Shared\ValueObjects\ValorAOA;
use Carbon\CarbonImmutable;

/**
 * @property string|null $id
 * @property string $codigo
 * @property string $navioId
 * @property string $portoOrigemId
 * @property string $portoDestinoId
 * @property CarbonImmutable|null $dataPartida
 * @property CarbonImmutable|null $dataChegadaPrevista
 * @property CarbonImmutable|null $dataChegadaReal
 * @property string $status
 * @property ValorAOA|null $tarifaEconomica
 * @property ValorAOA|null $tarifaExecutiva
 * @property string|null $observacoes
 * @property CarbonImmutable|null $createdAt
 * @property CarbonImmutable|null $updatedAt
 */
final class Viagem extends BaseEntity
{
    public const STATUS_PROGRAMADA = 'programada';

    public const STATUS_CHECKIN_ABERTO = 'checkin_aberto';

    public const STATUS_EMBARCANDO = 'embarcando';

    public const STATUS_PARTIDA = 'partida';

    public const STATUS_EM_TRANSITO = 'em_transito';

    public const STATUS_CHEGADA = 'chegada';

    public const STATUS_CANCELADA = 'cancelada';

    public const STATUS_CONCLUIDA = 'concluida';

    public function __construct(
        ?string $id = null,
        public readonly string $codigo = '',
        public readonly string $navioId = '',
        public readonly string $portoOrigemId = '',
        public readonly string $portoDestinoId = '',
        public readonly ?CarbonImmutable $dataPartida = null,
        public readonly ?CarbonImmutable $dataChegadaPrevista = null,
        public readonly ?CarbonImmutable $dataChegadaReal = null,
        public readonly string $status = self::STATUS_PROGRAMADA,
        public readonly ?ValorAOA $tarifaEconomica = null,
        public readonly ?ValorAOA $tarifaExecutiva = null,
        public readonly ?string $observacoes = null,
        ?CarbonImmutable $createdAt = null,
        ?CarbonImmutable $updatedAt = null,
    ) {
        parent::__construct($id, $createdAt, $updatedAt);
    }

    public static function criar(
        string $codigo,
        string $navioId,
        string $portoOrigemId,
        string $portoDestinoId,
        CarbonImmutable $dataPartida,
        ?CarbonImmutable $dataChegadaPrevista,
        ValorAOA $tarifaEconomica,
        ?ValorAOA $tarifaExecutiva = null,
        ?string $observacoes = null,
    ): self {
        return new self(
            id: null,
            codigo: strtoupper(trim($codigo)),
            navioId: $navioId,
            portoOrigemId: $portoOrigemId,
            portoDestinoId: $portoDestinoId,
            dataPartida: $dataPartida,
            dataChegadaPrevista: $dataChegadaPrevista,
            dataChegadaReal: null,
            status: self::STATUS_PROGRAMADA,
            tarifaEconomica: $tarifaEconomica,
            tarifaExecutiva: $tarifaExecutiva,
            observacoes: $observacoes,
        );
    }

    public function valorTarifaEconomica(): ValorAOA
    {
        return $this->tarifaEconomica ?? ValorAOA::zero();
    }

    public function podeIniciarCheckin(): bool
    {
        return in_array($this->status, [self::STATUS_PROGRAMADA], true);
    }

    public function podeIniciarEmbarque(): bool
    {
        return in_array($this->status, [self::STATUS_CHECKIN_ABERTO, self::STATUS_EMBARCANDO], true);
    }

    public function podePartir(): bool
    {
        return in_array($this->status, [self::STATUS_EMBARCANDO], true);
    }

    public function podeFinalizar(): bool
    {
        return in_array($this->status, [self::STATUS_EM_TRANSITO, self::STATUS_CHEGADA], true);
    }

    private function comStatus(string $status, ?CarbonImmutable $dataChegadaReal = null): self
    {
        return new self(
            id: $this->id,
            codigo: $this->codigo,
            navioId: $this->navioId,
            portoOrigemId: $this->portoOrigemId,
            portoDestinoId: $this->portoDestinoId,
            dataPartida: $this->dataPartida,
            dataChegadaPrevista: $this->dataChegadaPrevista,
            dataChegadaReal: $dataChegadaReal ?? $this->dataChegadaReal,
            status: $status,
            tarifaEconomica: $this->tarifaEconomica,
            tarifaExecutiva: $this->tarifaExecutiva,
            observacoes: $this->observacoes,
            createdAt: $this->createdAt,
            updatedAt: CarbonImmutable::now(),
        );
    }

    public function abrirCheckin(): self
    {
        if (! $this->podeIniciarCheckin()) {
            throw new DomainException("Viagem não pode abrir check-in (status: {$this->status})");
        }

        return $this->comStatus(self::STATUS_CHECKIN_ABERTO);
    }

    public function iniciarEmbarque(): self
    {
        if (! $this->podeIniciarEmbarque()) {
            throw new DomainException("Viagem não pode iniciar embarque (status: {$this->status})");
        }

        return $this->comStatus(self::STATUS_EMBARCANDO);
    }

    public function partir(): self
    {
        if (! $this->podePartir()) {
            throw new DomainException("Viagem não pode partir (status: {$this->status})");
        }

        return $this->comStatus(self::STATUS_PARTIDA);
    }

    public function emTransito(): self
    {
        return $this->comStatus(self::STATUS_EM_TRANSITO);
    }

    public function chegar(?CarbonImmutable $dataChegadaReal = null): self
    {
        if (! $this->podeFinalizar()) {
            throw new DomainException("Viagem não pode chegar (status: {$this->status})");
        }

        return $this->comStatus(self::STATUS_CHEGADA, $dataChegadaReal ?? CarbonImmutable::now());
    }

    public function concluir(): self
    {
        return $this->comStatus(self::STATUS_CONCLUIDA);
    }

    public function cancelar(): self
    {
        if ($this->status === self::STATUS_CANCELADA) {
            throw new DomainException('Viagem já está cancelada');
        }

        if (in_array($this->status, [self::STATUS_CHEGADA, self::STATUS_CONCLUIDA], true)) {
            throw new DomainException('Viagem já finalizada não pode ser cancelada');
        }

        return $this->comStatus(self::STATUS_CANCELADA);
    }

    public function isFinalizada(): bool
    {
        return in_array($this->status, [self::STATUS_CHEGADA, self::STATUS_CONCLUIDA, self::STATUS_CANCELADA], true);
    }

    public function isEmAndamento(): bool
    {
        return in_array($this->status, [self::STATUS_EMBARCANDO, self::STATUS_PARTIDA, self::STATUS_EM_TRANSITO], true);
    }
}
