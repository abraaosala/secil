<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Navios;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Navio extends Model
{
    use HasFactory;

    protected $table = 'navios';

    protected $fillable = [
        'nome',
        'imo',
        'bandeira',
        'tipo',
        'capacidade_passageiros',
        'capacidade_tripulacao',
        'comprimento_m',
        'largura_m',
        'calado_m',
        'ano_construcao',
        'status',
        'observacoes',
    ];

    protected function casts(): array
    {
        return [
            'capacidade_passageiros' => 'integer',
            'capacidade_tripulacao' => 'integer',
            'comprimento_m' => 'decimal:2',
            'largura_m' => 'decimal:2',
            'calado_m' => 'decimal:2',
            'ano_construcao' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function viagens(): HasMany
    {
        return $this->hasMany(Viagem::class, 'navio_id');
    }

    public function requisitosTripulacao(): HasMany
    {
        return $this->hasMany(RequisitoTripulacaoMinima::class, 'navio_id');
    }

    public function tripulacaoEmbarcada(): HasMany
    {
        return $this->hasMany(TripulacaoEmbarcada::class, 'navio_id');
    }
}
