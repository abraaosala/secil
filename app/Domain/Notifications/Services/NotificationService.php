<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Services;

use App\Domain\Notifications\Drivers\NotificationDriverInterface;
use App\Domain\Notifications\Enums\CanalNotificacao;
use App\Domain\Shared\DomainException;
use App\Infrastructure\Persistence\Eloquent\Notifications\NotificationLog;
use Carbon\CarbonImmutable;
use Throwable;

final class NotificationService
{
    /**
     * @param  array<string, NotificationDriverInterface>  $drivers
     * @param  array<string, mixed>  $config
     */
    public function __construct(
        private readonly NotificationTemplateService $templates,
        private readonly array $drivers,
        private readonly array $config = [],
    ) {}

    /**
     * @param  array<string, mixed>  $dados
     */
    public function enviar(
        string $canalValor,
        string $template,
        string $destinatario,
        array $dados = [],
        ?string $referenciaTipo = null,
        ?int $referenciaId = null,
    ): NotificationLog {
        $canal = CanalNotificacao::de($canalValor);
        $driver = $this->drivers[$canal->value] ?? null;

        if (! $driver instanceof NotificationDriverInterface) {
            throw new DomainException('Driver de notificação não configurado: '.$canal->value);
        }

        $destinatario = trim($destinatario);
        if ($destinatario === '') {
            throw new DomainException('Destinatário da notificação é obrigatório');
        }

        $conteudo = $this->templates->renderizar($template, $dados);
        $modo = $this->modoSimulacao() ? 'simulacao' : 'real';

        $log = NotificationLog::query()->create([
            'canal' => $canal->value,
            'template' => $template,
            'destinatario' => $destinatario,
            'assunto' => $conteudo['assunto'],
            'mensagem' => $conteudo['mensagem'],
            'status' => 'pendente',
            'modo' => $modo,
            'referencia_tipo' => $referenciaTipo,
            'referencia_id' => $referenciaId,
            'tentativas' => 0,
        ]);

        return $this->processarLog($log, $driver);
    }

    public function processarLog(NotificationLog $log, ?NotificationDriverInterface $driver = null): NotificationLog
    {
        $canal = CanalNotificacao::de((string) $log->canal);
        $driver ??= $this->drivers[$canal->value] ?? null;

        if (! $driver instanceof NotificationDriverInterface) {
            throw new DomainException('Driver de notificação não configurado: '.$canal->value);
        }

        $log->tentativas = (int) $log->tentativas + 1;

        try {
            $resultado = $driver->enviar(
                (string) $log->destinatario,
                (string) $log->mensagem,
                $log->assunto !== null ? (string) $log->assunto : null,
            );

            $log->status = 'enviado';
            $log->modo = $resultado['modo'];
            $log->resposta = mb_substr($resultado['resposta'], 0, 4000);
            $log->erro = null;
            $log->enviado_em = new CarbonImmutable;
            $log->save();

            return $log;
        } catch (Throwable $e) {
            $maxTentativas = max(1, (int) ($this->config['job']['tentativas_maximas'] ?? 3));
            $log->status = (int) $log->tentativas >= $maxTentativas ? 'falhou' : 'pendente';
            $log->erro = mb_substr($e->getMessage(), 0, 2000);
            $log->save();

            throw new DomainException('Falha ao enviar notificação: '.$e->getMessage(), 0, $e);
        }
    }

    private function modoSimulacao(): bool
    {
        return (bool) ($this->config['modo_simulacao'] ?? true);
    }
}
