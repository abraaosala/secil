<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Checkin;

use App\Infrastructure\Persistence\Eloquent\Navios\Viagem;
use App\Infrastructure\Persistence\Eloquent\Passageiros\Passagem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class AuditoriaCheckin extends Model
{
    protected $table = 'checkin_auditorias';

    protected $fillable = [
        'passagem_id',
        'viagem_id',
        'acao',
        'origem',
        'terminal',
        'usuario_id',
        'operador',
        'status_anterior',
        'status_novo',
        'documento_id',
        'motivo',
        'ip',
        'metadata_json',
        'ocorrido_em',
    ];

    protected function casts(): array
    {
        return [
            'ocorrido_em' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function passagem(): BelongsTo
    {
        return $this->belongsTo(Passagem::class, 'passagem_id');
    }

    public function viagem(): BelongsTo
    {
        return $this->belongsTo(Viagem::class, 'viagem_id');
    }
}
