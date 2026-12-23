<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Checkin;

use App\Infrastructure\Persistence\Eloquent\Navios\Viagem;
use App\Infrastructure\Persistence\Eloquent\Passageiros\Passagem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class AlertaOperacional extends Model
{
    protected $table = 'alertas_operacionais';

    protected $fillable = [
        'tipo',
        'severidade',
        'status',
        'viagem_id',
        'passagem_id',
        'relatorio_id',
        'titulo',
        'mensagem',
        'resolvida_em',
        'resolvida_por',
    ];

    protected function casts(): array
    {
        return [
            'resolvida_em' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function viagem(): BelongsTo
    {
        return $this->belongsTo(Viagem::class, 'viagem_id');
    }

    public function passagem(): BelongsTo
    {
        return $this->belongsTo(Passagem::class, 'passagem_id');
    }

    public function relatorio(): BelongsTo
    {
        return $this->belongsTo(RelatorioBordo::class, 'relatorio_id');
    }
}
