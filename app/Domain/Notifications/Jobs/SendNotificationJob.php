<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Jobs;

use App\Domain\Notifications\Enums\CanalNotificacao;
use App\Domain\Notifications\Services\NotificationService;
use App\Infrastructure\Persistence\Eloquent\Notifications\NotificationLog;
use Carbon\CarbonImmutable;
use Throwable;

/**
 * Processa envio/retry de notificações com backoff e limite de tentativas.
 * Executado via `php console notifications:processar`.
 */
final class SendNotificationJob
{
    /** @param array<string, mixed> $config */
    public function __construct(
        private readonly NotificationService $service,
        private readonly array $config = [],
    ) {}

    /**
     * @return array{enviadas: int, pendentes: int, falhadas: int}
     */
    public function executar(int $limite = 50): array
    {
        $contadores = ['enviadas' => 0, 'pendentes' => 0, 'falhadas' => 0];
        $backoff = max(0, (int) ($this->config['job']['backoff_segundos'] ?? 30));
        $maxTentativas = max(1, (int) ($this->config['job']['tentativas_maximas'] ?? 3));
        $corte = new CarbonImmutable('-'.$backoff.' seconds');

        $logs = NotificationLog::query()
            ->where('status', 'pendente')
            ->where(function ($q) use ($corte, $maxTentativas) {
                $q->where('tentativas', '>=', $maxTentativas)
                    ->orWhere('tentativas', 0)
                    ->orWhereNull('updated_at')
                    ->orWhere('updated_at', '<=', $corte);
            })
            ->orderBy('id')
            ->limit(max(1, $limite))
            ->get();

        foreach ($logs as $log) {
            if ((int) $log->tentativas >= $maxTentativas) {
                $log->status = 'falhou';
                $log->save();
                $contadores['falhadas']++;

                continue;
            }

            try {
                $this->service->processarLog($log);
                $contadores['enviadas']++;
            } catch (Throwable) {
                if ((int) $log->tentativas >= $maxTentativas) {
                    $contadores['falhadas']++;
                } else {
                    $contadores['pendentes']++;
                }
            }
        }

        return $contadores;
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    public function agendar(
        string $canal,
        string $template,
        string $destinatario,
        array $dados = [],
        ?string $referenciaTipo = null,
        ?int $referenciaId = null,
    ): NotificationLog {
        return $this->service->enviar($canal, $template, $destinatario, $dados, $referenciaTipo, $referenciaId);
    }

    public function canaisDisponiveis(): array
    {
        return array_map(static fn (CanalNotificacao $c): string => $c->value, CanalNotificacao::cases());
    }
}
