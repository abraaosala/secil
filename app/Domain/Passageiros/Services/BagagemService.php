<?php

declare(strict_types=1);

namespace App\Domain\Passageiros\Services;

use App\Domain\Passageiros\Entities\Bagagem;
use App\Domain\Passageiros\Repositories\BagagemRepositoryInterface;
use App\Domain\Passageiros\Repositories\PassagemRepositoryInterface;
use App\Domain\Shared\DomainException;
use App\Domain\Shared\ValueObjects\ValorAOA;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class BagagemService
{
    public const VALOR_EXCESSO_POR_KG = 500; // AOA por kg excedente

    public function __construct(
        private readonly BagagemRepositoryInterface $bagagemRepo,
        private readonly PassagemRepositoryInterface $passagemRepo,
    ) {}

    public function listarPorPassagem(string $passagemId): Collection
    {
        return $this->bagagemRepo->findByPassagemId($passagemId);
    }

    public function encontrar(string $id): ?Bagagem
    {
        return $this->bagagemRepo->findById($id);
    }

    public function encontrarPorRfid(string $etiquetaRfid): ?Bagagem
    {
        return $this->bagagemRepo->findByEtiquetaRfid($etiquetaRfid);
    }

    public function listarPorStatus(string $status): Collection
    {
        return $this->bagagemRepo->findByStatus($status);
    }

    public function registrar(
        string $passagemId,
        string $tipo = Bagagem::TIPO_MALA,
        float $pesoKg = 0.0,
        ?string $dimensoes = null,
        ?string $etiquetaRfid = null,
    ): Bagagem {
        $passagem = $this->passagemRepo->findById($passagemId);

        if (! $passagem) {
            throw new DomainException("Passagem {$passagemId} não encontrada");
        }

        if ($etiquetaRfid) {
            $existente = $this->bagagemRepo->findByEtiquetaRfid($etiquetaRfid);
            if ($existente) {
                throw new DomainException("Etiqueta RFID {$etiquetaRfid} já cadastrada");
            }
        }

        $bagagem = Bagagem::registrar(
            passagemId: $passagemId,
            tipo: $tipo,
            pesoKg: $pesoKg,
            dimensoes: $dimensoes,
            etiquetaRfid: $etiquetaRfid,
        );

        return $this->bagagemRepo->create($bagagem);
    }

    public function registrarMultiplas(string $passagemId, array $bagagensData): array
    {
        $registradas = [];

        foreach ($bagagensData as $data) {
            $bagagem = $this->registrar(
                passagemId: $passagemId,
                tipo: $data['tipo'] ?? Bagagem::TIPO_MALA,
                pesoKg: $data['peso_kg'] ?? 0.0,
                dimensoes: $data['dimensoes'] ?? null,
                etiquetaRfid: $data['etiqueta_rfid'] ?? null,
            );
            $registradas[] = $bagagem;
        }

        return $registradas;
    }

    public function embarcar(string $bagagemId): Bagagem
    {
        $bagagem = $this->bagagemRepo->findById($bagagemId);

        if (! $bagagem) {
            throw new DomainException("Bagagem {$bagagemId} não encontrada");
        }

        if ($bagagem->status !== Bagagem::STATUS_REGISTRADA) {
            throw new DomainException('Apenas bagagens registradas podem ser embarcadas');
        }

        $embarcada = $bagagem->embarcar();
        $sucesso = $this->bagagemRepo->update($embarcada);

        if (! $sucesso) {
            throw new DomainException("Falha ao embarcar bagagem {$bagagemId}");
        }

        return $this->bagagemRepo->findById($bagagemId) ?? $embarcada;
    }

    public function desembarcar(string $bagagemId): Bagagem
    {
        $bagagem = $this->bagagemRepo->findById($bagagemId);

        if (! $bagagem) {
            throw new DomainException("Bagagem {$bagagemId} não encontrada");
        }

        if ($bagagem->status !== Bagagem::STATUS_EMBARCADA) {
            throw new DomainException('Apenas bagagens embarcadas podem ser desembarcadas');
        }

        $desembarcada = $bagagem->desembarcar();
        $sucesso = $this->bagagemRepo->update($desembarcada);

        if (! $sucesso) {
            throw new DomainException("Falha ao desembarcar bagagem {$bagagemId}");
        }

        return $this->bagagemRepo->findById($bagagemId) ?? $desembarcada;
    }

    public function entregar(string $bagagemId): Bagagem
    {
        $bagagem = $this->bagagemRepo->findById($bagagemId);

        if (! $bagagem) {
            throw new DomainException("Bagagem {$bagagemId} não encontrada");
        }

        if ($bagagem->status !== Bagagem::STATUS_DESEMBARCADA) {
            throw new DomainException('Apenas bagagens desembarcadas podem ser entregues');
        }

        $entregue = $bagagem->entregar();
        $sucesso = $this->bagagemRepo->update($entregue);

        if (! $sucesso) {
            throw new DomainException("Falha ao entregar bagagem {$bagagemId}");
        }

        return $this->bagagemRepo->findById($bagagemId) ?? $entregue;
    }

    public function extraviar(string $bagagemId): Bagagem
    {
        $bagagem = $this->bagagemRepo->findById($bagagemId);

        if (! $bagagem) {
            throw new DomainException("Bagagem {$bagagemId} não encontrada");
        }

        $extraviada = $bagagem->extraviar();
        $sucesso = $this->bagagemRepo->update($extraviada);

        if (! $sucesso) {
            throw new DomainException("Falha ao marcar bagagem como extraviada {$bagagemId}");
        }

        return $this->bagagemRepo->findById($bagagemId) ?? $extraviada;
    }

    public function calcularExcessoTotal(string $passagemId): float
    {
        $passagem = $this->passagemRepo->findById($passagemId);

        if (! $passagem) {
            throw new DomainException("Passagem {$passagemId} não encontrada");
        }

        $bagagens = $this->bagagemRepo->findByPassagemId($passagemId);
        $excessoTotal = 0.0;

        foreach ($bagagens as $bagagem) {
            $excessoTotal += $bagagem->calcularExcesso($passagem->classe);
        }

        return $excessoTotal;
    }

    public function calcularTaxaExcessoTotal(string $passagemId): ValorAOA
    {
        $passagem = $this->passagemRepo->findById($passagemId);

        if (! $passagem) {
            throw new DomainException("Passagem {$passagemId} não encontrada");
        }

        $bagagens = $this->bagagemRepo->findByPassagemId($passagemId);
        $taxaTotal = ValorAOA::zero();
        $valorPorKg = ValorAOA::deKwanzas(self::VALOR_EXCESSO_POR_KG);

        foreach ($bagagens as $bagagem) {
            $taxaTotal = $taxaTotal->somar($bagagem->calcularTaxaExcesso($passagem->classe, $valorPorKg));
        }

        return $taxaTotal;
    }

    public function atualizarPeso(string $bagagemId, float $pesoKg): Bagagem
    {
        $bagagem = $this->bagagemRepo->findById($bagagemId);

        if (! $bagagem) {
            throw new DomainException("Bagagem {$bagagemId} não encontrada");
        }

        if ($bagagem->status !== Bagagem::STATUS_REGISTRADA) {
            throw new DomainException('Não é possível alterar peso de bagagem já processada');
        }

        $atualizada = new Bagagem(
            id: $bagagem->id,
            passagemId: $bagagem->passagemId,
            tipo: $bagagem->tipo,
            pesoKg: $pesoKg,
            dimensoes: $bagagem->dimensoes,
            etiquetaRfid: $bagagem->etiquetaRfid,
            status: $bagagem->status,
            createdAt: $bagagem->createdAt,
            updatedAt: CarbonImmutable::now(),
        );

        $sucesso = $this->bagagemRepo->update($atualizada);

        if (! $sucesso) {
            throw new DomainException("Falha ao atualizar peso da bagagem {$bagagemId}");
        }

        return $this->bagagemRepo->findById($bagagemId) ?? $atualizada;
    }

    public function contarPorPassagem(string $passagemId): int
    {
        return $this->bagagemRepo->countByPassagem($passagemId);
    }
}
