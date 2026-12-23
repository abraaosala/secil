<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Checkin;

use App\Infrastructure\Persistence\Eloquent\Navios\Viagem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class RelatorioBordo extends Model
{
    protected $table = 'relatorios_bordo';

    protected $fillable = [
        'viagem_id',
        'codigo',
        'versao',
        'status',
        'payload_json',
        'hash_sha256',
        'assinatura_sha256',
        'gerado_por',
        'gerado_em',
        'enviado_em',
        'protocolo_inamar',
        'resposta_inamar',
        'erro_envio',
    ];

    protected function casts(): array
    {
        return [
            'versao' => 'integer',
            'gerado_em' => 'datetime',
            'enviado_em' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function viagem(): BelongsTo
    {
        return $this->belongsTo(Viagem::class, 'viagem_id');
    }
}
