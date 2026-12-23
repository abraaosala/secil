<?php

declare(strict_types=1);

namespace App\Domain\Checkin\Entities;

use App\Domain\Shared\BaseEntity;
use App\Domain\Shared\Enums\StatusRelatorioBordo;
use Carbon\CarbonImmutable;

final class RelatorioBordo extends BaseEntity
{
    public function __construct(
        ?string $id = null,
        public readonly string $viagemId = '',
        public readonly string $codigo = '',
        public readonly int $versao = 1,
        public readonly StatusRelatorioBordo $status = StatusRelatorioBordo::PENDENTE,
        /** @var array<string, mixed> */
        public readonly array $payload = [],
        public readonly string $hashSha256 = '',
        public readonly string $assinaturaSha256 = '',
        public readonly ?string $geradoPor = null,
        public readonly ?CarbonImmutable $geradoEm = null,
        public readonly ?CarbonImmutable $enviadoEm = null,
        public readonly ?string $protocoloInamar = null,
        public readonly ?string $respostaInamar = null,
        public readonly ?string $erroEnvio = null,
        ?CarbonImmutable $createdAt = null,
        ?CarbonImmutable $updatedAt = null,
    ) {
        parent::__construct($id, $createdAt, $updatedAt);
    }

    public function podeEnviar(): bool
    {
        return in_array($this->status, [StatusRelatorioBordo::PENDENTE, StatusRelatorioBordo::REJEITADO], true);
    }

    public function aguardaResposta(): bool
    {
        return $this->status === StatusRelatorioBordo::ENVIADO;
    }

    /**
     * Verifica integridade do conteúdo e da assinatura HMAC-SHA256.
     */
    public function verificarAssinatura(string $secret): bool
    {
        $hashCalculado = hash('sha256', self::payloadParaJson($this->payload));
        $assinaturaCalculada = hash_hmac('sha256', $hashCalculado, $secret);

        return hash_equals($this->hashSha256, $hashCalculado)
            && hash_equals($this->assinaturaSha256, $assinaturaCalculada);
    }

    /**
     * Serialização canónica determinística do payload (chaves ordenadas).
     *
     * @param  array<string, mixed>  $payload
     */
    public static function payloadParaJson(array $payload): string
    {
        ksort($payload);

        return json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
