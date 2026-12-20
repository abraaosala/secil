<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Navios;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class TripulacaoEmbarcada extends Model
{
    use HasFactory;

    protected $table = 'tripulacao_embarcada';

    protected $fillable = [
        'viagem_id',
        'navio_id',
        'cargo',
        'nome_completo',
        'numero_registro',
        'documento_tipo',
        'documento_numero',
        'documento_validade',
        'validado_inamar',
        'validado_em',
        'validado_por',
    ];

    protected function casts(): array
    {
        return [
            'viagem_id' => 'integer',
            'navio_id' => 'integer',
            'documento_validade' => 'date',
            'validado_inamar' => 'boolean',
            'validado_em' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function viagem(): BelongsTo
    {
        return $this->belongsTo(Viagem::class, 'viagem_id');
    }

    public function navio(): BelongsTo
    {
        return $this->belongsTo(Navio::class, 'navio_id');
    }
}
