<?php

declare(strict_types=1);

namespace App\Domain\TripulacaoMinima\Services;

use App\Domain\Navios\Repositories\NavioRepositoryInterface;
use App\Domain\Shared\DomainException;
use App\Domain\TripulacaoMinima\Entities\RequisitoTripulacaoMinima;
use App\Domain\TripulacaoMinima\Entities\Tripulante;
use App\Domain\TripulacaoMinima\Repositories\TripulacaoMinimaRepositoryInterface;
use App\Domain\Viagens\Repositories\ViagemRepositoryInterface;
use Carbon\CarbonImmutable;

/**
 * Serviço de validação da tripulação mínima para a INAMAR.
 *
 * Regras:
 *  - Cada navio tem requisitos mínimos por cargo (quantidade).
 *  - Uma viagem só pode partir se todos os requisitos obrigatórios INAMAR
 *    estiverem preenchidos por tripulantes validados (documento válido).
 */
final class TripulacaoMinimaService
{
    public function __construct(
        private readonly TripulacaoMinimaRepositoryInterface $repo,
        private readonly NavioRepositoryInterface $navioRepo,
        private readonly ViagemRepositoryInterface $viagemRepo,
    ) {}

    // ========== Requisitos (configuração por navio) ==========

    /** @return RequisitoTripulacaoMinima[] */
    public function listarRequisitos(string $navioId): array
    {
        return $this->repo->findByNavio($navioId);
    }

    public function definirRequisito(
        string $navioId,
        string $cargo,
        int $quantidadeMinima = 1,
        bool $obrigatorioInamar = true,
    ): RequisitoTripulacaoMinima {
        $navio = $this->navioRepo->findById($navioId);

        if (! $navio) {
            throw new DomainException("Navio {$navioId} não encontrado");
        }

        $existente = $this->repo->findByNavioECargo($navioId, $cargo);

        if ($existente) {
            $atualizado = $existente->comQuantidade($quantidadeMinima);
            $this->repo->update($atualizado);

            return $this->repo->findByNavioECargo($navioId, $cargo) ?? $atualizado;
        }

        $requisito = RequisitoTripulacaoMinima::criar(
            navioId: $navioId,
            cargo: $cargo,
            quantidadeMinima: $quantidadeMinima,
            obrigatorioInamar: $obrigatorioInamar,
        );

        return $this->repo->create($requisito);
    }

    public function removerRequisito(string $id): void
    {
        if (! $this->repo->delete($id)) {
            throw new DomainException("Requisito {$id} não encontrado");
        }
    }

    // ========== Tripulantes embarcados ==========

    /** @return Tripulante[] */
    public function listarTripulantes(string $viagemId): array
    {
        return $this->repo->findByViagem($viagemId);
    }

    public function adicionarTripulante(
        string $viagemId,
        string $cargo,
        string $nomeCompleto,
        ?string $numeroRegistro = null,
        ?string $documentoTipo = null,
        ?string $documentoNumero = null,
        ?CarbonImmutable $documentoValidade = null,
    ): Tripulante {
        $viagem = $this->viagemRepo->findById($viagemId);

        if (! $viagem) {
            throw new DomainException("Viagem {$viagemId} não encontrada");
        }

        $tripulante = Tripulante::criar(
            viagemId: $viagemId,
            navioId: $viagem->navioId,
            cargo: $cargo,
            nomeCompleto: $nomeCompleto,
            numeroRegistro: $numeroRegistro,
            documentoTipo: $documentoTipo,
            documentoNumero: $documentoNumero,
            documentoValidade: $documentoValidade,
        );

        return $this->repo->createTripulante($tripulante);
    }

    public function validarTripulante(string $tripulanteId, string $validadoPor): Tripulante
    {
        $tripulante = $this->repo->findById($tripulanteId);

        if (! $tripulante) {
            throw new DomainException("Tripulante {$tripulanteId} não encontrado");
        }

        $validado = $tripulante->validar($validadoPor);
        $this->repo->updateTripulante($validado);

        return $this->repo->findById($tripulanteId) ?? $validado;
    }

    public function removerTripulante(string $id): void
    {
        if (! $this->repo->deleteTripulante($id)) {
            throw new DomainException("Tripulante {$id} não encontrado");
        }
    }

    /** @return Tripulante[] */
    public function listarPendentesValidacao(string $viagemId): array
    {
        return $this->repo->findPendentesValidacao($viagemId);
    }

    // ========== Validação INAMAR ==========

    /**
     * Valida a tripulação mínima de uma viagem contra os requisitos do navio.
     *
     * @return array{
     *     valido: bool,
     *     navio_id: string,
     *     viagem_id: string,
     *     requisitos: array<int, array{cargo: string, obrigatorio_inamar: bool, minimo: int, validados: int, pendentes: int, atendido: bool}>,
     *     total_tripulantes: int,
     *     total_validados: int,
     *     pendentes_validacao: int,
     *     motivos: string[],
     *     pode_partir: bool
     * }
     */
    public function validarTripulacaoMinima(string $viagemId): array
    {
        $viagem = $this->viagemRepo->findById($viagemId);

        if (! $viagem) {
            throw new DomainException("Viagem {$viagemId} não encontrada");
        }

        $requisitos = $this->repo->findByNavio($viagem->navioId);
        $tripulantes = $this->repo->findByViagem($viagemId);

        $detalhes = [];
        $motivos = [];
        $totalValidados = 0;
        $pendentesValidacao = 0;

        foreach ($requisitos as $requisito) {
            $noCargo = array_values(array_filter(
                $tripulantes,
                fn (Tripulante $t) => $t->cargo === $requisito->cargo,
            ));

            $validados = array_values(array_filter(
                $noCargo,
                fn (Tripulante $t) => $t->validadoInamar && $t->ehValidoParaINAMAR(),
            ));

            $pendentes = count($noCargo) - count($validados);
            $atendido = count($validados) >= $requisito->quantidadeMinima;

            $detalhes[] = [
                'cargo' => $requisito->cargo,
                'obrigatorio_inamar' => $requisito->obrigatorioInamar,
                'minimo' => $requisito->quantidadeMinima,
                'validados' => count($validados),
                'pendentes' => $pendentes,
                'atendido' => $atendido,
            ];

            $totalValidados += count($validados);
            $pendentesValidacao += $pendentes;

            if ($requisito->obrigatorioInamar && ! $atendido) {
                $motivos[] = sprintf(
                    'Cargo "%s": mínimo %d, validados %d',
                    $requisito->cargo,
                    $requisito->quantidadeMinima,
                    count($validados),
                );
            }
        }

        // Verificar tripulantes em cargos sem requisito definido
        $cargosRequisitados = array_map(
            fn (RequisitoTripulacaoMinima $r) => $r->cargo,
            $requisitos,
        );

        $cargosExtras = array_values(array_unique(array_map(
            fn (Tripulante $t) => $t->cargo,
            array_filter($tripulantes, fn (Tripulante $t) => ! in_array($t->cargo, $cargosRequisitados, true)),
        )));

        if (empty($requisitos)) {
            $motivos[] = 'Navio não possui requisitos de tripulação mínima definidos';
        }

        $valido = empty($motivos);
        $podePartir = $valido && $viagem->podePartir();

        return [
            'valido' => $valido,
            'navio_id' => $viagem->navioId,
            'viagem_id' => $viagemId,
            'requisitos' => $detalhes,
            'cargos_extras' => $cargosExtras,
            'total_tripulantes' => count($tripulantes),
            'total_validados' => $totalValidados,
            'pendentes_validacao' => $pendentesValidacao,
            'motivos' => $motivos,
            'pode_partir' => $podePartir,
        ];
    }

    /**
     * Garante que a tripulação mínima está completa antes de partir.
     * Lança DomainException se não estiver.
     */
    public function garantirTripulacaoParaPartida(string $viagemId): void
    {
        $validacao = $this->validarTripulacaoMinima($viagemId);

        if (! $validacao['valido']) {
            throw new DomainException(
                'Tripulação mínima INAMAR não atendida: '.implode('; ', $validacao['motivos'])
            );
        }
    }
}
