<?php

declare(strict_types=1);

namespace App\Domain\Passageiros\Services;

use App\Domain\Passageiros\Entities\DocumentoPax;
use App\Domain\Passageiros\Entities\Passageiro;
use App\Domain\Passageiros\Repositories\DocumentoPaxRepositoryInterface;
use App\Domain\Passageiros\Repositories\PassageiroRepositoryInterface;
use App\Domain\Shared\DomainException;
use App\Domain\Shared\ValueObjects\TipoDocumentoAngola;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class PassageiroService
{
    public function __construct(
        private readonly PassageiroRepositoryInterface $passageiroRepo,
        private readonly DocumentoPaxRepositoryInterface $documentoRepo,
    ) {}

    public function listar(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        return $this->passageiroRepo->all($perPage, $filters);
    }

    public function buscar(string $termo, int $perPage = 15): LengthAwarePaginator
    {
        if (empty(trim($termo))) {
            return $this->passageiroRepo->all($perPage);
        }

        return $this->passageiroRepo->search($termo, $perPage);
    }

    public function encontrar(string $id): ?Passageiro
    {
        return $this->passageiroRepo->findById($id);
    }

    public function encontrarPorEmail(string $email): ?Passageiro
    {
        return $this->passageiroRepo->findByEmail($email);
    }

    public function criar(
        string $nomeCompleto,
        ?CarbonImmutable $dataNascimento = null,
        ?string $telefone = null,
        ?string $email = null,
        string $nacionalidade = 'Angolana',
        ?array $necessidadesEspeciais = null,
    ): Passageiro {
        $passageiro = Passageiro::criar(
            nomeCompleto: $nomeCompleto,
            dataNascimento: $dataNascimento,
            telefone: $telefone,
            email: $email,
            nacionalidade: $nacionalidade,
            necessidadesEspeciais: $necessidadesEspeciais,
        );

        return $this->passageiroRepo->create($passageiro);
    }

    public function atualizar(Passageiro $passageiro): Passageiro
    {
        $sucesso = $this->passageiroRepo->update($passageiro);

        if (! $sucesso) {
            throw new DomainException("Passageiro {$passageiro->id} não encontrado para atualização");
        }

        return $this->passageiroRepo->findById((string) $passageiro->id) ?? $passageiro;
    }

    public function deletar(string $id): bool
    {
        return $this->passageiroRepo->delete($id);
    }

    public function adicionarDocumento(
        string $passageiroId,
        TipoDocumentoAngola $tipo,
        string $numero,
        ?CarbonImmutable $dataEmissao = null,
        ?CarbonImmutable $dataValidade = null,
        ?string $orgaoEmissor = null,
        ?string $arquivoPath = null,
    ): DocumentoPax {
        $passageiro = $this->passageiroRepo->findById($passageiroId);

        if (! $passageiro) {
            throw new DomainException("Passageiro {$passageiroId} não encontrado");
        }

        // Verificar duplicata
        $existente = $this->documentoRepo->findByTipoNumero((string) $tipo, $numero);
        if ($existente && $existente->passageiroId !== $passageiroId) {
            throw new DomainException("Documento {$tipo} nº {$numero} já cadastrado para outro passageiro");
        }

        // Validar formato
        if (! $passageiro->validarDocumento($tipo, $numero)) {
            throw new DomainException("Formato inválido para {$tipo}: {$numero}");
        }

        $documento = DocumentoPax::criar(
            passageiroId: $passageiroId,
            tipo: $tipo,
            numero: $numero,
            dataEmissao: $dataEmissao,
            dataValidade: $dataValidade,
            orgaoEmissor: $orgaoEmissor,
            arquivoPath: $arquivoPath,
        );

        return $this->documentoRepo->create($documento);
    }

    public function verificarDocumento(string $documentoId): DocumentoPax
    {
        $documento = $this->documentoRepo->findById($documentoId);

        if (! $documento) {
            throw new DomainException("Documento {$documentoId} não encontrado");
        }

        $atualizado = new DocumentoPax(
            id: $documento->id,
            passageiroId: $documento->passageiroId,
            tipo: $documento->tipo,
            numero: $documento->numero,
            dataEmissao: $documento->dataEmissao,
            dataValidade: $documento->dataValidade,
            orgaoEmissor: $documento->orgaoEmissor,
            arquivoPath: $documento->arquivoPath,
            verificado: true,
            createdAt: $documento->createdAt,
            updatedAt: CarbonImmutable::now(),
        );

        $sucesso = $this->documentoRepo->update($atualizado);

        if (! $sucesso) {
            throw new DomainException("Falha ao verificar documento {$documentoId}");
        }

        return $atualizado;
    }

    public function listarDocumentos(string $passageiroId): array
    {
        return $this->documentoRepo->findByPassageiroId($passageiroId)->all();
    }

    public function documentosProximosVencimento(int $dias = 30): array
    {
        return $this->documentoRepo->findExpiring($dias)->all();
    }
}
