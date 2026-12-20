<?php

declare(strict_types=1);

namespace App\Domain\Passageiros\Entities;

use App\Domain\Shared\BaseEntity;
use App\Domain\Shared\Traits\HasUlid;
use Carbon\CarbonImmutable;

/**
 * @property string|null $id
 * @property string $passageiroId
 * @property string $tipo
 * @property string|null $descricao
 * @property bool $assistenciaNecessaria
 * @property CarbonImmutable|null $createdAt
 * @property CarbonImmutable|null $updatedAt
 */
final class NecessidadeEspecial extends BaseEntity
{
    use HasUlid;

    public const TIPO_CADEIRA_RODAS = 'cadeira_rodas';

    public const TIPO_DEFICIENCIA_VISUAL = 'deficiencia_visual';

    public const TIPO_DEFICIENCIA_AUDITIVA = 'deficiencia_auditiva';

    public const TIPO_GESTANTE = 'gestante';

    public const TIPO_IDOSO = 'idoso';

    public const TIPO_MENOR_DESACOMPANHADO = 'menor_desacompanhado';

    public const TIPO_OUTRO = 'outro';

    public function __construct(
        ?string $id = null,
        public readonly string $passageiroId = '',
        public readonly string $tipo = self::TIPO_OUTRO,
        public readonly ?string $descricao = null,
        public readonly bool $assistenciaNecessaria = false,
        ?CarbonImmutable $createdAt = null,
        ?CarbonImmutable $updatedAt = null,
    ) {
        parent::__construct($id, $createdAt, $updatedAt);
    }

    public static function criar(
        string $passageiroId,
        string $tipo,
        ?string $descricao = null,
        bool $assistenciaNecessaria = false,
    ): self {
        return new self(
            id: null,
            passageiroId: $passageiroId,
            tipo: $tipo,
            descricao: $descricao,
            assistenciaNecessaria: $assistenciaNecessaria,
        );
    }

    public function requerAtencaoEspecial(): bool
    {
        return $this->assistenciaNecessaria || in_array($this->tipo, [
            self::TIPO_CADEIRA_RODAS,
            self::TIPO_DEFICIENCIA_VISUAL,
            self::TIPO_MENOR_DESACOMPANHADO,
        ], true);
    }
}
