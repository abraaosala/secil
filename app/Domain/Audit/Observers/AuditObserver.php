<?php

declare(strict_types=1);

namespace App\Domain\Audit\Observers;

use App\Domain\Audit\Services\AuditLogService;
use Illuminate\Database\Eloquent\Model;

final class AuditObserver
{
    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    public function created(Model $model): void
    {
        $this->audit->registrar('create', $model, [], $this->attributes($model->getAttributes()));
    }

    public function updated(Model $model): void
    {
        $original = $this->attributes($model->getOriginal());
        $current = $this->attributes($model->getAttributes());

        $old = [];
        $new = [];
        foreach ($current as $key => $value) {
            if (($original[$key] ?? null) === $value) {
                continue;
            }

            $old[$key] = $original[$key] ?? null;
            $new[$key] = $value;
        }

        if ($old === []) {
            return;
        }

        $this->audit->registrar('update', $model, $old, $new);
    }

    public function deleted(Model $model): void
    {
        $this->audit->registrar('delete', $model, $this->attributes($model->getOriginal()), []);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function attributes(array $attributes): array
    {
        unset($attributes['id'], $attributes['created_at'], $attributes['updated_at']);

        return $attributes;
    }
}
