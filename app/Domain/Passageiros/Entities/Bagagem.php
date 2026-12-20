<?php

declare(strict_types=1);

namespace App\Domain\Passageiros\Entities;

use App\Domain\Shared\BaseEntity;
use App\Domain\Shared\Traits\HasUlid;
use App\Domain\Shared\ValueObjects\ValorAOA;
use Carbon\CarbonImmutable;

/**
 * @property string|null $id
 * @property string $passagemId
 * @property string $tipo
 * @property float $pesoKg
 * @property string|null $dimensoes
 * @property string|null $etiquetaRfid
 * @property string $status
 * @property CarbonImmutable|null $createdAt
 * @property CarbonImmutable|null $updatedAt
 */
final class Bagagem extends BaseEntity
{
    use HasUlid;

    public const TIPO_MALA = 'mala';

    public const TIPO_MOCHILA = 'mochila';

    public const TIPO_CAIXA = 'caixa';

    public const TIPO_OUTRO = 'outro';

    public const STATUS_REGISTRADA = 'registrada';

    public const STATUS_EMBARCADA = 'embarcada';

    public const STATUS_DESEMBARCADA = 'desembarcada';

    public const STATUS_ENTREGUE = 'entregue';

    public const STATUS_EXTRAVIADA = 'extraviada';

    public const LIMITE_ECONOMICA_KG = 20.0;

    public const LIMITE_EXECUTIVA_KG = 30.0;

    public function __construct(
        ?string $id = null,
        public readonly string $passagemId = '',
        public readonly string $tipo = self::TIPO_MALA,
        public readonly float $pesoKg = 0.0,
        public readonly ?string $dimensoes = null,
        public readonly ?string $etiquetaRfid = null,
        public readonly string $status = self::STATUS_REGISTRADA,
        ?CarbonImmutable $createdAt = null,
        ?CarbonImmutable $updatedAt = null,
    ) {
        parent::__construct($id, $createdAt, $updatedAt);
    }

    public static function registrar(
        string $passagemId,
        string $tipo = self::TIPO_MALA,
        float $pesoKg = 0.0,
        ?string $dimensoes = null,
        ?string $etiquetaRfid = null,
    ): self {
        return new self(
            id: null,
            passagemId: $passagemId,
            tipo: $tipo,
            pesoKg: $pesoKg,
            dimensoes: $dimensoes,
            etiquetaRfid: $etiquetaRfid,
            status: self::STATUS_REGISTRADA,
        );
    }

    public function embarcar(): self
    {
        return new self(
            id: $this->id,
            passagemId: $this->passagemId,
            tipo: $this->tipo,
            pesoKg: $this->pesoKg,
            dimensoes: $this->dimensoes,
            etiquetaRfid: $this->etiquetaRfid,
            status: self::STATUS_EMBARCADA,
            createdAt: $this->createdAt,
            updatedAt: CarbonImmutable::now(),
        );
    }

    public function desembarcar(): self
    {
        return new self(
            id: $this->id,
            passagemId: $this->passagemId,
            tipo: $this->tipo,
            pesoKg: $this->pesoKg,
            dimensoes: $this->dimensoes,
            etiquetaRfid: $this->etiquetaRfid,
            status: self::STATUS_DESEMBARCADA,
            createdAt: $this->createdAt,
            updatedAt: CarbonImmutable::now(),
        );
    }

    public function entregar(): self
    {
        return new self(
            id: $this->id,
            passagemId: $this->passagemId,
            tipo: $this->tipo,
            pesoKg: $this->pesoKg,
            dimensoes: $this->dimensoes,
            etiquetaRfid: $this->etiquetaRfid,
            status: self::STATUS_ENTREGUE,
            createdAt: $this->createdAt,
            updatedAt: CarbonImmutable::now(),
        );
    }

    public function extraviar(): self
    {
        return new self(
            id: $this->id,
            passagemId: $this->passagemId,
            tipo: $this->tipo,
            pesoKg: $this->pesoKg,
            dimensoes: $this->dimensoes,
            etiquetaRfid: $this->etiquetaRfid,
            status: self::STATUS_EXTRAVIADA,
            createdAt: $this->createdAt,
            updatedAt: CarbonImmutable::now(),
        );
    }

    public function calcularExcesso(string $classePassagem): float
    {
        $limite = $classePassagem === 'executiva' ? self::LIMITE_EXECUTIVA_KG : self::LIMITE_ECONOMICA_KG;
        $excesso = $this->pesoKg - $limite;

        return max(0, $excesso);
    }

    public function temExcesso(string $classePassagem): bool
    {
        return $this->calcularExcesso($classePassagem) > 0;
    }

    public function calcularTaxaExcesso(string $classePassagem, ValorAOA $valorPorKg): ValorAOA
    {
        $excesso = $this->calcularExcesso($classePassagem);
        if ($excesso <= 0) {
            return ValorAOA::zero();
        }

        return $valorPorKg->multiplicar((int) ceil($excesso));
    }
}
