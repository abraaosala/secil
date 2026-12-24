<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Support;

final class SmtpDsn
{
    /** @param array<string, mixed> $config */
    public static function make(array $config): string
    {
        $host = trim((string) ($config['smtp_host'] ?? ''));
        $port = (int) ($config['smtp_port'] ?? 587);
        $encryption = strtolower(trim((string) ($config['smtp_encryption'] ?? 'tls')));
        $scheme = in_array($encryption, ['ssl', 'smtps'], true) ? 'smtps' : 'smtp';
        $user = trim((string) ($config['smtp_user'] ?? ''));
        $pass = trim((string) ($config['smtp_password'] ?? ''));
        $auth = $user !== '' ? rawurlencode($user).($pass !== '' ? ':'.rawurlencode($pass) : '').'@' : '';

        $dsn = $scheme.'://'.$auth.$host.':'.$port;
        if ($scheme === 'smtp' && in_array($encryption, ['tls', 'starttls'], true)) {
            $dsn .= '?encryption=tls';
        }

        return $dsn;
    }
}
