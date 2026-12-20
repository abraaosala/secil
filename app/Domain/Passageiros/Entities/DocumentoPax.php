<?php

declare(strict_types=1);

namespace App\Domain\Passageiros\Entities;

use App\Domain\Shared\BaseEntity;
use App\Domain\Shared\Traits\HasUlid;
use App\Domain\Shared\ValueObjects\TipoDocumentoAngola;
use Carbon\CarbonImmutable;

/**
 * @property string|null $id
 * @property string $passageiroId
 * @property TipoDocumentoAngola $tipo
 * @property string $numero
 * @property CarbonImmutable|null $dataEmissao
 * @property CarbonImmutable|null $dataValidade
 * @property string|null $orgaoEmissor
 * @property string|null $arquivoPath
 * @property bool $verificado
 * @property CarbonImmutable|null $createdAt
 * @property CarbonImmutable|null $updatedAt
 */
final class DocumentoPax extends BaseEntity
{
    use HasUlid;

    public function __construct(
        ?string $id = null,
        public readonly string $passageiroId = '',
        public readonly TipoDocumentoAngola $tipo = TipoDocumentoAngola::BI,
        public readonly string $numero = '',
        public readonly ?CarbonImmutable $dataEmissao = null,
        public readonly ?CarbonImmutable $dataValidade = null,
        public readonly ?string $orgaoEmissor = null,
        public readonly ?string $arquivoPath = null,
        public readonly bool $verificado = false,
        ?CarbonImmutable $createdAt = null,
        ?CarbonImmutable $updatedAt = null,
    ) {
        parent::__construct($id, $createdAt, $updatedAt);
    }

    public static function criar(
        string $passageiroId,
        TipoDocumentoAngola $tipo,
        string $numero,
        ?CarbonImmutable $dataEmissao = null,
        ?CarbonImmutable $dataValidade = null,
        ?string $orgaoEmissor = null,
        ?string $arquivoPath = null,
    ): self {
        return new self(
            id: null,
            passageiroId: $passageiroId,
            tipo: $tipo,
            numero: strtoupper(trim($numero)),
            dataEmissao: $dataEmissao,
            dataValidade: $dataValidade,
            orgaoEmissor: $orgaoEmissor,
            arquivoPath: $arquivoPath,
            verificado: false,
        );
    }

    public function estaVencido(): bool
    {
        if (! $this->dataValidade) {
            return false;
        }

        return $this->dataValidade->isPast();
    }

    public function estaProximoVencimento(int $dias = 30): bool
    {
        if (! $this->dataValidade) {
            return false;
        }

        return $this->dataValidade->diffInDays(CarbonImmutable::now(), true) <= $dias;
    }

    public function ehValidoParaViagem(): bool
    {
        if ($this->estaVencido()) {
            return false;
        }

        return $this->verificado;
    }

    public function validarFormato(): bool
    {
        return $this->tipo->validarNumero((string) $this->tipo, $this->numero);
    }
}
