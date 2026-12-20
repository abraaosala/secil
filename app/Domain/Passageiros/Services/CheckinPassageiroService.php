<?php

declare(strict_types=1);

namespace App\Domain\Passageiros\Services;

use App\Domain\Passageiros\Entities\Bagagem;
use App\Domain\Passageiros\Entities\Passagem;
use App\Domain\Passageiros\Repositories\BagagemRepositoryInterface;
use App\Domain\Passageiros\Repositories\DocumentoPaxRepositoryInterface;
use App\Domain\Passageiros\Repositories\PassagemRepositoryInterface;
use App\Domain\Passageiros\Repositories\ReservaRepositoryInterface;
use App\Domain\Shared\DomainException;
use App\Domain\Shared\Enums\StatusPassagem;
use Carbon\CarbonImmutable;

final class CheckinPassageiroService
{
    public function __construct(
        private readonly PassagemRepositoryInterface $passagemRepo,
        private readonly DocumentoPaxRepositoryInterface $documentoRepo,
        private readonly BagagemRepositoryInterface $bagagemRepo,
        private readonly ReservaRepositoryInterface $reservaRepo,
    ) {}

    /**
     * Busca passagem por QR code, codigo de reserva, documento (BI/passaporte/NIF) ou ID.
     */
    public function buscarPassagemParaCheckin(string $termo): ?Passagem
    {
        $termo = trim($termo);

        if ($termo === '') {
            return null;
        }

        // 1. QR code / codigo direto na passagem
        $passagem = $this->passagemRepo->findByQrCode($termo);
        if ($passagem) {
            return $passagem;
        }

        // 2. Codigo de reserva (ex.: RES-XXXXXXXX)
        $reserva = $this->reservaRepo->findByCodigoReserva(strtoupper($termo));
        if ($reserva && $reserva->id) {
            $passagem = $this->passagemRepo->findByReservaId((string) $reserva->id);
            if ($passagem) {
                return $passagem;
            }
        }

        // 3. Documento (BI/Passaporte/NIF) -> passageiro -> passagem elegivel
        $documento = $this->documentoRepo->findByNumero($termo);
        if ($documento) {
            $passagem = $this->selecionarPassagemElegivel($this->passagemRepo->findByPassageiroId($documento->passageiroId));
            if ($passagem) {
                return $passagem;
            }
        }

        // 4. ID UUID da passagem
        $normalized = str_replace('-', '', $termo);
        if (strlen($normalized) >= 32 && ctype_xdigit($normalized)) {
            $passagem = $this->passagemRepo->findById($termo);
            if ($passagem) {
                return $passagem;
            }
        }

        return null;
    }

    /**
     * @param  Passagem[]  $passagens
     */
    private function selecionarPassagemElegivel(array $passagens): ?Passagem
    {
        $prioridade = [
            StatusPassagem::CONFIRMADA->value => 0,
            StatusPassagem::EMITIDA->value => 1,
            StatusPassagem::EMBARCADO->value => 2,
            StatusPassagem::DESEMBARCADO->value => 3,
            StatusPassagem::NO_SHOW->value => 4,
            StatusPassagem::CANCELADA->value => 5,
        ];

        usort($passagens, function (Passagem $a, Passagem $b) use ($prioridade): int {
            $pa = $prioridade[$a->status->value] ?? 99;
            $pb = $prioridade[$b->status->value] ?? 99;
            if ($pa !== $pb) {
                return $pa <=> $pb;
            }

            return strcmp((string) ($b->createdAt?->format('U') ?? '0'), (string) ($a->createdAt?->format('U') ?? '0'));
        });

        return $passagens[0] ?? null;
    }

    /**
     * Executa check-in completo: valida documento, embarca passageiro, registra bagagens
     */
    public function executarCheckin(
        string $passagemId,
        string $documentoId,
        array $bagagensData = [], // [{tipo, peso_kg, dimensoes, etiqueta_rfid}, ...]
    ): array {
        // 1. Validar passagem
        $passagem = $this->passagemRepo->findById($passagemId);

        if (! $passagem) {
            throw new DomainException("Passagem {$passagemId} não encontrada");
        }

        if (! $passagem->podeFazerCheckin()) {
            throw new DomainException("Passagem não pode fazer check-in (status: {$passagem->status->value})");
        }

        // 2. Validar documento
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

        // 3. Embarcar passageiro
        $passagemEmbarcada = new Passagem(
            id: $passagem->id,
            reservaId: $passagem->reservaId,
            passageiroId: $passagem->passageiroId,
            partidaId: $passagem->partidaId,
            classe: $passagem->classe,
            assentoCamarote: $passagem->assentoCamarote,
            tarifaId: $passagem->tarifaId,
            status: StatusPassagem::EMBARCADO,
            qrCode: $passagem->qrCode,
            documentoUsadoId: $documentoId,
            createdAt: $passagem->createdAt,
            updatedAt: new CarbonImmutable,
        );

        $sucessoPassagem = $this->passagemRepo->update($passagemEmbarcada);

        if (! $sucessoPassagem) {
            throw new DomainException('Falha ao embarcar passageiro');
        }

        // 4. Registrar/Embarcar bagagens
        $bagagensProcessadas = [];

        foreach ($bagagensData as $bagagemData) {
            $bagagem = Bagagem::registrar(
                passagemId: $passagemId,
                tipo: $bagagemData['tipo'] ?? Bagagem::TIPO_MALA,
                pesoKg: $bagagemData['peso_kg'] ?? 0.0,
                dimensoes: $bagagemData['dimensoes'] ?? null,
                etiquetaRfid: $bagagemData['etiqueta_rfid'] ?? null,
            );

            $bagagemCriada = $this->bagagemRepo->create($bagagem);
            $bagagemEmbarcada = $bagagemCriada->embarcar();
            $this->bagagemRepo->update($bagagemEmbarcada);

            $bagagensProcessadas[] = $bagagemEmbarcada;
        }

        // 5. Embarcar bagagens já existentes (status registrada)
        $bagagensExistentes = $this->bagagemRepo->findByPassagemId($passagemId);
        foreach ($bagagensExistentes as $bagagem) {
            if ($bagagem->status === Bagagem::STATUS_REGISTRADA) {
                $embarcada = $bagagem->embarcar();
                $this->bagagemRepo->update($embarcada);
                $bagagensProcessadas[] = $embarcada;
            }
        }

        return [
            'passagem' => $this->passagemRepo->findById($passagemId),
            'documento' => $documento,
            'bagagens' => $bagagensProcessadas,
        ];
    }

    /**
     * Executa check-out (desembarque)
     */
    public function executarCheckout(string $passagemId): Passagem
    {
        $passagem = $this->passagemRepo->findById($passagemId);

        if (! $passagem) {
            throw new DomainException("Passagem {$passagemId} não encontrada");
        }

        if (! $passagem->estaEmbarcada()) {
            throw new DomainException('Apenas passageiros embarcados podem fazer check-out');
        }

        $desembarcada = new Passagem(
            id: $passagem->id,
            reservaId: $passagem->reservaId,
            passageiroId: $passagem->passageiroId,
            partidaId: $passagem->partidaId,
            classe: $passagem->classe,
            assentoCamarote: $passagem->assentoCamarote,
            tarifaId: $passagem->tarifaId,
            status: StatusPassagem::DESEMBARCADO,
            qrCode: $passagem->qrCode,
            documentoUsadoId: $passagem->documentoUsadoId,
            createdAt: $passagem->createdAt,
            updatedAt: new CarbonImmutable,
        );

        $sucesso = $this->passagemRepo->update($desembarcada);

        if (! $sucesso) {
            throw new DomainException('Falha ao fazer check-out');
        }

        // Desembarcar bagagens
        $bagagens = $this->bagagemRepo->findByPassagemId($passagemId);
        foreach ($bagagens as $bagagem) {
            if ($bagagem->status === Bagagem::STATUS_EMBARCADA) {
                $desembarcadaBag = $bagagem->desembarcar();
                $this->bagagemRepo->update($desembarcadaBag);
            }
        }

        return $this->passagemRepo->findById($passagemId) ?? $desembarcada;
    }

    /**
     * Obtém resumo do check-in para exibição no terminal
     */
    public function obterResumoCheckin(string $passagemId): ?array
    {
        $passagem = $this->passagemRepo->findById($passagemId);

        if (! $passagem) {
            return null;
        }

        $documento = null;
        if ($passagem->documentoUsadoId) {
            $documento = $this->documentoRepo->findById($passagem->documentoUsadoId);
        }

        $bagagens = $this->bagagemRepo->findByPassagemId($passagemId)->toArray();

        return [
            'passagem' => $passagem,
            'documento' => $documento,
            'bagagens' => $bagagens,
            'podeFazerCheckin' => $passagem->podeFazerCheckin(),
            'podeFazerCheckout' => $passagem->estaEmbarcada(),
        ];
    }

    /**
     * Lista passageiros embarcados em uma partida (para relatório de bordo)
     */
    public function listarEmbarcadosPorPartida(string $partidaId): array
    {
        return $this->passagemRepo->findEmbarcadasByPartida($partidaId);
    }

    /**
     * Valida se passageiro pode embarcar (regras INAMAR)
     */
    public function validarParaEmbarque(string $passagemId): array
    {
        $passagem = $this->passagemRepo->findById($passagemId);

        if (! $passagem) {
            return ['valido' => false, 'motivo' => 'Passagem não encontrada'];
        }

        if (! $passagem->podeFazerCheckin()) {
            return ['valido' => false, 'motivo' => "Status inválido: {$passagem->status->value}"];
        }

        // Verificar se tem documento válido associado
        if ($passagem->documentoUsadoId) {
            $documento = $this->documentoRepo->findById($passagem->documentoUsadoId);
            if (! $documento || ! $documento->ehValidoParaViagem()) {
                return ['valido' => false, 'motivo' => 'Documento inválido ou vencido'];
            }
        }

        return ['valido' => true, 'motivo' => 'OK'];
    }
}
