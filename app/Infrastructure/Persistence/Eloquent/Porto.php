<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

final class Porto extends Model
{
    use HasFactory;

    protected $table = 'portos';

    protected $fillable = [
        'codigo_un_locode',
        'nome',
        'cidade',
        'provincia',
        'latitude',
        'longitude',
        'terminal_passageiros',
        'terminal_carga',
        'ativo',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'terminal_passageiros' => 'boolean',
            'terminal_carga' => 'boolean',
            'ativo' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function scopeAtivos($query)
    {
        return $query->where('ativo', true);
    }

    public function scopeComTerminalPassageiros($query)
    {
        return $query->where('terminal_passageiros', true);
    }
}
