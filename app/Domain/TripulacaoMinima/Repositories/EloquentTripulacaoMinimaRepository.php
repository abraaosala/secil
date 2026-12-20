<?php

declare(strict_types=1);

namespace App\Domain\TripulacaoMinima\Repositories;

use App\Domain\TripulacaoMinima\Entities\RequisitoTripulacaoMinima;
use App\Domain\TripulacaoMinima\Entities\Tripulante;
use App\Infrastructure\Persistence\Eloquent\Navios\RequisitoTripulacaoMinima as EloquentRequisito;
use App\Infrastructure\Persistence\Eloquent\Navios\TripulacaoEmbarcada as EloquentTripulante;
use Carbon\CarbonImmutable;

final class EloquentTripulacaoMinimaRepository implements TripulacaoMinimaRepositoryInterface
{
    // ========== Requisitos (mínimos) ==========

    /** @return RequisitoTripulacaoMinima[] */
    public function findByNavio(string $navioId): array
    {
        return EloquentRequisito::where('navio_id', $navioId)
            ->orderBy('cargo')
            ->get()
            ->map(fn ($m) => $this->toRequisitoEntity($m))
            ->all();
    }

    public function findByNavioECargo(string $navioId, string $cargo): ?RequisitoTripulacaoMinima
    {
        $model = EloquentRequisito::where('navio_id', $navioId)
            ->where('cargo', $cargo)
            ->first();

        return $model ? $this->toRequisitoEntity($model) : null;
    }

    public function findRequisitoById(string $id): ?RequisitoTripulacaoMinima
    {
        $model = EloquentRequisito::find($id);

        return $model ? $this->toRequisitoEntity($model) : null;
    }

    public function create(RequisitoTripulacaoMinima $requisito): RequisitoTripulacaoMinima
    {
        $model = EloquentRequisito::create([
            'navio_id' => $requisito->navioId,
            'cargo' => $requisito->cargo,
            'quantidade_minima' => $requisito->quantidadeMinima,
            'obrigatorio_inamar' => $requisito->obrigatorioInamar,
        ]);

        return $this->toRequisitoEntity($model->fresh());
    }

    public function update(RequisitoTripulacaoMinima $requisito): bool
    {
        $model = EloquentRequisito::find($requisito->id);

        if (! $model) {
            return false;
        }

        $model->update([
            'cargo' => $requisito->cargo,
            'quantidade_minima' => $requisito->quantidadeMinima,
            'obrigatorio_inamar' => $requisito->obrigatorioInamar,
        ]);

        return true;
    }

    public function delete(string $id): bool
    {
        $model = EloquentRequisito::find($id);

        if (! $model) {
            return false;
        }

        return $model->delete();
    }

    // ========== Tripulantes embarcados ==========

    /** @return Tripulante[] */
    public function findByViagem(string $viagemId): array
    {
        return EloquentTripulante::where('viagem_id', $viagemId)
            ->orderBy('cargo')
            ->get()
            ->map(fn ($m) => $this->toTripulanteEntity($m))
            ->all();
    }

    /** @return Tripulante[] */
    public function findByViagemECargo(string $viagemId, string $cargo): array
    {
        return EloquentTripulante::where('viagem_id', $viagemId)
            ->where('cargo', $cargo)
            ->get()
            ->map(fn ($m) => $this->toTripulanteEntity($m))
            ->all();
    }

    public function findById(string $id): ?Tripulante
    {
        $model = EloquentTripulante::find($id);

        return $model ? $this->toTripulanteEntity($model) : null;
    }

    public function createTripulante(Tripulante $tripulante): Tripulante
    {
        $model = EloquentTripulante::create([
            'viagem_id' => $tripulante->viagemId,
            'navio_id' => $tripulante->navioId,
            'cargo' => $tripulante->cargo,
            'nome_completo' => $tripulante->nomeCompleto,
            'numero_registro' => $tripulante->numeroRegistro,
            'documento_tipo' => $tripulante->documentoTipo,
            'documento_numero' => $tripulante->documentoNumero,
            'documento_validade' => $tripulante->documentoValidade?->format('Y-m-d'),
            'validado_inamar' => $tripulante->validadoInamar,
            'validado_em' => $tripulante->validadoEm?->format('Y-m-d H:i:s'),
            'validado_por' => $tripulante->validadoPor,
        ]);

        return $this->toTripulanteEntity($model->fresh());
    }

    public function updateTripulante(Tripulante $tripulante): bool
    {
        $model = EloquentTripulante::find($tripulante->id);

        if (! $model) {
            return false;
        }

        $model->update([
            'cargo' => $tripulante->cargo,
            'nome_completo' => $tripulante->nomeCompleto,
            'numero_registro' => $tripulante->numeroRegistro,
            'documento_tipo' => $tripulante->documentoTipo,
            'documento_numero' => $tripulante->documentoNumero,
            'documento_validade' => $tripulante->documentoValidade?->format('Y-m-d'),
            'validado_inamar' => $tripulante->validadoInamar,
            'validado_em' => $tripulante->validadoEm?->format('Y-m-d H:i:s'),
            'validado_por' => $tripulante->validadoPor,
        ]);

        return true;
    }

    public function deleteTripulante(string $id): bool
    {
        $model = EloquentTripulante::find($id);

        if (! $model) {
            return false;
        }

        return $model->delete();
    }

    /** @return Tripulante[] */
    public function findPendentesValidacao(string $viagemId): array
    {
        return EloquentTripulante::where('viagem_id', $viagemId)
            ->where('validado_inamar', false)
            ->get()
            ->map(fn ($m) => $this->toTripulanteEntity($m))
            ->all();
    }

    private function toRequisitoEntity(EloquentRequisito $model): RequisitoTripulacaoMinima
    {
        return new RequisitoTripulacaoMinima(
            id: (string) $model->id,
            navioId: (string) $model->navio_id,
            cargo: $model->cargo,
            quantidadeMinima: (int) $model->quantidade_minima,
            obrigatorioInamar: (bool) $model->obrigatorio_inamar,
            createdAt: $model->created_at ? CarbonImmutable::parse($model->created_at) : null,
            updatedAt: $model->updated_at ? CarbonImmutable::parse($model->updated_at) : null,
        );
    }

    private function toTripulanteEntity(EloquentTripulante $model): Tripulante
    {
        return new Tripulante(
            id: (string) $model->id,
            viagemId: (string) $model->viagem_id,
            navioId: (string) $model->navio_id,
            cargo: $model->cargo,
            nomeCompleto: $model->nome_completo,
            numeroRegistro: $model->numero_registro,
            documentoTipo: $model->documento_tipo,
            documentoNumero: $model->documento_numero,
            documentoValidade: $model->documento_validade ? CarbonImmutable::parse($model->documento_validade) : null,
            validadoInamar: (bool) $model->validado_inamar,
            validadoEm: $model->validado_em ? CarbonImmutable::parse($model->validado_em) : null,
            validadoPor: $model->validado_por,
            createdAt: $model->created_at ? CarbonImmutable::parse($model->created_at) : null,
            updatedAt: $model->updated_at ? CarbonImmutable::parse($model->updated_at) : null,
        );
    }
}
