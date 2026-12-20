<?php

declare(strict_types=1);

namespace App\Domain\Passageiros\Repositories;

use App\Domain\Passageiros\Entities\Reserva;
use App\Domain\Shared\ValueObjects\CodigoReserva;
use App\Domain\Shared\ValueObjects\ValorAOA;
use App\Infrastructure\Persistence\Eloquent\Passageiros\Reserva as EloquentReserva;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class EloquentReservaRepository implements ReservaRepositoryInterface
{
    public function all(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $query = EloquentReserva::query()->with('passageiro');

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['passageiro_id'])) {
            $query->where('passageiro_id', $filters['passageiro_id']);
        }

        if (! empty($filters['partida_id'])) {
            $query->where('partida_id', $filters['partida_id']);
        }

        return $query->orderByDesc('data_reserva')->paginate($perPage);
    }

    public function findById(string $id): ?Reserva
    {
        $model = EloquentReserva::find($id);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByCodigoReserva(string $codigo): ?Reserva
    {
        $model = EloquentReserva::where('codigo_reserva', $codigo)->first();

        return $model ? $this->toEntity($model) : null;
    }

    public function findByPassageiroId(string $passageiroId, int $perPage = 15): LengthAwarePaginator
    {
        return EloquentReserva::where('passageiro_id', $passageiroId)
            ->orderByDesc('data_reserva')
            ->paginate($perPage);
    }

    public function findByPartidaId(string $partidaId, int $perPage = 15): LengthAwarePaginator
    {
        return EloquentReserva::where('partida_id', $partidaId)
            ->orderByDesc('data_reserva')
            ->paginate($perPage);
    }

    public function findPendentes(int $perPage = 15): LengthAwarePaginator
    {
        return EloquentReserva::where('status', Reserva::STATUS_PENDENTE)
            ->orderByDesc('data_reserva')
            ->paginate($perPage);
    }

    public function findExpiradas(int $perPage = 15): LengthAwarePaginator
    {
        return EloquentReserva::where('status', Reserva::STATUS_EXPIRADA)
            ->orWhere(function ($q) {
                $q->where('status', Reserva::STATUS_PENDENTE)
                    ->whereNotNull('expira_em')
                    ->where('expira_em', '<', now());
            })
            ->orderByDesc('data_reserva')
            ->paginate($perPage);
    }

    public function create(Reserva $reserva): Reserva
    {
        $model = EloquentReserva::create([
            'codigo_reserva' => (string) $reserva->codigoReserva,
            'passageiro_id' => $reserva->passageiroId,
            'partida_id' => $reserva->partidaId,
            'status' => $reserva->status,
            'data_reserva' => $reserva->dataReserva->format('Y-m-d H:i:s'),
            'valor_total_centavos' => $reserva->valorTotal->centavos,
            'forma_pagamento' => $reserva->formaPagamento,
            'expira_em' => $reserva->expiraEm?->format('Y-m-d H:i:s'),
        ]);

        return $this->toEntity($model->fresh());
    }

    public function update(Reserva $reserva): bool
    {
        $model = EloquentReserva::find($reserva->id);

        if (! $model) {
            return false;
        }

        $model->update([
            'status' => $reserva->status,
            'partida_id' => $reserva->partidaId,
            'valor_total_centavos' => $reserva->valorTotal->centavos,
            'forma_pagamento' => $reserva->formaPagamento,
            'expira_em' => $reserva->expiraEm?->format('Y-m-d H:i:s'),
        ]);

        return true;
    }

    public function delete(string $id): bool
    {
        $model = EloquentReserva::find($id);

        if (! $model) {
            return false;
        }

        return $model->delete();
    }

    public function search(string $termo, int $perPage = 15): LengthAwarePaginator
    {
        return EloquentReserva::with('passageiro')->where(function ($query) use ($termo) {
            $query->where('codigo_reserva', 'LIKE', "%{$termo}%")
                ->orWhereHas('passageiro', fn ($q) => $q->where('nome_completo', 'LIKE', "%{$termo}%"));
        })->orderByDesc('data_reserva')->paginate($perPage);
    }

    private function toEntity(EloquentReserva $model): Reserva
    {
        return new Reserva(
            id: (string) $model->id,
            codigoReserva: new CodigoReserva($model->codigo_reserva),
            passageiroId: (string) $model->passageiro_id,
            partidaId: $model->partida_id ? (string) $model->partida_id : null,
            status: $model->status,
            dataReserva: CarbonImmutable::parse($model->data_reserva),
            valorTotal: new ValorAOA($model->valor_total_centavos),
            formaPagamento: $model->forma_pagamento,
            expiraEm: $model->expira_em ? CarbonImmutable::parse($model->expira_em) : null,
            createdAt: $model->created_at ? CarbonImmutable::parse($model->created_at) : null,
            updatedAt: $model->updated_at ? CarbonImmutable::parse($model->updated_at) : null,
        );
    }
}
