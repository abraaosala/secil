<?php

declare(strict_types=1);

namespace App\Domain\Audit\Services;

use App\Infrastructure\Persistence\Eloquent\Audit\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

final class AuditLogService
{
    private const array SENSITIVE_FIELDS = [
        'password',
        'password_confirmation',
        'password_hash',
        '_token',
        'remember_token',
        'assinatura',
        'secret',
        'token',
        'api_key',
    ];

    /**
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     */
    public function registrar(string $action, Model $model, array $oldValues = [], array $newValues = []): ?AuditLog
    {
        $oldValues = $this->sanitize($oldValues);
        $newValues = $this->sanitize($newValues);

        if ($action === 'update' && $oldValues === $newValues) {
            return null;
        }

        $userId = null;
        if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['user_id']) && is_numeric($_SESSION['user_id'])) {
            $userId = (int) $_SESSION['user_id'];
        }

        $ip = null;
        $userAgent = null;
        if (isset($GLOBALS['container']) && $GLOBALS['container']->bound('request')) {
            $request = $GLOBALS['container']->make('request');
            if ($request instanceof Request) {
                $ip = substr($request->ip() ?? '', 0, 45) ?: null;
                $userAgent = substr((string) $request->userAgent(), 0, 255) ?: null;
            }
        }

        $log = new AuditLog;
        $log->fill([
            'user_id' => $userId,
            'action' => $action,
            'model' => $model::class,
            'model_id' => (int) $model->getKey(),
            'old_values' => $oldValues === [] ? null : $oldValues,
            'new_values' => $newValues === [] ? null : $newValues,
            'ip' => $ip,
            'user_agent' => $userAgent,
        ]);
        $log->save();

        return $log;
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function sanitize(array $values): array
    {
        foreach ($values as $key => $value) {
            if (in_array(strtolower((string) $key), self::SENSITIVE_FIELDS, true)) {
                $values[$key] = '[REDACTED]';
            }
        }

        return $values;
    }
}
