<?php

declare(strict_types=1);

namespace App\Domain\Relatorios\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;

final class FiltrosRelatorio
{
    /**
     * Aplica filtros comuns de data, navio, rota e (opcionalmente) forma de pagamento.
     * Valores inválidos são ignorados em vez de propagar exceções ao utilizador.
     *
     * @param  array<string, mixed>  $filtros
     */
    public static function aplicar(Builder $query, array $filtros, string $colunaData, bool $comFormaPagamento = false): void
    {
        $inicio = self::data((string) ($filtros['de'] ?? ''));
        if ($inicio !== null) {
            $query->where($colunaData, '>=', $inicio->startOfDay()->format('Y-m-d H:i:s'));
        }

        $fim = self::data((string) ($filtros['ate'] ?? ''));
        if ($fim !== null) {
            $query->where($colunaData, '<=', $fim->endOfDay()->format('Y-m-d H:i:s'));
        }

        foreach ([
            'navio_id' => 'viagens.navio_id',
            'porto_origem_id' => 'viagens.porto_origem_id',
            'porto_destino_id' => 'viagens.porto_destino_id',
        ] as $chave => $coluna) {
            $valor = trim((string) ($filtros[$chave] ?? ''));
            if ($valor !== '' && ctype_digit($valor)) {
                $query->where($coluna, (int) $valor);
            }
        }

        if ($comFormaPagamento) {
            $forma = trim((string) ($filtros['forma_pagamento'] ?? ''));
            if ($forma !== '') {
                $query->where('reservas.forma_pagamento', $forma);
            }
        }
    }

    private static function data(string $valor): ?CarbonImmutable
    {
        $texto = trim($valor);
        if ($texto === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($texto);
        } catch (\Throwable) {
            return null;
        }
    }
}
