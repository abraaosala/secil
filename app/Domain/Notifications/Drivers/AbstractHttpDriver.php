<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Drivers;

use RuntimeException;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Throwable;

abstract class AbstractHttpDriver implements NotificationDriverInterface
{
    /** @param array<string, mixed> $config */
    public function __construct(
        protected readonly array $config = [],
        private readonly bool $modoSimulacao = true,
        private readonly ?HttpClientInterface $http = null,
    ) {}

    /** @return array<string, string> */
    abstract protected function headers(): array;

    /** @return array<string, mixed> */
    abstract protected function payload(string $destinatario, string $mensagem, ?string $assunto): array;

    abstract protected function endpoint(): string;

    public function enviar(string $destinatario, string $mensagem, ?string $assunto = null): array
    {
        $url = trim($this->endpoint());

        if ($this->modoSimulacao || $url === '') {
            return [
                'modo' => 'simulacao',
                'resposta' => json_encode([
                    'canal' => $this->canal()->value,
                    'destinatario' => $destinatario,
                    'resultado' => 'enviado',
                    'modo' => 'simulacao',
                ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            ];
        }

        $client = $this->http ?? HttpClient::create();

        try {
            $response = $client->request('POST', $url, [
                'json' => $this->payload($destinatario, $mensagem, $assunto),
                'headers' => array_merge(['Accept: application/json'], $this->headers()),
                'timeout' => max(1, (int) ($this->config['timeout_segundos'] ?? 10)),
            ]);
            $statusCode = $response->getStatusCode();
            $respostaBruta = $response->getContent(false);
        } catch (Throwable $e) {
            throw new RuntimeException('Não foi possível contactar o endpoint '.$this->canal()->value.': '.$e->getMessage(), 0, $e);
        }

        if ($statusCode >= 400) {
            throw new RuntimeException('Endpoint '.$this->canal()->value.' respondeu '.$statusCode.': '.$respostaBruta);
        }

        return [
            'modo' => 'real',
            'resposta' => $respostaBruta,
        ];
    }
}
