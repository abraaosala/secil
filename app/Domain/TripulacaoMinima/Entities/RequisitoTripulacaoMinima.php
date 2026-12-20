<?php

declare(strict_types=1);

namespace App\Domain\TripulacaoMinima\Entities;

use App\Domain\Shared\BaseEntity;
use App\Domain\Shared\DomainException;
use Carbon\CarbonImmutable;

/**
 * @property string|null $id
 * @property string $navioId
 * @property string $cargo
 * @property int $quantidadeMinima
 * @property bool $obrigatorioInamar
 * @property CarbonImmutable|null $createdAt
 * @property CarbonImmutable|null $updatedAt
 */
final class RequisitoTripulacaoMinima extends BaseEntity
{
    public const CARGO_COMANDANTE = 'comandante';

    public const CARGO_IMEDIATO = 'imediato';

    public const CARGO_CHEFE_MAQUINAS = 'chefe_de_maquinas';

    public const CARGO_MARINHEIRO = 'marinheiro';

    public const CARGO_MOTORISTA = 'motorista';

    public const CARGO_COZINHEIRO = 'cozinheiro';

    public const CARGO_OUTRO = 'outro';

    public function __construct(
        ?string $id = null,
        public readonly string $navioId = '',
        public readonly string $cargo = self::CARGO_OUTRO,
        public readonly int $quantidadeMinima = 1,
        public readonly bool $obrigatorioInamar = true,
        ?CarbonImmutable $createdAt = null,
        ?CarbonImmutable $updatedAt = null,
    ) {
        parent::__construct($id, $createdAt, $updatedAt);
    }

    public static function criar(
        string $navioId,
        string $cargo,
        int $quantidadeMinima = 1,
        bool $obrigatorioInamar = true,
    ): self {
        if ($quantidadeMinima < 1) {
            throw new DomainException('Quantidade mínima deve ser pelo menos 1');
        }

        return new self(
            id: null,
            navioId: $navioId,
            cargo: $cargo,
            quantidadeMinima: $quantidadeMinima,
            obrigatorioInamar: $obrigatorioInamar,
        );
    }

    public function comQuantidade(int $quantidade): self
    {
        if ($quantidade < 1) {
            throw new DomainException('Quantidade mínima deve ser pelo menos 1');
        }

        return new self(
            id: $this->id,
            navioId: $this->navioId,
            cargo: $this->cargo,
            quantidadeMinima: $quantidade,
            obrigatorioInamar: $this->obrigatorioInamar,
            createdAt: $this->createdAt,
            updatedAt: CarbonImmutable::now(),
        );
    }
}
