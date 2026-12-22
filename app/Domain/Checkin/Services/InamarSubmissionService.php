<?php

declare(strict_types=1);

namespace App\Domain\Checkin\Services;

use App\Domain\Checkin\Entities\RelatorioBordo;
use App\Domain\Shared\Enums\StatusRelatorioBordo;
use RuntimeException;

/**
 * Fronteira de integração com a INAMAR.
 * Sem INAMAR_API_URL configurada, opera em modo de simulação (desenvolvimento).
 */
final class InamarSubmissionService
{
    /** @param array<string, mixed> $config */
    public function __construct(
        private readonly array $config = [],
    ) {}

    /**
     * @return array{protocolo: string, resposta: string, estado: StatusRelatorioBordo}
     */
    public function submeter(RelatorioBordo $relatorio): array
    {
        $url = trim((string) ($this->config['api_url'] ?? ''));

        if ($url === '') {
            return [
                'protocolo' => 'INAMAR-SIM-'.strtoupper(substr(hash('sha256', $relatorio->codigo.$relatorio->hashSha256), 0, 10)),
                'resposta' => json_encode([
                    'modo' => 'simulacao',
                    'codigo' => $relatorio->codigo,
                    'hash_sha256' => $relatorio->hashSha256,
                    'resultado' => 'enviado',
                ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'estado' => StatusRelatorioBordo::ENVIADO,
            ];
        }

        $body = json_encode([
            'codigo' => $relatorio->codigo,
            'viagem_id' => $relatorio->viagemId,
            'hash_sha256' => $relatorio->hashSha256,
            'assinatura_sha256' => $relatorio->assinaturaSha256,
            'payload' => $relatorio->payload,
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
            'X-Assinatura-SHA256: '.$relatorio->assinaturaSha256,
        ];

        $token = trim((string) ($this->config['api_token'] ?? ''));
        if ($token !== '') {
            $headers[] = 'Authorization: Bearer '.$token;
        }

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => implode("\r\n", $headers),
                'content' => $body,
                'timeout' => max(1, (int) ($this->config['timeout_segundos'] ?? 5)),
                'ignore_errors' => true,
            ],
        ]);

        $respostaBruta = @file_get_contents($url, false, $context);
        if ($respostaBruta === false) {
            throw new RuntimeException('Não foi possível contactar o endpoint da INAMAR');
        }

        $statusCode = 0;
        if (isset($http_response_header) && is_array($http_response_header)) {
            foreach ($http_response_header as $linha) {
                if (preg_match('#HTTP/\S+\s+(\d{3})#', $linha, $m) === 1) {
                    $statusCode = (int) $m[1];
                }
            }
        }

        $decodificado = json_decode($respostaBruta, true);
        $dados = is_array($decodificado) ? $decodificado : [];

        if ($statusCode >= 400) {
            throw new RuntimeException('INAMAR rejeitou o envio (HTTP '.$statusCode.'): '.mb_substr($respostaBruta, 0, 500));
        }

        $estado = StatusRelatorioBordo::tryFrom((string) ($dados['estado'] ?? 'enviado'))
            ?? StatusRelatorioBordo::ENVIADO;

        return [
            'protocolo' => (string) ($dados['protocolo'] ?? $dados['numero_protocolo'] ?? 'INAMAR-'.strtoupper(substr(hash('sha256', $relatorio->codigo), 0, 10))),
            'resposta' => mb_substr($respostaBruta, 0, 4000),
            'estado' => $estado,
        ];
    }
}
