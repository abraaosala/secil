<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Integrations;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $origem
 * @property string|null $evento_id
 * @property string|null $codigo_reserva
 * @property string $metodo
 * @property string $caminho
 * @property string|null $ip
 * @property string $status
 * @property int|null $http_status
 * @property string|null $payload
 * @property string|null $resposta
 * @property string|null $erro
 * @property int|null $reserva_id
 * @property int|null $passagem_id
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 *
 * @method static Builder<static> query()
 * @method static Builder<static> where($column, $operator = null, $value = null, $boolean = 'and')
 */
final class WebhookLog extends Model
{
    protected $table = 'webhook_logs';

    protected $fillable = [
        'origem',
        'evento_id',
        'codigo_reserva',
        'metodo',
        'caminho',
        'ip',
        'status',
        'http_status',
        'payload',
        'resposta',
        'erro',
        'reserva_id',
        'passagem_id',
    ];

    protected function casts(): array
    {
        return [
            'http_status' => 'integer',
            'reserva_id' => 'integer',
            'passagem_id' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}
