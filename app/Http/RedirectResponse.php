<?php

declare(strict_types=1);

namespace App\Http;

use Illuminate\Http\Request;

/**
 * RedirectResponse compatible with the lightweight session implementation.
 *
 * Laravel's withInput() relies on Illuminate\Session\Store being attached to
 * the response by the StartSession middleware, which this framework does not
 * have. We persist old inputs through our own FlashService instead.
 */
final class RedirectResponse extends \Illuminate\Http\RedirectResponse
{
    public function withInput(?array $input = null): static
    {
        $request = request();

        $data = $input ?? ($request instanceof Request
            ? $request->except(['_token', 'password', 'password_confirmation'])
            : []);

        flash()->setOldInput($data);

        return $this;
    }
}
