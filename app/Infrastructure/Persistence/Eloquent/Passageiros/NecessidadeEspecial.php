<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Passageiros;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class NecessidadeEspecial extends Model
{
    use HasFactory;

    protected $table = 'necessidades_especiais';

    protected $fillable = [
        'passageiro_id',
        'tipo',
        'descricao',
        'assistencia_necessaria',
    ];

    protected function casts(): array
    {
        return [
            'assistencia_necessaria' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function passageiro(): BelongsTo
    {
        return $this->belongsTo(Passageiro::class, 'passageiro_id');
    }
}
