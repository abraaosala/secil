<?php

declare(strict_types=1);

namespace App\Domain\Checkin\ValueObjects;

use Illuminate\Http\Request;

/**
 * Contexto operacional de uma acção de check-in/check-out para auditoria.
 * Responde a: quem, quando, em que terminal e com que motivo.
 */
final readonly class CheckinContexto
{
    public function __construct(
        public string $origem = 'terminal',
        public ?string $terminal = null,
        public ?string $usuarioId = null,
        public ?string $operador = null,
        public ?string $motivo = null,
        public ?string $ip = null,
    ) {}

    public static function paraTerminal(Request $request): self
    {
        $terminal = $request->header('X-Terminal-Id')
            ?: $request->input('terminal');

        $session = $request->hasSession() ? $request->session() : null;

        return new self(
            origem: 'terminal',
            terminal: self::limparTexto(is_scalar($terminal) ? (string) $terminal : null, 60) ?? 'TERMINAL-WEB',
            usuarioId: $session?->get('user_id') !== null ? (string) $session->get('user_id') : null,
            operador: self::limparTexto($session?->get('user_name') !== null ? (string) $session->get('user_name') : null, 180) ?? 'Operador de Terminal',
            motivo: null,
            ip: self::limparIp($request->ip()),
        );
    }

    public static function paraAdmin(Request $request, ?string $motivo = null): self
    {
        $session = $request->hasSession() ? $request->session() : null;

        return new self(
            origem: 'admin',
            terminal: 'ADMIN-WEB',
            usuarioId: $session?->get('user_id') !== null ? (string) $session->get('user_id') : null,
            operador: self::limparTexto($session?->get('user_name') !== null ? (string) $session->get('user_name') : null, 180) ?? 'Administrador',
            motivo: $motivo,
            ip: self::limparIp($request->ip()),
        );
    }

    public static function paraJob(string $motivo): self
    {
        return new self(
            origem: 'job',
            terminal: 'SISTEMA',
            operador: 'Processo Automático',
            motivo: $motivo,
        );
    }

    public function comMotivo(string $motivo): self
    {
        return new self(
            origem: $this->origem,
            terminal: $this->terminal,
            usuarioId: $this->usuarioId,
            operador: $this->operador,
            motivo: $motivo,
            ip: $this->ip,
        );
    }

    private static function limparTexto(?string $valor, int $limite): ?string
    {
        if ($valor === null) {
            return null;
        }

        $limpo = trim($valor);

        if ($limpo === '') {
            return null;
        }

        return mb_substr($limpo, 0, $limite);
    }

    private static function limparIp(?string $ip): ?string
    {
        if ($ip === null || $ip === '') {
            return null;
        }

        return mb_substr($ip, 0, 45);
    }
}
