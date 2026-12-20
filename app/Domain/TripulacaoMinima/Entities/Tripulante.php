<?php

declare(strict_types=1);

namespace App\Domain\TripulacaoMinima\Entities;

use App\Domain\Shared\BaseEntity;
use App\Domain\Shared\DomainException;
use Carbon\CarbonImmutable;

/**
 * @property string|null $id
 * @property string $viagemId
 * @property string $navioId
 * @property string $cargo
 * @property string $nomeCompleto
 * @property string|null $numeroRegistro
 * @property string|null $documentoTipo
 * @property string|null $documentoNumero
 * @property CarbonImmutable|null $documentoValidade
 * @property bool $validadoInamar
 * @property CarbonImmutable|null $validadoEm
 * @property string|null $validadoPor
 * @property CarbonImmutable|null $createdAt
 * @property CarbonImmutable|null $updatedAt
 */
final class Tripulante extends BaseEntity
{
    public function __construct(
        ?string $id = null,
        public readonly string $viagemId = '',
        public readonly string $navioId = '',
        public readonly string $cargo = RequisitoTripulacaoMinima::CARGO_OUTRO,
        public readonly string $nomeCompleto = '',
        public readonly ?string $numeroRegistro = null,
        public readonly ?string $documentoTipo = null,
        public readonly ?string $documentoNumero = null,
        public readonly ?CarbonImmutable $documentoValidade = null,
        public readonly bool $validadoInamar = false,
        public readonly ?CarbonImmutable $validadoEm = null,
        public readonly ?string $validadoPor = null,
        ?CarbonImmutable $createdAt = null,
        ?CarbonImmutable $updatedAt = null,
    ) {
        parent::__construct($id, $createdAt, $updatedAt);
    }

    public static function criar(
        string $viagemId,
        string $navioId,
        string $cargo,
        string $nomeCompleto,
        ?string $numeroRegistro = null,
        ?string $documentoTipo = null,
        ?string $documentoNumero = null,
        ?CarbonImmutable $documentoValidade = null,
    ): self {
        if (trim($nomeCompleto) === '') {
            throw new DomainException('Nome do tripulante é obrigatório');
        }

        return new self(
            id: null,
            viagemId: $viagemId,
            navioId: $navioId,
            cargo: $cargo,
            nomeCompleto: $nomeCompleto,
            numeroRegistro: $numeroRegistro,
            documentoTipo: $documentoTipo,
            documentoNumero: $documentoNumero,
            documentoValidade: $documentoValidade,
        );
    }

    public function documentoVencido(): bool
    {
        if (! $this->documentoValidade) {
            return false;
        }

        return $this->documentoValidade->lt(CarbonImmutable::now());
    }

    public function ehValidoParaINAMAR(): bool
    {
        return ! $this->documentoVencido()
            && $this->documentoNumero !== null
            && trim($this->documentoNumero) !== '';
    }

    public function validar(string $validadoPor): self
    {
        if (! $this->ehValidoParaINAMAR()) {
            throw new DomainException('Tripulante não possui documento válido para validação INAMAR');
        }

        return new self(
            id: $this->id,
            viagemId: $this->viagemId,
            navioId: $this->navioId,
            cargo: $this->cargo,
            nomeCompleto: $this->nomeCompleto,
            numeroRegistro: $this->numeroRegistro,
            documentoTipo: $this->documentoTipo,
            documentoNumero: $this->documentoNumero,
            documentoValidade: $this->documentoValidade,
            validadoInamar: true,
            validadoEm: CarbonImmutable::now(),
            validadoPor: $validadoPor,
            createdAt: $this->createdAt,
            updatedAt: CarbonImmutable::now(),
        );
    }
}
