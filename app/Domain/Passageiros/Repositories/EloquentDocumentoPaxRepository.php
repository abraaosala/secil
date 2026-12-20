<?php

declare(strict_types=1);

namespace App\Domain\Passageiros\Repositories;

use App\Domain\Passageiros\Entities\DocumentoPax;
use App\Domain\Shared\ValueObjects\TipoDocumentoAngola;
use App\Infrastructure\Persistence\Eloquent\Passageiros\DocumentoPax as EloquentDocumentoPax;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class EloquentDocumentoPaxRepository implements DocumentoPaxRepositoryInterface
{
    public function findById(string $id): ?DocumentoPax
    {
        $model = EloquentDocumentoPax::find($id);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByPassageiroId(string $passageiroId): Collection
    {
        return EloquentDocumentoPax::where('passageiro_id', $passageiroId)
            ->get()
            ->map(fn ($m) => $this->toEntity($m));
    }

    public function findByTipoNumero(string $tipo, string $numero): ?DocumentoPax
    {
        $model = EloquentDocumentoPax::where('tipo', $tipo)
            ->where('numero', strtoupper(trim($numero)))
            ->first();

        return $model ? $this->toEntity($model) : null;
    }

    public function findByNumero(string $numero): ?DocumentoPax
    {
        $model = EloquentDocumentoPax::where('numero', strtoupper(trim($numero)))->first();

        return $model ? $this->toEntity($model) : null;
    }

    public function create(DocumentoPax $documento): DocumentoPax
    {
        $model = EloquentDocumentoPax::create([
            'passageiro_id' => $documento->passageiroId,
            'tipo' => (string) $documento->tipo,
            'numero' => $documento->numero,
            'data_emissao' => $documento->dataEmissao?->format('Y-m-d'),
            'data_validade' => $documento->dataValidade?->format('Y-m-d'),
            'orgao_emissor' => $documento->orgaoEmissor,
            'arquivo_path' => $documento->arquivoPath,
            'verificado' => $documento->verificado,
        ]);

        return $this->toEntity($model->fresh());
    }

    public function update(DocumentoPax $documento): bool
    {
        $model = EloquentDocumentoPax::find($documento->id);

        if (! $model) {
            return false;
        }

        $model->update([
            'passageiro_id' => $documento->passageiroId,
            'tipo' => (string) $documento->tipo,
            'numero' => $documento->numero,
            'data_emissao' => $documento->dataEmissao?->format('Y-m-d'),
            'data_validade' => $documento->dataValidade?->format('Y-m-d'),
            'orgao_emissor' => $documento->orgaoEmissor,
            'arquivo_path' => $documento->arquivoPath,
            'verificado' => $documento->verificado,
        ]);

        return true;
    }

    public function delete(string $id): bool
    {
        $model = EloquentDocumentoPax::find($id);

        if (! $model) {
            return false;
        }

        return $model->delete();
    }

    /** @return Collection<int, DocumentoPax> */
    public function findExpiring(int $dias = 30): Collection
    {
        $limite = CarbonImmutable::now()->addDays($dias);

        return EloquentDocumentoPax::whereNotNull('data_validade')
            ->where('data_validade', '<=', $limite->format('Y-m-d'))
            ->where('verificado', true)
            ->get()
            ->map(fn ($m) => $this->toEntity($m));
    }

    private function toEntity(EloquentDocumentoPax $model): DocumentoPax
    {
        return new DocumentoPax(
            id: (string) $model->id,
            passageiroId: (string) $model->passageiro_id,
            tipo: match (strtolower((string) $model->tipo)) {
                'bi' => TipoDocumentoAngola::bi(),
                'passaporte' => TipoDocumentoAngola::passaporte(),
                'nif' => TipoDocumentoAngola::nif(),
                'carta_conducao' => TipoDocumentoAngola::cartaConducao(),
                default => TipoDocumentoAngola::bi(),
            },
            numero: $model->numero,
            dataEmissao: $model->data_emissao ? CarbonImmutable::parse($model->data_emissao) : null,
            dataValidade: $model->data_validade ? CarbonImmutable::parse($model->data_validade) : null,
            orgaoEmissor: $model->orgao_emissor,
            arquivoPath: $model->arquivo_path,
            verificado: (bool) $model->verificado,
            createdAt: $model->created_at ? CarbonImmutable::parse($model->created_at) : null,
            updatedAt: $model->updated_at ? CarbonImmutable::parse($model->updated_at) : null,
        );
    }
}
