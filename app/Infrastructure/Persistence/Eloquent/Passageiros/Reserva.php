<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Passageiros;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property string $codigo_reserva
 */
final class Reserva extends Model
{
    use HasFactory;

    protected $table = 'reservas';

    protected $fillable = [
        'codigo_reserva',
        'passageiro_id',
        'partida_id',
        'status',
        'data_reserva',
        'valor_total_centavos',
        'forma_pagamento',
        'expira_em',
    ];

    protected function casts(): array
    {
        return [
            'data_reserva' => 'datetime',
            'expira_em' => 'datetime',
            'valor_total_centavos' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function passageiro(): BelongsTo
    {
        return $this->belongsTo(Passageiro::class, 'passageiro_id');
    }

    public function passagem(): HasOne
    {
        return $this->hasOne(Passagem::class, 'reserva_id');
    }
}
