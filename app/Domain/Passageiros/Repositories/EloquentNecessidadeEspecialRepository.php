<?php

declare(strict_types=1);

namespace App\Domain\Passageiros\Repositories;

use App\Domain\Passageiros\Entities\NecessidadeEspecial;
use App\Infrastructure\Persistence\Eloquent\Passageiros\NecessidadeEspecial as EloquentNecessidadeEspecial;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class EloquentNecessidadeEspecialRepository implements NecessidadeEspecialRepositoryInterface
{
    public function findById(string $id): ?NecessidadeEspecial
    {
        $model = EloquentNecessidadeEspecial::find($id);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByPassageiroId(string $passageiroId): Collection
    {
        return EloquentNecessidadeEspecial::where('passageiro_id', $passageiroId)
            ->get()
            ->map(fn ($m) => $this->toEntity($m));
    }

    public function findByTipo(string $tipo): Collection
    {
        return EloquentNecessidadeEspecial::where('tipo', $tipo)
            ->get()
            ->map(fn ($m) => $this->toEntity($m));
    }

    public function create(NecessidadeEspecial $necessidade): NecessidadeEspecial
    {
        $model = EloquentNecessidadeEspecial::create([
            'passageiro_id' => $necessidade->passageiroId,
            'tipo' => $necessidade->tipo,
            'descricao' => $necessidade->descricao,
            'assistencia_necessaria' => $necessidade->assistenciaNecessaria,
        ]);

        return $this->toEntity($model->fresh());
    }

    public function update(NecessidadeEspecial $necessidade): bool
    {
        $model = EloquentNecessidadeEspecial::find($necessidade->id);

        if (! $model) {
            return false;
        }

        $model->update([
            'passageiro_id' => $necessidade->passageiroId,
            'tipo' => $necessidade->tipo,
            'descricao' => $necessidade->descricao,
            'assistencia_necessaria' => $necessidade->assistenciaNecessaria,
        ]);

        return true;
    }

    public function delete(string $id): bool
    {
        $model = EloquentNecessidadeEspecial::find($id);

        if (! $model) {
            return false;
        }

        return $model->delete();
    }

    public function deleteByPassageiroId(string $passageiroId): bool
    {
        return (bool) EloquentNecessidadeEspecial::where('passageiro_id', $passageiroId)->delete();
    }

    public function findRequerAtencao(string $passageiroId): Collection
    {
        return EloquentNecessidadeEspecial::where('passageiro_id', $passageiroId)
            ->where(function ($q) {
                $q->where('assistencia_necessaria', true)
                    ->orWhereIn('tipo', [
                        NecessidadeEspecial::TIPO_CADEIRA_RODAS,
                        NecessidadeEspecial::TIPO_DEFICIENCIA_VISUAL,
                        NecessidadeEspecial::TIPO_MENOR_DESACOMPANHADO,
                    ]);
            })
            ->get()
            ->map(fn ($m) => $this->toEntity($m));
    }

    private function toEntity(EloquentNecessidadeEspecial $model): NecessidadeEspecial
    {
        return new NecessidadeEspecial(
            id: (string) $model->id,
            passageiroId: (string) $model->passageiro_id,
            tipo: $model->tipo,
            descricao: $model->descricao,
            assistenciaNecessaria: (bool) $model->assistencia_necessaria,
            createdAt: $model->created_at ? CarbonImmutable::parse($model->created_at) : null,
            updatedAt: $model->updated_at ? CarbonImmutable::parse($model->updated_at) : null,
        );
    }
}
