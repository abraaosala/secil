<?php

declare(strict_types=1);

namespace App\Domain\Integrations\Services;

use App\Domain\Notifications\Services\NotificationService;
use App\Domain\Passageiros\Entities\Passagem;
use App\Domain\Passageiros\Entities\Reserva;
use App\Domain\Passageiros\Repositories\DocumentoPaxRepositoryInterface;
use App\Domain\Passageiros\Repositories\PassagemRepositoryInterface;
use App\Domain\Passageiros\Repositories\ReservaRepositoryInterface;
use App\Domain\Passageiros\Services\PassageiroService;
use App\Domain\Passageiros\Services\PassagemService;
use App\Domain\Passageiros\Services\ReservaService;
use App\Domain\Shared\DomainException;
use App\Domain\Shared\ValueObjects\CodigoReserva;
use App\Domain\Shared\ValueObjects\TipoDocumentoAngola;
use App\Domain\Shared\ValueObjects\ValorAOA;
use App\Infrastructure\Persistence\Eloquent\Integrations\WebhookLog;
use Carbon\CarbonImmutable;
use Throwable;

/**
 * Processa webhooks do Portal de Vendas (prt.secilmaritima.ao) com
 * autenticação HMAC/Bearer, validação de payload e idempotência por codigo_reserva.
 */
final class PortalVendasWebhookService
{
    /** @param array<string, mixed> $config */
    public function __construct(
        private readonly PassageiroService $passageiros,
        private readonly DocumentoPaxRepositoryInterface $documentoRepo,
        private readonly ReservaService $reservas,
        private readonly ReservaRepositoryInterface $reservaRepo,
        private readonly PassagemService $passagens,
        private readonly PassagemRepositoryInterface $passagemRepo,
        private readonly NotificationService $notificacoes,
        private readonly array $config = [],
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function processar(array $payload, string $corpoBruto, array $headers = [], ?string $ip = null): array
    {
        $codigoReserva = isset($payload['codigo_reserva']) && is_string($payload['codigo_reserva'])
            ? strtoupper(trim($payload['codigo_reserva']))
            : null;
        $eventoId = isset($payload['evento_id']) && is_string($payload['evento_id']) ? $payload['evento_id'] : null;

        $log = WebhookLog::query()->create([
            'origem' => 'portal-vendas',
            'evento_id' => $eventoId,
            'codigo_reserva' => $codigoReserva,
            'metodo' => 'POST',
            'caminho' => '/webhook/portal-vendas',
            'ip' => $ip,
            'status' => 'recebido',
            'payload' => mb_substr($corpoBruto, 0, 20000),
        ]);

        try {
            $this->autenticar($corpoBruto, $headers);

            $reserva = $codigoReserva !== null
                ? $this->reservaRepo->findByCodigoReserva($codigoReserva)
                : null;

            if ($reserva !== null) {
                $passagem = $this->passagemRepo->findByReservaId((string) $reserva->id);
                $resposta = [
                    'success' => true,
                    'reserva_id' => (string) $reserva->id,
                    'passagem_id' => $passagem !== null ? (string) $passagem->id : null,
                    'qr_code' => $passagem?->qrCode,
                    'duplicado' => true,
                    'log_id' => (string) $log->id,
                ];
                $this->finalizarLog($log, 'duplicado', 200, $resposta);

                return $resposta;
            }

            [$reserva, $passagem] = $this->criarReservaEPassagem($payload);
            $resposta = [
                'success' => true,
                'reserva_id' => (string) $reserva->id,
                'passagem_id' => (string) $passagem->id,
                'qr_code' => $passagem->qrCode,
                'duplicado' => false,
                'log_id' => (string) $log->id,
            ];
            $log->reserva_id = (int) $reserva->id;
            $log->passagem_id = (int) $passagem->id;
            $this->finalizarLog($log, 'processado', 201, $resposta);

            $this->notificarConfirmacao($payload, $reserva, $passagem);

            return $resposta;
        } catch (DomainException $e) {
            $resposta = [
                'success' => false,
                'message' => $e->getMessage(),
                'log_id' => (string) $log->id,
            ];
            $this->finalizarLog($log, 'rejeitado', 422, $resposta, $e->getMessage());

            return $resposta;
        } catch (Throwable $e) {
            $resposta = [
                'success' => false,
                'message' => 'Erro interno ao processar webhook',
                'log_id' => (string) $log->id,
            ];
            $this->finalizarLog($log, 'erro', 500, $resposta, $e->getMessage());

            return $resposta;
        }
    }

    /**
     * @param  array<string, mixed>  $headers
     */
    private function autenticar(string $corpoBruto, array $headers): void
    {
        $assinatura = $this->header($headers, 'X-Portal-Signature');
        $secret = trim((string) ($this->config['hmac_secret'] ?? ''));

        if ($assinatura !== null && $secret !== '') {
            $esperado = 'sha256='.hash_hmac('sha256', $corpoBruto, $secret);
            if (! hash_equals($esperado, trim($assinatura))) {
                throw new DomainException('Assinatura HMAC inválida');
            }

            return;
        }

        $token = trim((string) ($this->config['bearer_token'] ?? ''));
        $autorizacao = $this->header($headers, 'Authorization');

        if ($token !== '' && $autorizacao !== null && hash_equals('Bearer '.$token, trim($autorizacao))) {
            return;
        }

        throw new DomainException('Credenciais de webhook ausentes ou inválidas');
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{0: Reserva, 1: Passagem}
     */
    private function criarReservaEPassagem(array $payload): array
    {
        $codigo = CodigoReserva::de((string) ($payload['codigo_reserva'] ?? ''))->valor;
        $dadosPassageiro = $payload['passageiro'] ?? null;
        if (! is_array($dadosPassageiro)) {
            throw new DomainException('Dados do passageiro são obrigatórios');
        }

        $nome = trim((string) ($dadosPassageiro['nome_completo'] ?? ''));
        if ($nome === '') {
            throw new DomainException('Nome completo do passageiro é obrigatório');
        }

        $passageiro = null;
        $tipoDoc = null;
        if (isset($dadosPassageiro['tipo_documento']) && is_string($dadosPassageiro['tipo_documento'])) {
            try {
                $tipoDoc = new TipoDocumentoAngola($dadosPassageiro['tipo_documento']);
            } catch (DomainException) {
                $tipoDoc = null;
            }
        }
        $numeroDoc = isset($dadosPassageiro['numero_documento']) && is_string($dadosPassageiro['numero_documento'])
            ? trim($dadosPassageiro['numero_documento'])
            : '';

        if ($tipoDoc !== null && $numeroDoc !== '') {
            $docExistente = $this->documentoRepo->findByTipoNumero((string) $tipoDoc, $numeroDoc);
            if ($docExistente !== null) {
                $passageiro = $this->passageiros->encontrar((string) $docExistente->passageiroId);
            }
        }

        if ($passageiro === null && $tipoDoc !== null && $numeroDoc !== '') {
            $passageiro = $this->passageiros->criar(
                nomeCompleto: $nome,
                dataNascimento: isset($dadosPassageiro['data_nascimento']) && is_string($dadosPassageiro['data_nascimento'])
                    ? CarbonImmutable::parse($dadosPassageiro['data_nascimento'])
                    : null,
                telefone: isset($dadosPassageiro['telefone']) && is_string($dadosPassageiro['telefone'])
                    ? $dadosPassageiro['telefone']
                    : null,
                email: isset($dadosPassageiro['email']) && is_string($dadosPassageiro['email'])
                    ? $dadosPassageiro['email']
                    : null,
                nacionalidade: isset($dadosPassageiro['nacionalidade']) && is_string($dadosPassageiro['nacionalidade'])
                    ? $dadosPassageiro['nacionalidade']
                    : 'Angolana',
            );
            $this->passageiros->adicionarDocumento(
                passageiroId: (string) $passageiro->id,
                tipo: $tipoDoc,
                numero: $numeroDoc,
                dataValidade: isset($dadosPassageiro['documento_validade']) && is_string($dadosPassageiro['documento_validade'])
                    ? CarbonImmutable::parse($dadosPassageiro['documento_validade'])
                    : null,
            );
        } elseif ($passageiro === null) {
            $passageiro = $this->passageiros->criar(
                nomeCompleto: $nome,
                telefone: isset($dadosPassageiro['telefone']) && is_string($dadosPassageiro['telefone'])
                    ? $dadosPassageiro['telefone']
                    : null,
                email: isset($dadosPassageiro['email']) && is_string($dadosPassageiro['email'])
                    ? $dadosPassageiro['email']
                    : null,
            );
        }

        $partidaId = isset($payload['partida_id']) && is_string($payload['partida_id']) && $payload['partida_id'] !== ''
            ? $payload['partida_id']
            : null;

        $valorTotal = ValorAOA::deKwanzas((float) ($payload['valor_total_kz'] ?? 0));
        $reserva = $this->reservas->criar(
            passageiroId: (string) $passageiro->id,
            partidaId: $partidaId,
            valorTotal: $valorTotal,
            expiraEm: isset($payload['expira_em']) && is_string($payload['expira_em'])
                ? CarbonImmutable::parse($payload['expira_em'])
                : null,
        );

        // O portal envia reservas já pagas; forçar o código do portal para idempotência.
        $eloquentReserva = \App\Infrastructure\Persistence\Eloquent\Passageiros\Reserva::query()->find($reserva->id);
        if ($eloquentReserva !== null) {
            $eloquentReserva->codigo_reserva = $codigo;
            $eloquentReserva->save();
        }

        $reserva = $this->reservas->confirmar((string) $reserva->id, (string) ($payload['forma_pagamento'] ?? 'multicaixa'));
        $passagem = $this->passagens->emitirDeReserva(
            reservaId: (string) $reserva->id,
            classe: (string) ($payload['classe'] ?? 'economica'),
            assentoCamarote: isset($payload['assento']) && is_string($payload['assento']) ? $payload['assento'] : null,
        );

        return [$reserva, $passagem];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function notificarConfirmacao(array $payload, Reserva $reserva, Passagem $passagem): void
    {
        $dadosPassageiro = is_array($payload['passageiro'] ?? null) ? $payload['passageiro'] : [];
        $telefone = isset($dadosPassageiro['telefone']) && is_string($dadosPassageiro['telefone'])
            ? $dadosPassageiro['telefone']
            : '';
        $email = isset($dadosPassageiro['email']) && is_string($dadosPassageiro['email'])
            ? $dadosPassageiro['email']
            : '';

        $dados = [
            'codigoReserva' => (string) $reserva->codigoReserva,
            'nomePassageiro' => $dadosPassageiro['nome_completo'] ?? 'Passageiro',
            'valorTotal' => $reserva->valorTotal->formatado(),
            'codigoQrCode' => $passagem->qrCode,
            'assunto' => 'Reserva confirmada — '.$reserva->codigoReserva,
        ];

        if ($telefone !== '') {
            $this->notificacoes->enviar('whatsapp', 'confirmacao_reserva', $telefone, $dados, 'reserva', (int) $reserva->id);
        }
        if ($email !== '') {
            $this->notificacoes->enviar('email', 'confirmacao_reserva', $email, $dados, 'reserva', (int) $reserva->id);
        }
    }

    /** @param array<string, mixed> $resposta */
    private function finalizarLog(WebhookLog $log, string $status, int $httpStatus, array $resposta, ?string $erro = null): void
    {
        $log->status = $status;
        $log->http_status = $httpStatus;
        $log->resposta = mb_substr(json_encode($resposta, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 0, 10000);
        $log->erro = $erro !== null ? mb_substr($erro, 0, 2000) : null;
        $log->save();
    }

    /** @param array<string, mixed> $headers */
    private function header(array $headers, string $nome): ?string
    {
        foreach ($headers as $chave => $valor) {
            if (strcasecmp((string) $chave, $nome) === 0 && is_string($valor)) {
                return $valor;
            }
        }

        return null;
    }
}
