<?php

declare(strict_types=1);

namespace App\Domain\Navios\Repositories;

use App\Domain\Navios\Entities\Navio;
use App\Infrastructure\Persistence\Eloquent\Navios\Navio as EloquentNavio;
use App\Infrastructure\Persistence\Eloquent\Navios\Viagem;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class EloquentNavioRepository implements NavioRepositoryInterface
{
    public function all(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $query = EloquentNavio::query();

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['tipo'])) {
            $query->where('tipo', $filters['tipo']);
        }

        if (! empty($filters['ativo'])) {
            $query->where('status', Navio::STATUS_ATIVO);
        }

        return $query->orderBy('nome')->paginate($perPage);
    }

    public function findById(string $id): ?Navio
    {
        $model = EloquentNavio::find($id);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByImo(string $imo): ?Navio
    {
        $model = EloquentNavio::where('imo', $imo)->first();

        return $model ? $this->toEntity($model) : null;
    }

    public function findAtivos(): array
    {
        return EloquentNavio::where('status', Navio::STATUS_ATIVO)
            ->orderBy('nome')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->all();
    }

    public function create(Navio $navio): Navio
    {
        $model = EloquentNavio::create([
            'nome' => $navio->nome,
            'imo' => $navio->imo,
            'bandeira' => $navio->bandeira,
            'tipo' => $navio->tipo,
            'capacidade_passageiros' => $navio->capacidadePassageiros,
            'capacidade_tripulacao' => $navio->capacidadeTripulacao,
            'comprimento_m' => $navio->comprimentoM,
            'largura_m' => $navio->larguraM,
            'calado_m' => $navio->caladoM,
            'ano_construcao' => $navio->anoConstrucao,
            'status' => $navio->status,
            'observacoes' => $navio->observacoes,
        ]);

        return $this->toEntity($model->fresh());
    }

    public function update(Navio $navio): bool
    {
        $model = EloquentNavio::find($navio->id);

        if (! $model) {
            return false;
        }

        $model->update([
            'nome' => $navio->nome,
            'imo' => $navio->imo,
            'bandeira' => $navio->bandeira,
            'tipo' => $navio->tipo,
            'capacidade_passageiros' => $navio->capacidadePassageiros,
            'capacidade_tripulacao' => $navio->capacidadeTripulacao,
            'comprimento_m' => $navio->comprimentoM,
            'largura_m' => $navio->larguraM,
            'calado_m' => $navio->caladoM,
            'ano_construcao' => $navio->anoConstrucao,
            'status' => $navio->status,
            'observacoes' => $navio->observacoes,
        ]);

        return true;
    }

    public function delete(string $id): bool
    {
        $model = EloquentNavio::find($id);

        if (! $model) {
            return false;
        }

        return $model->delete();
    }

    public function search(string $termo, int $perPage = 15): LengthAwarePaginator
    {
        if (empty(trim($termo))) {
            return $this->all($perPage);
        }

        return EloquentNavio::where(function ($query) use ($termo) {
            $query->where('nome', 'LIKE', "%{$termo}%")
                ->orWhere('imo', 'LIKE', "%{$termo}%")
                ->orWhere('tipo', 'LIKE', "%{$termo}%");
        })->orderBy('nome')->paginate($perPage);
    }

    public function count(): int
    {
        return EloquentNavio::count();
    }

    public function countAtivos(): int
    {
        return EloquentNavio::where('status', Navio::STATUS_ATIVO)->count();
    }

    public function findViagensByNavio(string $navioId, int $perPage = 15): LengthAwarePaginator
    {
        return Viagem::where('navio_id', $navioId)
            ->with(['portoOrigem', 'portoDestino'])
            ->orderBy('data_partida', 'desc')
            ->paginate($perPage);
    }

    private function toEntity(EloquentNavio $model): Navio
    {
        return new Navio(
            id: (string) $model->id,
            nome: $model->nome,
            imo: $model->imo,
            bandeira: $model->bandeira,
            tipo: $model->tipo,
            capacidadePassageiros: (int) $model->capacidade_passageiros,
            capacidadeTripulacao: (int) $model->capacidade_tripulacao,
            comprimentoM: $model->comprimento_m !== null ? (float) $model->comprimento_m : null,
            larguraM: $model->largura_m !== null ? (float) $model->largura_m : null,
            caladoM: $model->calado_m !== null ? (float) $model->calado_m : null,
            anoConstrucao: $model->ano_construcao !== null ? (int) $model->ano_construcao : null,
            status: $model->status,
            observacoes: $model->observacoes,
            createdAt: $model->created_at ? CarbonImmutable::parse($model->created_at) : null,
            updatedAt: $model->updated_at ? CarbonImmutable::parse($model->updated_at) : null,
        );
    }
}
