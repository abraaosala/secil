<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Navios;

use App\Infrastructure\Persistence\Eloquent\Passageiros\Passagem;
use App\Infrastructure\Persistence\Eloquent\Porto;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Viagem extends Model
{
    use HasFactory;

    protected $table = 'viagens';

    protected $fillable = [
        'codigo',
        'navio_id',
        'porto_origem_id',
        'porto_destino_id',
        'data_partida',
        'data_chegada_prevista',
        'data_chegada_real',
        'status',
        'tarifa_economica_centavos',
        'tarifa_executiva_centavos',
        'observacoes',
    ];

    protected function casts(): array
    {
        return [
            'navio_id' => 'integer',
            'porto_origem_id' => 'integer',
            'porto_destino_id' => 'integer',
            'data_partida' => 'datetime',
            'data_chegada_prevista' => 'datetime',
            'data_chegada_real' => 'datetime',
            'tarifa_economica_centavos' => 'integer',
            'tarifa_executiva_centavos' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function navio(): BelongsTo
    {
        return $this->belongsTo(Navio::class, 'navio_id');
    }

    public function portoOrigem(): BelongsTo
    {
        return $this->belongsTo(Porto::class, 'porto_origem_id');
    }

    public function portoDestino(): BelongsTo
    {
        return $this->belongsTo(Porto::class, 'porto_destino_id');
    }

    public function passagens(): HasMany
    {
        return $this->hasMany(Passagem::class, 'partida_id');
    }

    public function tripulacao(): HasMany
    {
        return $this->hasMany(TripulacaoEmbarcada::class, 'viagem_id');
    }
}
