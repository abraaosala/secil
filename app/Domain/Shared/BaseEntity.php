<?php

declare(strict_types=1);

namespace App\Domain\Shared;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Support\Arrayable;

abstract class BaseEntity implements Arrayable
{
    public function __construct(
        public readonly ?string $id = null,
        public readonly ?CarbonImmutable $createdAt = null,
        public readonly ?CarbonImmutable $updatedAt = null,
    ) {}

    public function toArray(): array
    {
        $data = [];
        foreach ((new \ReflectionClass($this))->getProperties(\ReflectionProperty::IS_PUBLIC) as $prop) {
            $data[$prop->getName()] = $prop->getValue($this);
        }

        return $data;
    }
}
