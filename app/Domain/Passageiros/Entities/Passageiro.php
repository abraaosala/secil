<?php

declare(strict_types=1);

namespace App\Domain\Passageiros\Entities;

use App\Domain\Shared\BaseEntity;
use App\Domain\Shared\Traits\HasUlid;
use App\Domain\Shared\ValueObjects\TipoDocumentoAngola;
use Carbon\CarbonImmutable;

/**
 * @property string|null $id
 * @property string $nomeCompleto
 * @property CarbonImmutable|null $dataNascimento
 * @property string|null $telefone
 * @property string|null $email
 * @property string $nacionalidade
 * @property array|null $necessidadesEspeciaisJson
 * @property CarbonImmutable|null $createdAt
 * @property CarbonImmutable|null $updatedAt
 */
final class Passageiro extends BaseEntity
{
    use HasUlid;

    public function __construct(
        ?string $id = null,
        public readonly string $nomeCompleto = '',
        public readonly ?CarbonImmutable $dataNascimento = null,
        public readonly ?string $telefone = null,
        public readonly ?string $email = null,
        public readonly string $nacionalidade = 'Angolana',
        public readonly ?array $necessidadesEspeciaisJson = null,
        ?CarbonImmutable $createdAt = null,
        ?CarbonImmutable $updatedAt = null,
    ) {
        parent::__construct($id, $createdAt, $updatedAt);
    }

    public static function criar(
        string $nomeCompleto,
        ?CarbonImmutable $dataNascimento = null,
        ?string $telefone = null,
        ?string $email = null,
        string $nacionalidade = 'Angolana',
        ?array $necessidadesEspeciais = null,
    ): self {
        return new self(
            id: null,
            nomeCompleto: $nomeCompleto,
            dataNascimento: $dataNascimento,
            telefone: $telefone,
            email: $email,
            nacionalidade: $nacionalidade,
            necessidadesEspeciaisJson: $necessidadesEspeciais,
        );
    }

    public function getIdade(): ?int
    {
        if (! $this->dataNascimento) {
            return null;
        }

        return (int) $this->dataNascimento->diffInYears(CarbonImmutable::now());
    }

    public function temNecessidadesEspeciais(): bool
    {
        return ! empty($this->necessidadesEspeciaisJson);
    }

    public function getNecessidadesEspeciais(): array
    {
        return $this->necessidadesEspeciaisJson ?? [];
    }

    public function validarDocumento(TipoDocumentoAngola $tipo, string $numero): bool
    {
        return TipoDocumentoAngola::validarNumero((string) $tipo, $numero);
    }
}
