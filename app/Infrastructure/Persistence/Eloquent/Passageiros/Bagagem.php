<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Passageiros;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class Bagagem extends Model
{
    use HasFactory;

    protected $table = 'bagagens';

    protected $fillable = [
        'passagem_id',
        'tipo',
        'peso_kg',
        'dimensoes',
        'etiqueta_rfid',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'peso_kg' => 'decimal:2',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function passagem(): BelongsTo
    {
        return $this->belongsTo(Passagem::class, 'passagem_id');
    }
}
