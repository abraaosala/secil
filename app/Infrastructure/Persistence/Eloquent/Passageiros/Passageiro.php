<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Passageiros;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Passageiro extends Model
{
    use HasFactory;

    protected $table = 'passageiros';

    protected $fillable = [
        'nome_completo',
        'data_nascimento',
        'telefone',
        'email',
        'nacionalidade',
        'necessidades_especiais_json',
    ];

    protected function casts(): array
    {
        return [
            'data_nascimento' => 'date',
            'necessidades_especiais_json' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function documentos(): HasMany
    {
        return $this->hasMany(DocumentoPax::class, 'passageiro_id');
    }

    public function reservas(): HasMany
    {
        return $this->hasMany(Reserva::class, 'passageiro_id');
    }

    public function passagens(): HasMany
    {
        return $this->hasMany(Passagem::class, 'passageiro_id');
    }

    public function necessidadesEspeciais(): HasMany
    {
        return $this->hasMany(NecessidadeEspecial::class, 'passageiro_id');
    }
}
