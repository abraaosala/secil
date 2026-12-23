<?php

declare(strict_types=1);

namespace App\Core\Security;

use App\Core\Session\Session;

final class CsrfTokenManager
{
    public const string SESSION_KEY = '_csrf_token';

    public const string FIELD_NAME = '_token';

    public const string HEADER_NAME = 'X-CSRF-TOKEN';

    public function __construct(
        private readonly Session $session,
    ) {}

    public function token(): string
    {
        $token = $this->session->get(self::SESSION_KEY);

        if (! is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set(self::SESSION_KEY, $token);
        }

        return $token;
    }

    public function verify(?string $token): bool
    {
        if ($token === null || $token === '') {
            return false;
        }

        return hash_equals($this->token(), $token);
    }

    public function regenerate(): string
    {
        $token = bin2hex(random_bytes(32));
        $this->session->set(self::SESSION_KEY, $token);

        return $token;
    }

    public function field(): string
    {
        return '<input type="hidden" name="'.self::FIELD_NAME.'" value="'.htmlspecialchars($this->token(), ENT_QUOTES, 'UTF-8').'">';
    }
}
