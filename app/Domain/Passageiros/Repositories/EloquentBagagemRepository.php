<?php

declare(strict_types=1);

namespace App\Domain\Passageiros\Repositories;

use App\Domain\Passageiros\Entities\Bagagem;
use App\Infrastructure\Persistence\Eloquent\Passageiros\Bagagem as EloquentBagagem;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class EloquentBagagemRepository implements BagagemRepositoryInterface
{
    public function findById(string $id): ?Bagagem
    {
        $model = EloquentBagagem::find($id);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByPassagemId(string $passagemId): Collection
    {
        return EloquentBagagem::where('passagem_id', $passagemId)
            ->get()
            ->map(fn ($m) => $this->toEntity($m));
    }

    public function findByEtiquetaRfid(string $etiquetaRfid): ?Bagagem
    {
        $model = EloquentBagagem::where('etiqueta_rfid', $etiquetaRfid)->first();

        return $model ? $this->toEntity($model) : null;
    }

    public function create(Bagagem $bagagem): Bagagem
    {
        $model = EloquentBagagem::create([
            'passagem_id' => $bagagem->passagemId,
            'tipo' => $bagagem->tipo,
            'peso_kg' => $bagagem->pesoKg,
            'dimensoes' => $bagagem->dimensoes,
            'etiqueta_rfid' => $bagagem->etiquetaRfid,
            'status' => $bagagem->status,
        ]);

        return $this->toEntity($model->fresh());
    }

    public function update(Bagagem $bagagem): bool
    {
        $model = EloquentBagagem::find($bagagem->id);

        if (! $model) {
            return false;
        }

        $model->update([
            'tipo' => $bagagem->tipo,
            'peso_kg' => $bagagem->pesoKg,
            'dimensoes' => $bagagem->dimensoes,
            'etiqueta_rfid' => $bagagem->etiquetaRfid,
            'status' => $bagagem->status,
        ]);

        return true;
    }

    public function delete(string $id): bool
    {
        $model = EloquentBagagem::find($id);

        if (! $model) {
            return false;
        }

        return $model->delete();
    }

    public function findByStatus(string $status): Collection
    {
        return EloquentBagagem::where('status', $status)
            ->get()
            ->map(fn ($m) => $this->toEntity($m));
    }

    public function countByPassagem(string $passagemId): int
    {
        return EloquentBagagem::where('passagem_id', $passagemId)->count();
    }

    private function toEntity(EloquentBagagem $model): Bagagem
    {
        return new Bagagem(
            id: (string) $model->id,
            passagemId: (string) $model->passagem_id,
            tipo: $model->tipo,
            pesoKg: (float) $model->peso_kg,
            dimensoes: $model->dimensoes,
            etiquetaRfid: $model->etiqueta_rfid,
            status: $model->status,
            createdAt: $model->created_at ? CarbonImmutable::parse($model->created_at) : null,
            updatedAt: $model->updated_at ? CarbonImmutable::parse($model->updated_at) : null,
        );
    }
}
