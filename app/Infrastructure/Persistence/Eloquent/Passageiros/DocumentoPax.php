<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Passageiros;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class DocumentoPax extends Model
{
    use HasFactory;

    protected $table = 'documentos_pax';

    protected $fillable = [
        'passageiro_id',
        'tipo',
        'numero',
        'data_emissao',
        'data_validade',
        'orgao_emissor',
        'arquivo_path',
        'verificado',
    ];

    protected function casts(): array
    {
        return [
            'data_emissao' => 'date',
            'data_validade' => 'date',
            'verificado' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function passageiro(): BelongsTo
    {
        return $this->belongsTo(Passageiro::class, 'passageiro_id');
    }
}
