<?php

declare(strict_types=1);

namespace App\Domain\Portos\Repositories;

use App\Infrastructure\Persistence\Eloquent\Porto;
use Illuminate\Database\Eloquent\Collection;

final class EloquentPortoRepository implements PortoRepositoryInterface
{
    public function all(): Collection
    {
        return Porto::query()->orderBy('nome')->get();
    }

    public function allAtivos(): Collection
    {
        return Porto::query()->ativos()->orderBy('nome')->get();
    }

    public function findById(int $id): ?Porto
    {
        return Porto::query()->find($id);
    }

    public function findByCodigoUnLocode(string $codigo): ?Porto
    {
        return Porto::query()->where('codigo_un_locode', $codigo)->first();
    }

    public function findOrFailByCodigoUnLocode(string $codigo): Porto
    {
        return Porto::query()->where('codigo_un_locode', $codigo)->firstOrFail();
    }

    public function create(array $data): Porto
    {
        return Porto::create($data);
    }

    public function update(int $id, array $data): bool
    {
        $porto = $this->findById($id);
        if (! $porto) {
            return false;
        }
        $porto->fill($data);

        return $porto->save();
    }

    public function delete(int $id): bool
    {
        $porto = $this->findById($id);
        if (! $porto) {
            return false;
        }

        return $porto->delete();
    }

    public function search(string $query): Collection
    {
        return Porto::query()
            ->where(function ($q) use ($query) {
                $q->where('nome', 'like', "%{$query}%")
                    ->orWhere('cidade', 'like', "%{$query}%")
                    ->orWhere('codigo_un_locode', 'like', "%{$query}%");
            })
            ->orderBy('nome')
            ->get();
    }
}
