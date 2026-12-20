<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Passageiros;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Passagem extends Model
{
    use HasFactory;

    protected $table = 'passagens';

    protected $fillable = [
        'reserva_id',
        'passageiro_id',
        'partida_id',
        'classe',
        'assento_camarote',
        'tarifa_id',
        'status',
        'qr_code',
        'documento_usado_id',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function reserva(): BelongsTo
    {
        return $this->belongsTo(Reserva::class, 'reserva_id');
    }

    public function passageiro(): BelongsTo
    {
        return $this->belongsTo(Passageiro::class, 'passageiro_id');
    }

    public function bagagens(): HasMany
    {
        return $this->hasMany(Bagagem::class, 'passagem_id');
    }

    public function documentoUsado(): BelongsTo
    {
        return $this->belongsTo(DocumentoPax::class, 'documento_usado_id');
    }
}
