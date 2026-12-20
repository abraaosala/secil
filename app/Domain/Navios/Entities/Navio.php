<?php

declare(strict_types=1);

namespace App\Domain\Navios\Entities;

use App\Domain\Shared\BaseEntity;
use App\Domain\Shared\DomainException;
use App\Domain\Shared\ValueObjects\ImoNumber;
use Carbon\CarbonImmutable;

/**
 * @property string|null $id
 * @property string $nome
 * @property string|null $imo
 * @property string $bandeira
 * @property string $tipo
 * @property int $capacidadePassageiros
 * @property int $capacidadeTripulacao
 * @property float|null $comprimentoM
 * @property float|null $larguraM
 * @property float|null $caladoM
 * @property int|null $anoConstrucao
 * @property string $status
 * @property string|null $observacoes
 * @property CarbonImmutable|null $createdAt
 * @property CarbonImmutable|null $updatedAt
 */
final class Navio extends BaseEntity
{
    public const STATUS_ATIVO = 'ativo';

    public const STATUS_MANUTENCAO = 'manutencao';

    public const STATUS_INATIVO = 'inativo';

    public const TIPO_FERRY = 'ferry';

    public const TIPO_CATAMARA = 'catamara';

    public const TIPO_CARGO = 'cargo';

    public const TIPO_OUTRO = 'outro';

    public function __construct(
        ?string $id = null,
        public readonly string $nome = '',
        public readonly ?string $imo = null,
        public readonly string $bandeira = 'Angola',
        public readonly string $tipo = self::TIPO_FERRY,
        public readonly int $capacidadePassageiros = 0,
        public readonly int $capacidadeTripulacao = 0,
        public readonly ?float $comprimentoM = null,
        public readonly ?float $larguraM = null,
        public readonly ?float $caladoM = null,
        public readonly ?int $anoConstrucao = null,
        public readonly string $status = self::STATUS_ATIVO,
        public readonly ?string $observacoes = null,
        ?CarbonImmutable $createdAt = null,
        ?CarbonImmutable $updatedAt = null,
    ) {
        parent::__construct($id, $createdAt, $updatedAt);
    }

    public static function criar(
        string $nome,
        ?string $imo = null,
        string $bandeira = 'Angola',
        string $tipo = self::TIPO_FERRY,
        int $capacidadePassageiros = 0,
        int $capacidadeTripulacao = 0,
        ?float $comprimentoM = null,
        ?float $larguraM = null,
        ?float $caladoM = null,
        ?int $anoConstrucao = null,
        string $status = self::STATUS_ATIVO,
        ?string $observacoes = null,
    ): self {
        if ($imo !== null && trim($imo) !== '') {
            new ImoNumber($imo); // Valida checksum; lança DomainException se inválido
        }

        if (! in_array($status, [self::STATUS_ATIVO, self::STATUS_MANUTENCAO, self::STATUS_INATIVO], true)) {
            throw new DomainException("Status de navio inválido: {$status}");
        }

        return new self(
            id: null,
            nome: $nome,
            imo: $imo !== null && trim($imo) !== '' ? (new ImoNumber($imo))->valor : null,
            bandeira: $bandeira,
            tipo: $tipo,
            capacidadePassageiros: $capacidadePassageiros,
            capacidadeTripulacao: $capacidadeTripulacao,
            comprimentoM: $comprimentoM,
            larguraM: $larguraM,
            caladoM: $caladoM,
            anoConstrucao: $anoConstrucao,
            status: $status,
            observacoes: $observacoes,
        );
    }

    public function estaAtivo(): bool
    {
        return $this->status === self::STATUS_ATIVO;
    }

    public function podeOperar(): bool
    {
        return $this->estaAtivo() && $this->capacidadePassageiros > 0;
    }

    public function comStatus(string $status): self
    {
        if (! in_array($status, [self::STATUS_ATIVO, self::STATUS_MANUTENCAO, self::STATUS_INATIVO], true)) {
            throw new DomainException("Status de navio inválido: {$status}");
        }

        return new self(
            id: $this->id,
            nome: $this->nome,
            imo: $this->imo,
            bandeira: $this->bandeira,
            tipo: $this->tipo,
            capacidadePassageiros: $this->capacidadePassageiros,
            capacidadeTripulacao: $this->capacidadeTripulacao,
            comprimentoM: $this->comprimentoM,
            larguraM: $this->larguraM,
            caladoM: $this->caladoM,
            anoConstrucao: $this->anoConstrucao,
            status: $status,
            observacoes: $this->observacoes,
            createdAt: $this->createdAt,
            updatedAt: CarbonImmutable::now(),
        );
    }

    public function imoFormatado(): ?string
    {
        return $this->imo ? (new ImoNumber($this->imo))->formatado() : null;
    }
}
