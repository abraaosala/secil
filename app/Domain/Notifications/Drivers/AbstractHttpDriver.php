<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Drivers;

use RuntimeException;

abstract class AbstractHttpDriver implements NotificationDriverInterface
{
    /** @param array<string, mixed> $config */
    /** @param array<string, mixed> $config */
    public function __construct(
        protected readonly array $config = [],
        private readonly bool $modoSimulacao = true,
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

        $body = json_encode($this->payload($destinatario, $mensagem, $assunto), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $headers = array_merge(['Content-Type: application/json', 'Accept: application/json'], $this->headers());

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => implode("\r\n", $headers),
                'content' => $body,
                'timeout' => max(1, (int) ($this->config['timeout_segundos'] ?? 10)),
                'ignore_errors' => true,
            ],
        ]);

        $stream = @fopen($url, 'rb', false, $context);
        if ($stream === false) {
            throw new RuntimeException('Não foi possível contactar o endpoint '.$this->canal()->value);
        }

        $respostaBruta = (string) stream_get_contents($stream);
        $respostaHeaders = stream_get_meta_data($stream)['wrapper_data'] ?? [];
        fclose($stream);

        $statusCode = 0;
        foreach ($respostaHeaders as $linha) {
            if (preg_match('#HTTP/\S+\s+(\d{3})#', (string) $linha, $m) === 1) {
                $statusCode = (int) $m[1];
            }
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
