<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Navios;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class RequisitoTripulacaoMinima extends Model
{
    use HasFactory;

    protected $table = 'tripulacao_minima';

    protected $fillable = [
        'navio_id',
        'cargo',
        'quantidade_minima',
        'obrigatorio_inamar',
    ];

    protected function casts(): array
    {
        return [
            'navio_id' => 'integer',
            'quantidade_minima' => 'integer',
            'obrigatorio_inamar' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function navio(): BelongsTo
    {
        return $this->belongsTo(Navio::class, 'navio_id');
    }
}
