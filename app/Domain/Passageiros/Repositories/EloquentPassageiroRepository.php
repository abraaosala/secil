<?php

declare(strict_types=1);

namespace App\Domain\Passageiros\Repositories;

use App\Domain\Passageiros\Entities\Passageiro;
use App\Infrastructure\Persistence\Eloquent\Passageiros\Passageiro as EloquentPassageiro;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class EloquentPassageiroRepository implements PassageiroRepositoryInterface
{
    public function all(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $query = EloquentPassageiro::query();

        if (! empty($filters['ativo'])) {
            // No ativo field on passageiros, but keeping interface consistent
        }

        return $query->orderBy('nome_completo')->paginate($perPage);
    }

    public function findById(string $id): ?Passageiro
    {
        $model = EloquentPassageiro::find($id);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByEmail(string $email): ?Passageiro
    {
        $model = EloquentPassageiro::where('email', $email)->first();

        return $model ? $this->toEntity($model) : null;
    }

    public function create(Passageiro $passageiro): Passageiro
    {
        $model = EloquentPassageiro::create([
            'nome_completo' => $passageiro->nomeCompleto,
            'data_nascimento' => $passageiro->dataNascimento?->format('Y-m-d'),
            'telefone' => $passageiro->telefone,
            'email' => $passageiro->email,
            'nacionalidade' => $passageiro->nacionalidade,
            'necessidades_especiais_json' => $passageiro->necessidadesEspeciaisJson,
        ]);

        return $this->toEntity($model->fresh());
    }

    public function update(Passageiro $passageiro): bool
    {
        $model = EloquentPassageiro::find($passageiro->id);

        if (! $model) {
            return false;
        }

        $model->update([
            'nome_completo' => $passageiro->nomeCompleto,
            'data_nascimento' => $passageiro->dataNascimento?->format('Y-m-d'),
            'telefone' => $passageiro->telefone,
            'email' => $passageiro->email,
            'nacionalidade' => $passageiro->nacionalidade,
            'necessidades_especiais_json' => $passageiro->necessidadesEspeciaisJson,
        ]);

        return true;
    }

    public function delete(string $id): bool
    {
        $model = EloquentPassageiro::find($id);

        if (! $model) {
            return false;
        }

        return $model->delete();
    }

    public function search(string $termo, int $perPage = 15): LengthAwarePaginator
    {
        return EloquentPassageiro::where(function ($query) use ($termo) {
            $query->where('nome_completo', 'LIKE', "%{$termo}%")
                ->orWhere('email', 'LIKE', "%{$termo}%")
                ->orWhere('telefone', 'LIKE', "%{$termo}%");
        })->orderBy('nome_completo')->paginate($perPage);
    }

    public function count(): int
    {
        return EloquentPassageiro::count();
    }

    private function toEntity(EloquentPassageiro $model): Passageiro
    {
        return new Passageiro(
            id: (string) $model->id,
            nomeCompleto: $model->nome_completo,
            dataNascimento: $model->data_nascimento ? CarbonImmutable::parse($model->data_nascimento) : null,
            telefone: $model->telefone,
            email: $model->email,
            nacionalidade: $model->nacionalidade,
            necessidadesEspeciaisJson: $model->necessidades_especiais_json,
            createdAt: $model->created_at ? CarbonImmutable::parse($model->created_at) : null,
            updatedAt: $model->updated_at ? CarbonImmutable::parse($model->updated_at) : null,
        );
    }
}
