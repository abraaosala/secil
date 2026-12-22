<?php

declare(strict_types=1);

namespace App\Domain\Checkin\Services;

use App\Domain\Checkin\Entities\RelatorioBordo;
use App\Domain\Checkin\Repositories\RelatorioBordoRepositoryInterface;
use App\Domain\Checkin\ValueObjects\CheckinContexto;
use App\Domain\Shared\DomainException;
use App\Domain\Shared\Enums\StatusRelatorioBordo;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class RelatorioBordoService
{
    public function __construct(
        private readonly RelatorioBordoRepositoryInterface $repo,
        private readonly ManifestoBordoService $manifestoService,
        private readonly InamarSubmissionService $inamarService,
        private readonly string $secret,
    ) {}

    public function gerar(string $viagemId, ?CheckinContexto $contexto = null): RelatorioBordo
    {
        $ultimo = $this->repo->ultimoPorViagem($viagemId);
        $versao = ($ultimo?->versao ?? 0) + 1;
        $payload = $this->manifestoService->dadosParaRelatorio($viagemId);

        $json = RelatorioBordo::payloadParaJson($payload);
        $hash = hash('sha256', $json);
        $assinatura = hash_hmac('sha256', $hash, $this->secret);

        $codigoViagem = preg_replace('/[^A-Z0-9]/', '', strtoupper((string) $payload['viagem']['codigo'])) ?: 'VIAGEM';
        $codigo = mb_substr('RB-'.$codigoViagem.'-V'.$versao, 0, 80);

        return $this->repo->create(new RelatorioBordo(
            viagemId: $viagemId,
            codigo: $codigo,
            versao: $versao,
            status: StatusRelatorioBordo::PENDENTE,
            payload: $payload,
            hashSha256: $hash,
            assinaturaSha256: $assinatura,
            geradoPor: mb_substr($contexto?->operador ?? 'Sistema', 0, 180),
            geradoEm: new CarbonImmutable,
        ));
    }

    public function submeter(string $relatorioId): RelatorioBordo
    {
        $relatorio = $this->repo->findById($relatorioId);

        if (! $relatorio) {
            throw new DomainException('Relatório de bordo não encontrado');
        }

        if (! $relatorio->podeEnviar()) {
            throw new DomainException('Apenas relatórios pendentes ou rejeitados podem ser enviados');
        }

        try {
            $resultado = $this->inamarService->submeter($relatorio);
        } catch (\Throwable $e) {
            $this->repo->update(new RelatorioBordo(
                id: $relatorio->id,
                viagemId: $relatorio->viagemId,
                codigo: $relatorio->codigo,
                versao: $relatorio->versao,
                status: $relatorio->status,
                payload: $relatorio->payload,
                hashSha256: $relatorio->hashSha256,
                assinaturaSha256: $relatorio->assinaturaSha256,
                geradoPor: $relatorio->geradoPor,
                geradoEm: $relatorio->geradoEm,
                enviadoEm: $relatorio->enviadoEm,
                protocoloInamar: $relatorio->protocoloInamar,
                respostaInamar: $relatorio->respostaInamar,
                erroEnvio: mb_substr($e->getMessage(), 0, 2000),
                createdAt: $relatorio->createdAt,
                updatedAt: $relatorio->updatedAt,
            ));

            throw new DomainException('Falha ao enviar relatório à INAMAR: '.$e->getMessage(), 0, $e);
        }

        return $this->atualizarEstado(
            $relatorio,
            $resultado['estado'],
            enviadoEm: new CarbonImmutable,
            protocoloInamar: $resultado['protocolo'],
            respostaInamar: $resultado['resposta'],
            erroEnvio: null,
        );
    }

    public function registrarResposta(
        string $relatorioId,
        StatusRelatorioBordo $estado,
        ?string $protocolo = null,
        ?string $resposta = null,
    ): RelatorioBordo {
        if (! in_array($estado, [StatusRelatorioBordo::ACEITE, StatusRelatorioBordo::REJEITADO, StatusRelatorioBordo::ENVIADO], true)) {
            throw new DomainException('Estado de resposta INAMAR inválido');
        }

        $relatorio = $this->repo->findById($relatorioId);

        if (! $relatorio) {
            throw new DomainException('Relatório de bordo não encontrado');
        }

        if (! $relatorio->aguardaResposta() && $estado !== StatusRelatorioBordo::ENVIADO) {
            throw new DomainException('O relatório não está aguardando resposta da INAMAR');
        }

        return $this->atualizarEstado(
            $relatorio,
            $estado,
            enviadoEm: $relatorio->enviadoEm ?? new CarbonImmutable,
            protocoloInamar: $protocolo ?? $relatorio->protocoloInamar,
            respostaInamar: $resposta ?? $relatorio->respostaInamar,
            erroEnvio: null,
        );
    }

    public function verificarIntegridade(string $relatorioId): bool
    {
        $relatorio = $this->repo->findById($relatorioId);

        return $relatorio !== null && $relatorio->verificarAssinatura($this->secret);
    }

    public function findById(string $id): ?RelatorioBordo
    {
        return $this->repo->findById($id);
    }

    public function ultimoPorViagem(string $viagemId): ?RelatorioBordo
    {
        return $this->repo->ultimoPorViagem($viagemId);
    }

    /** @return Collection<int, RelatorioBordo> */
    public function listar(array $filtros = []): Collection
    {
        return $this->repo->search($filtros);
    }

    private function atualizarEstado(
        RelatorioBordo $relatorio,
        StatusRelatorioBordo $estado,
        ?CarbonImmutable $enviadoEm,
        ?string $protocoloInamar,
        ?string $respostaInamar,
        ?string $erroEnvio,
    ): RelatorioBordo {
        return $this->repo->update(new RelatorioBordo(
            id: $relatorio->id,
            viagemId: $relatorio->viagemId,
            codigo: $relatorio->codigo,
            versao: $relatorio->versao,
            status: $estado,
            payload: $relatorio->payload,
            hashSha256: $relatorio->hashSha256,
            assinaturaSha256: $relatorio->assinaturaSha256,
            geradoPor: $relatorio->geradoPor,
            geradoEm: $relatorio->geradoEm,
            enviadoEm: $enviadoEm,
            protocoloInamar: $protocoloInamar,
            respostaInamar: $respostaInamar,
            erroEnvio: $erroEnvio,
            createdAt: $relatorio->createdAt,
            updatedAt: $relatorio->updatedAt,
        ));
    }
}
