<?php

declare(strict_types=1);

namespace App\Domain\Passageiros\Services;

use App\Domain\Passageiros\Entities\Passagem;
use App\Domain\Passageiros\Entities\Reserva;
use App\Domain\Passageiros\Repositories\DocumentoPaxRepositoryInterface;
use App\Domain\Passageiros\Repositories\PassagemRepositoryInterface;
use App\Domain\Passageiros\Repositories\ReservaRepositoryInterface;
use App\Domain\Shared\DomainException;
use App\Domain\Shared\Enums\StatusPassagem;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class PassagemService
{
    public function __construct(
        private readonly PassagemRepositoryInterface $passagemRepo,
        private readonly ReservaRepositoryInterface $reservaRepo,
        private readonly DocumentoPaxRepositoryInterface $documentoRepo,
    ) {}

    public function listar(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        return $this->passagemRepo->all($perPage, $filters);
    }

    public function encontrar(string $id): ?Passagem
    {
        return $this->passagemRepo->findById($id);
    }

    public function encontrarPorQrCode(string $qrCode): ?Passagem
    {
        return $this->passagemRepo->findByQrCode($qrCode);
    }

    public function listarPorPartida(string $partidaId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->passagemRepo->findByPartidaId($partidaId, $perPage);
    }

    public function listarPorStatus(string $status, int $perPage = 15): LengthAwarePaginator
    {
        return $this->passagemRepo->findByStatus($status, $perPage);
    }

    public function listarEmbarcadas(string $partidaId): array
    {
        return $this->passagemRepo->findEmbarcadasByPartida($partidaId);
    }

    public function emitirDeReserva(string $reservaId, string $classe = 'economica', ?string $assentoCamarote = null, ?string $tarifaId = null): Passagem
    {
        $reserva = $this->reservaRepo->findById($reservaId);

        if (! $reserva) {
            throw new DomainException("Reserva {$reservaId} não encontrada");
        }

        if (! $reserva->estaConfirmada()) {
            throw new DomainException('Apenas reservas confirmadas podem gerar passagem');
        }

        // Verificar se já existe passagem para esta reserva
        $existente = $this->passagemRepo->findByReservaId($reservaId);
        if ($existente) {
            throw new DomainException("Reserva {$reservaId} já possui passagem emitida");
        }

        $passagem = Passagem::emitir(
            reservaId: $reservaId,
            passageiroId: $reserva->passageiroId,
            partidaId: $reserva->partidaId ?? '',
            classe: $classe,
            assentoCamarote: $assentoCamarote,
            tarifaId: $tarifaId,
        );

        if (empty($passagem->partidaId)) {
            throw new DomainException('Reserva não possui partida atribuída');
        }

        return $this->passagemRepo->create($passagem);
    }

    public function confirmar(string $passagemId): Passagem
    {
        $passagem = $this->passagemRepo->findById($passagemId);

        if (! $passagem) {
            throw new DomainException("Passagem {$passagemId} não encontrada");
        }

        if (! $passagem->status->podeConfirmar()) {
            throw new DomainException("Passagem não pode ser confirmada (status: {$passagem->status->value})");
        }

        $confirmada = $passagem->confirmar();
        $sucesso = $this->passagemRepo->update($confirmada);

        if (! $sucesso) {
            throw new DomainException("Falha ao confirmar passagem {$passagemId}");
        }

        return $this->passagemRepo->findById($passagemId) ?? $confirmada;
    }

    public function fazerCheckin(string $passagemId, string $documentoId): Passagem
    {
        $passagem = $this->passagemRepo->findById($passagemId);

        if (! $passagem) {
            throw new DomainException("Passagem {$passagemId} não encontrada");
        }

        if (! $passagem->podeFazerCheckin()) {
            throw new DomainException("Passagem não pode fazer check-in (status: {$passagem->status->value})");
        }

        $documento = $this->documentoRepo->findById($documentoId);

        if (! $documento) {
            throw new DomainException("Documento {$documentoId} não encontrado");
        }

        if ($documento->passageiroId !== $passagem->passageiroId) {
            throw new DomainException('Documento não pertence ao passageiro da passagem');
        }

        if (! $documento->ehValidoParaViagem()) {
            throw new DomainException('Documento não está válido para viagem (vencido ou não verificado)');
        }

        $embarcada = $passagem->embarcar($documentoId);
        $sucesso = $this->passagemRepo->update($embarcada);

        if (! $sucesso) {
            throw new DomainException("Falha ao fazer check-in da passagem {$passagemId}");
        }

        return $this->passagemRepo->findById($passagemId) ?? $embarcada;
    }

    public function fazerCheckout(string $passagemId): Passagem
    {
        $passagem = $this->passagemRepo->findById($passagemId);

        if (! $passagem) {
            throw new DomainException("Passagem {$passagemId} não encontrada");
        }

        if (! $passagem->estaEmbarcada()) {
            throw new DomainException('Apenas passageiros embarcados podem fazer check-out');
        }

        $desembarcada = $passagem->desembarcar();
        $sucesso = $this->passagemRepo->update($desembarcada);

        if (! $sucesso) {
            throw new DomainException("Falha ao fazer check-out da passagem {$passagemId}");
        }

        return $this->passagemRepo->findById($passagemId) ?? $desembarcada;
    }

    public function cancelar(string $passagemId): Passagem
    {
        $passagem = $this->passagemRepo->findById($passagemId);

        if (! $passagem) {
            throw new DomainException("Passagem {$passagemId} não encontrada");
        }

        if ($passagem->estaEmbarcada() || $passagem->estaDesembarcada()) {
            throw new DomainException('Passagem embarcada ou desembarcada não pode ser cancelada');
        }

        $cancelada = $passagem->cancelar();
        $sucesso = $this->passagemRepo->update($cancelada);

        if (! $sucesso) {
            throw new DomainException("Falha ao cancelar passagem {$passagemId}");
        }

        return $this->passagemRepo->findById($passagemId) ?? $cancelada;
    }

    public function marcarNoShow(string $passagemId): Passagem
    {
        $passagem = $this->passagemRepo->findById($passagemId);

        if (! $passagem) {
            throw new DomainException("Passagem {$passagemId} não encontrada");
        }

        if ($passagem->status !== StatusPassagem::EMITIDA && $passagem->status !== StatusPassagem::CONFIRMADA) {
            throw new DomainException('Apenas passagens emitidas/confirmadas podem ser marcadas como no-show');
        }

        $noShow = $passagem->marcarNoShow();
        $sucesso = $this->passagemRepo->update($noShow);

        if (! $sucesso) {
            throw new DomainException("Falha ao marcar no-show na passagem {$passagemId}");
        }

        return $this->passagemRepo->findById($passagemId) ?? $noShow;
    }

    public function atribuirAssento(string $passagemId, string $assento): Passagem
    {
        $passagem = $this->passagemRepo->findById($passagemId);

        if (! $passagem) {
            throw new DomainException("Passagem {$passagemId} não encontrada");
        }

        if ($passagem->estaEmbarcada() || $passagem->estaDesembarcada()) {
            throw new DomainException('Não é possível alterar assento de passageiro já embarcado/desembarcado');
        }

        $atualizada = new Passagem(
            id: $passagem->id,
            reservaId: $passagem->reservaId,
            passageiroId: $passagem->passageiroId,
            partidaId: $passagem->partidaId,
            classe: $passagem->classe,
            assentoCamarote: $assento,
            tarifaId: $passagem->tarifaId,
            status: $passagem->status,
            qrCode: $passagem->qrCode,
            documentoUsadoId: $passagem->documentoUsadoId,
            createdAt: $passagem->createdAt,
            updatedAt: CarbonImmutable::now(),
        );

        $sucesso = $this->passagemRepo->update($atualizada);

        if (! $sucesso) {
            throw new DomainException("Falha ao atribuir assento à passagem {$passagemId}");
        }

        return $this->passagemRepo->findById($passagemId) ?? $atualizada;
    }

    public function contarPorPartida(string $partidaId): int
    {
        return $this->passagemRepo->countByPartida($partidaId);
    }
}
