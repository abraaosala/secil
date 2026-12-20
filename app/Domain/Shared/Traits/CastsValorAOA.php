<?php

declare(strict_types=1);

namespace App\Domain\Shared\Traits;

use App\Domain\Shared\ValueObjects\ValorAOA;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;

final class CastsValorAOA implements CastsAttributes
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get($model, string $key, $value, array $attributes): ?ValorAOA
    {
        if ($value === null) {
            return null;
        }

        return ValorAOA::deCentavos((int) $value);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function set($model, string $key, $value, array $attributes): ?int
    {
        if ($value === null) {
            return null;
        }
        if ($value instanceof ValorAOA) {
            return $value->centavos;
        }
        if (is_numeric($value)) {
            return (int) $value;
        }

        return null;
    }
}
