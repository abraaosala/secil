<?php

declare(strict_types=1);

namespace App\Domain\TripulacaoMinima\Repositories;

use App\Domain\TripulacaoMinima\Entities\RequisitoTripulacaoMinima;
use App\Domain\TripulacaoMinima\Entities\Tripulante;

interface TripulacaoMinimaRepositoryInterface
{
    // Requisitos (mínimos por navio)
    /** @return RequisitoTripulacaoMinima[] */
    public function findByNavio(string $navioId): array;

    public function findByNavioECargo(string $navioId, string $cargo): ?RequisitoTripulacaoMinima;

    public function findRequisitoById(string $id): ?RequisitoTripulacaoMinima;

    public function create(RequisitoTripulacaoMinima $requisito): RequisitoTripulacaoMinima;

    public function update(RequisitoTripulacaoMinima $requisito): bool;

    public function delete(string $id): bool;

    // Tripulantes embarcados (por viagem)
    /** @return Tripulante[] */
    public function findByViagem(string $viagemId): array;

    /** @return Tripulante[] */
    public function findByViagemECargo(string $viagemId, string $cargo): array;

    public function findById(string $id): ?Tripulante;

    public function createTripulante(Tripulante $tripulante): Tripulante;

    public function updateTripulante(Tripulante $tripulante): bool;

    public function deleteTripulante(string $id): bool;

    /** @return Tripulante[] */
    public function findPendentesValidacao(string $viagemId): array;
}
