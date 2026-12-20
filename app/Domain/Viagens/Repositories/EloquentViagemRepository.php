<?php

declare(strict_types=1);

namespace App\Domain\Viagens\Repositories;

use App\Domain\Shared\ValueObjects\ValorAOA;
use App\Domain\Viagens\Entities\Viagem;
use App\Infrastructure\Persistence\Eloquent\Navios\Viagem as EloquentViagem;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class EloquentViagemRepository implements ViagemRepositoryInterface
{
    public function all(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $query = EloquentViagem::query()->with(['navio', 'portoOrigem', 'portoDestino']);

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['navio_id'])) {
            $query->where('navio_id', $filters['navio_id']);
        }

        if (! empty($filters['data_inicio'])) {
            $query->whereDate('data_partida', '>=', $filters['data_inicio']);
        }

        if (! empty($filters['data_fim'])) {
            $query->whereDate('data_partida', '<=', $filters['data_fim']);
        }

        return $query->orderBy('data_partida', 'desc')->paginate($perPage);
    }

    public function findById(string $id): ?Viagem
    {
        $model = EloquentViagem::with(['navio', 'portoOrigem', 'portoDestino'])->find($id);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByCodigo(string $codigo): ?Viagem
    {
        $model = EloquentViagem::with(['navio', 'portoOrigem', 'portoDestino'])
            ->where('codigo', strtoupper($codigo))
            ->first();

        return $model ? $this->toEntity($model) : null;
    }

    /** @return Viagem[] */
    public function findByStatus(string $status): array
    {
        return EloquentViagem::with(['navio', 'portoOrigem', 'portoDestino'])
            ->where('status', $status)
            ->orderBy('data_partida')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->all();
    }

    /** @return Viagem[] */
    public function findByData(CarbonImmutable $data): array
    {
        return EloquentViagem::with(['navio', 'portoOrigem', 'portoDestino'])
            ->whereDate('data_partida', $data->format('Y-m-d'))
            ->orderBy('data_partida')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->all();
    }

    /** @return Viagem[] */
    public function findProximas(int $limit = 10): array
    {
        return EloquentViagem::with(['navio', 'portoOrigem', 'portoDestino'])
            ->where('data_partida', '>=', CarbonImmutable::now())
            ->whereIn('status', [Viagem::STATUS_PROGRAMADA, Viagem::STATUS_CHECKIN_ABERTO, Viagem::STATUS_EMBARCANDO])
            ->orderBy('data_partida')
            ->limit($limit)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->all();
    }

    public function create(Viagem $viagem): Viagem
    {
        $model = EloquentViagem::create([
            'codigo' => $viagem->codigo,
            'navio_id' => $viagem->navioId,
            'porto_origem_id' => $viagem->portoOrigemId,
            'porto_destino_id' => $viagem->portoDestinoId,
            'data_partida' => $viagem->dataPartida?->format('Y-m-d H:i:s'),
            'data_chegada_prevista' => $viagem->dataChegadaPrevista?->format('Y-m-d H:i:s'),
            'data_chegada_real' => $viagem->dataChegadaReal?->format('Y-m-d H:i:s'),
            'status' => $viagem->status,
            'tarifa_economica_centavos' => $viagem->valorTarifaEconomica()->centavos,
            'tarifa_executiva_centavos' => $viagem->tarifaExecutiva?->centavos,
            'observacoes' => $viagem->observacoes,
        ]);

        return $this->toEntity($model->fresh(['navio', 'portoOrigem', 'portoDestino']));
    }

    public function update(Viagem $viagem): bool
    {
        $model = EloquentViagem::find($viagem->id);

        if (! $model) {
            return false;
        }

        $model->update([
            'codigo' => $viagem->codigo,
            'navio_id' => $viagem->navioId,
            'porto_origem_id' => $viagem->portoOrigemId,
            'porto_destino_id' => $viagem->portoDestinoId,
            'data_partida' => $viagem->dataPartida?->format('Y-m-d H:i:s'),
            'data_chegada_prevista' => $viagem->dataChegadaPrevista?->format('Y-m-d H:i:s'),
            'data_chegada_real' => $viagem->dataChegadaReal?->format('Y-m-d H:i:s'),
            'status' => $viagem->status,
            'tarifa_economica_centavos' => $viagem->valorTarifaEconomica()->centavos,
            'tarifa_executiva_centavos' => $viagem->tarifaExecutiva?->centavos,
            'observacoes' => $viagem->observacoes,
        ]);

        return true;
    }

    public function delete(string $id): bool
    {
        $model = EloquentViagem::find($id);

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

        return EloquentViagem::with(['navio', 'portoOrigem', 'portoDestino'])
            ->where(function ($query) use ($termo) {
                $query->where('codigo', 'LIKE', "%{$termo}%")
                    ->orWhereHas('navio', fn ($q) => $q->where('nome', 'LIKE', "%{$termo}%"))
                    ->orWhereHas('portoOrigem', fn ($q) => $q->where('nome', 'LIKE', "%{$termo}%"))
                    ->orWhereHas('portoDestino', fn ($q) => $q->where('nome', 'LIKE', "%{$termo}%"));
            })
            ->orderBy('data_partida', 'desc')
            ->paginate($perPage);
    }

    public function count(): int
    {
        return EloquentViagem::count();
    }

    public function countByStatus(string $status): int
    {
        return EloquentViagem::where('status', $status)->count();
    }

    private function toEntity(EloquentViagem $model): Viagem
    {
        return new Viagem(
            id: (string) $model->id,
            codigo: $model->codigo,
            navioId: (string) $model->navio_id,
            portoOrigemId: (string) $model->porto_origem_id,
            portoDestinoId: (string) $model->porto_destino_id,
            dataPartida: $model->data_partida ? CarbonImmutable::parse($model->data_partida) : null,
            dataChegadaPrevista: $model->data_chegada_prevista ? CarbonImmutable::parse($model->data_chegada_prevista) : null,
            dataChegadaReal: $model->data_chegada_real ? CarbonImmutable::parse($model->data_chegada_real) : null,
            status: $model->status,
            tarifaEconomica: ValorAOA::deCentavos((int) $model->tarifa_economica_centavos),
            tarifaExecutiva: $model->tarifa_executiva_centavos !== null ? ValorAOA::deCentavos((int) $model->tarifa_executiva_centavos) : null,
            observacoes: $model->observacoes,
            createdAt: $model->created_at ? CarbonImmutable::parse($model->created_at) : null,
            updatedAt: $model->updated_at ? CarbonImmutable::parse($model->updated_at) : null,
        );
    }
}
