<?php

declare(strict_types=1);

namespace App\Domain\Passageiros\Repositories;

use App\Domain\Passageiros\Entities\Passagem;
use App\Domain\Shared\Enums\StatusPassagem;
use App\Infrastructure\Persistence\Eloquent\Passageiros\Passagem as EloquentPassagem;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class EloquentPassagemRepository implements PassagemRepositoryInterface
{
    public function all(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $query = EloquentPassagem::query();

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['classe'])) {
            $query->where('classe', $filters['classe']);
        }

        if (! empty($filters['partida_id'])) {
            $query->where('partida_id', $filters['partida_id']);
        }

        return $query->orderByDesc('created_at')->paginate($perPage);
    }

    public function findById(string $id): ?Passagem
    {
        $model = EloquentPassagem::find($id);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByQrCode(string $qrCode): ?Passagem
    {
        $model = EloquentPassagem::where('qr_code', $qrCode)->first();

        return $model ? $this->toEntity($model) : null;
    }

    public function findByReservaId(string $reservaId): ?Passagem
    {
        $model = EloquentPassagem::where('reserva_id', $reservaId)->first();

        return $model ? $this->toEntity($model) : null;
    }

    public function findByPartidaId(string $partidaId, int $perPage = 15): LengthAwarePaginator
    {
        return EloquentPassagem::where('partida_id', $partidaId)
            ->orderBy('assento_camarote')
            ->paginate($perPage);
    }

    public function findByPassageiroPartida(string $passageiroId, string $partidaId): ?Passagem
    {
        $model = EloquentPassagem::where('passageiro_id', $passageiroId)
            ->where('partida_id', $partidaId)
            ->first();

        return $model ? $this->toEntity($model) : null;
    }

    /** @return Passagem[] */
    public function findByPassageiroId(string $passageiroId): array
    {
        return EloquentPassagem::where('passageiro_id', $passageiroId)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->all();
    }

    public function findByStatus(string $status, int $perPage = 15): LengthAwarePaginator
    {
        return EloquentPassagem::where('status', $status)
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function findEmbarcadasByPartida(string $partidaId): array
    {
        return EloquentPassagem::where('partida_id', $partidaId)
            ->where('status', StatusPassagem::EMBARCADO->value)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    public function create(Passagem $passagem): Passagem
    {
        $model = EloquentPassagem::create([
            'reserva_id' => $passagem->reservaId,
            'passageiro_id' => $passagem->passageiroId,
            'partida_id' => $passagem->partidaId,
            'classe' => $passagem->classe,
            'assento_camarote' => $passagem->assentoCamarote,
            'tarifa_id' => $passagem->tarifaId,
            'status' => $passagem->status->value,
            'qr_code' => $passagem->qrCode,
            'documento_usado_id' => $passagem->documentoUsadoId,
        ]);

        return $this->toEntity($model->fresh());
    }

    public function update(Passagem $passagem): bool
    {
        $model = EloquentPassagem::find($passagem->id);

        if (! $model) {
            return false;
        }

        $model->update([
            'status' => $passagem->status->value,
            'assento_camarote' => $passagem->assentoCamarote,
            'documento_usado_id' => $passagem->documentoUsadoId,
        ]);

        return true;
    }

    public function delete(string $id): bool
    {
        $model = EloquentPassagem::find($id);

        if (! $model) {
            return false;
        }

        return $model->delete();
    }

    public function countByPartida(string $partidaId): int
    {
        return EloquentPassagem::where('partida_id', $partidaId)->count();
    }

    private function toEntity(EloquentPassagem $model): Passagem
    {
        return new Passagem(
            id: (string) $model->id,
            reservaId: (string) $model->reserva_id,
            passageiroId: (string) $model->passageiro_id,
            partidaId: (string) $model->partida_id,
            classe: $model->classe,
            assentoCamarote: $model->assento_camarote,
            tarifaId: $model->tarifa_id ? (string) $model->tarifa_id : null,
            status: StatusPassagem::tryFrom($model->status) ?? StatusPassagem::EMITIDA,
            qrCode: $model->qr_code,
            documentoUsadoId: $model->documento_usado_id ? (string) $model->documento_usado_id : null,
            createdAt: $model->created_at ? CarbonImmutable::parse($model->created_at) : null,
            updatedAt: $model->updated_at ? CarbonImmutable::parse($model->updated_at) : null,
        );
    }
}
