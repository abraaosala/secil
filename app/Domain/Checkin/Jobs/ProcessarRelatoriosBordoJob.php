<?php

declare(strict_types=1);

namespace App\Domain\Checkin\Jobs;

use App\Domain\Checkin\Repositories\RelatorioBordoRepositoryInterface;
use App\Domain\Checkin\Services\AlertaOperacionalService;
use App\Domain\Checkin\Services\RelatorioBordoService;
use App\Domain\Checkin\ValueObjects\CheckinContexto;
use App\Domain\Shared\DomainException;
use App\Domain\Shared\Enums\StatusRelatorioBordo;
use App\Domain\Shared\Enums\TipoAlertaOperacional;
use App\Domain\Viagens\Entities\Viagem;
use App\Infrastructure\Persistence\Eloquent\Navios\TripulacaoEmbarcada;
use App\Infrastructure\Persistence\Eloquent\Navios\Viagem as EloquentViagem;
use Carbon\CarbonImmutable;

/**
 * Processamento periódico de relatórios de bordo e alertas operacionais.
 * Executado via `php console inamar:processar` ou pelo botão "Processar" no painel.
 */
final class ProcessarRelatoriosBordoJob
{
    /** @param array<string, mixed> $config */
    public function __construct(
        private readonly RelatorioBordoRepositoryInterface $relatorioRepo,
        private readonly RelatorioBordoService $relatorioService,
        private readonly AlertaOperacionalService $alertas,
        private readonly array $config = [],
    ) {}

    /**
     * @return array{gerados: int, enviados: int, respostas: int, alertas: int}
     */
    public function executar(?CheckinContexto $contexto = null): array
    {
        $contexto ??= CheckinContexto::paraJob('Processamento periódico INAMAR');
        $contadores = ['gerados' => 0, 'enviados' => 0, 'respostas' => 0, 'alertas' => 0];
        $intervaloEnvio = max(0, (int) ($this->config['intervalo_envio_minutos'] ?? 5));
        $limiteResposta = max(1, (int) ($this->config['limite_resposta_minutos'] ?? 30));
        $modoSimulacao = trim((string) ($this->config['api_url'] ?? '')) === '';

        $viagemIds = EloquentViagem::query()
            ->whereNotIn('status', [
                Viagem::STATUS_PROGRAMADA,
                Viagem::STATUS_CHECKIN_ABERTO,
                Viagem::STATUS_CANCELADA,
            ])
            ->pluck('id')
            ->all();

        $agora = new CarbonImmutable;

        foreach ($viagemIds as $viagemIdRaw) {
            $viagemId = (string) $viagemIdRaw;
            $relatorio = $this->relatorioRepo->ultimoPorViagem($viagemId);

            if ($relatorio === null) {
                $relatorio = $this->relatorioService->gerar($viagemId, $contexto);
                $contadores['gerados']++;
            }

            $idadeGeracao = $relatorio->geradoEm !== null
                ? (int) $relatorio->geradoEm->diffInMinutes($agora)
                : 0;

            if ($relatorio->status === StatusRelatorioBordo::PENDENTE && $idadeGeracao >= $intervaloEnvio) {
                try {
                    $this->relatorioService->submeter((string) $relatorio->id);
                    $relatorio = $this->relatorioRepo->findById((string) $relatorio->id) ?? $relatorio;
                    $contadores['enviados']++;
                } catch (DomainException $e) {
                    $this->alertas->abrir(
                        tipo: TipoAlertaOperacional::RELATORIO_PENDENTE,
                        titulo: 'Falha ao enviar relatório '.$relatorio->codigo,
                        mensagem: $e->getMessage(),
                        viagemId: $viagemId,
                        relatorioId: $relatorio->id,
                        severidade: 'critica',
                    );
                    $contadores['alertas']++;

                    continue;
                }
            }

            if ($relatorio->status === StatusRelatorioBordo::ENVIADO) {
                $idadeEnvio = $relatorio->enviadoEm !== null
                    ? (int) $relatorio->enviadoEm->diffInMinutes($agora)
                    : $idadeGeracao;

                if ($modoSimulacao && $idadeEnvio >= $intervaloEnvio) {
                    $this->relatorioService->registrarResposta(
                        (string) $relatorio->id,
                        StatusRelatorioBordo::ACEITE,
                        resposta: 'Confirmação simulada da INAMAR (protocolo '.$relatorio->protocoloInamar.')',
                    );
                    $contadores['respostas']++;
                } elseif (! $modoSimulacao && $idadeEnvio >= $limiteResposta) {
                    $this->alertas->abrir(
                        tipo: TipoAlertaOperacional::RELATORIO_PENDENTE,
                        titulo: 'Sem resposta da INAMAR: '.$relatorio->codigo,
                        mensagem: 'Relatório enviado há '.$idadeEnvio.' minutos sem confirmação.',
                        viagemId: $viagemId,
                        relatorioId: $relatorio->id,
                    );
                    $contadores['alertas']++;
                }
            }

            if ($relatorio->status === StatusRelatorioBordo::REJEITADO) {
                $this->alertas->abrir(
                    tipo: TipoAlertaOperacional::RELATORIO_REJEITADO,
                    titulo: 'Relatório rejeitado pela INAMAR: '.$relatorio->codigo,
                    mensagem: $relatorio->respostaInamar ?: $relatorio->erroEnvio,
                    viagemId: $viagemId,
                    relatorioId: $relatorio->id,
                    severidade: 'critica',
                );
                $contadores['alertas']++;
            }

            if (! $this->relatorioService->verificarIntegridade((string) $relatorio->id)) {
                $this->alertas->abrir(
                    tipo: TipoAlertaOperacional::ASSINATURA_INVALIDA,
                    titulo: 'Assinatura SHA256 inválida: '.$relatorio->codigo,
                    mensagem: 'O conteúdo do relatório não corresponde ao hash/assinatura registados.',
                    viagemId: $viagemId,
                    relatorioId: $relatorio->id,
                    severidade: 'critica',
                );
                $contadores['alertas']++;
            }

            $viagem = EloquentViagem::query()->find($viagemId);
            if (
                $viagem !== null
                && in_array($viagem->status, [Viagem::STATUS_EMBARCANDO, Viagem::STATUS_PARTIDA], true)
                && TripulacaoEmbarcada::query()->where('viagem_id', $viagemId)->where('validado_inamar', false)->exists()
            ) {
                $this->alertas->abrir(
                    tipo: TipoAlertaOperacional::TRIPULACAO_NAO_VALIDADA,
                    titulo: 'Tripulação por validar INAMAR: '.$viagem->codigo,
                    mensagem: 'Existem tripulantes sem validação INAMAR para a viagem '.$viagem->codigo.'.',
                    viagemId: $viagemId,
                );
                $contadores['alertas']++;
            }
        }

        return $contadores;
    }
}
