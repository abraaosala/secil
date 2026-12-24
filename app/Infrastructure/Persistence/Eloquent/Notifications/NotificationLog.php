<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Notifications;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $canal
 * @property string $template
 * @property string $destinatario
 * @property string|null $assunto
 * @property string $mensagem
 * @property string $status
 * @property string $modo
 * @property string|null $referencia_tipo
 * @property int|null $referencia_id
 * @property int $tentativas
 * @property string|null $resposta
 * @property string|null $erro
 * @property CarbonInterface|null $enviado_em
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 *
 * @method static Builder<static> query()
 * @method static Builder<static> where($column, $operator = null, $value = null, $boolean = 'and')
 */
final class NotificationLog extends Model
{
    protected $table = 'notification_logs';

    protected $fillable = [
        'canal',
        'template',
        'destinatario',
        'assunto',
        'mensagem',
        'status',
        'modo',
        'referencia_tipo',
        'referencia_id',
        'tentativas',
        'resposta',
        'erro',
        'enviado_em',
    ];

    protected function casts(): array
    {
        return [
            'referencia_id' => 'integer',
            'tentativas' => 'integer',
            'enviado_em' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}
