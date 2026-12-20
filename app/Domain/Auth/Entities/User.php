<?php

declare(strict_types=1);

namespace App\Domain\Auth\Entities;

use App\Domain\Shared\BaseEntity;
use Carbon\CarbonImmutable;

final class User extends BaseEntity
{
    public function __construct(
        ?string $id,
        public readonly string $name,
        public readonly string $email,
        public readonly string $passwordHash,
        ?CarbonImmutable $createdAt = null,
        ?CarbonImmutable $updatedAt = null,
    ) {
        parent::__construct($id, $createdAt, $updatedAt);
    }
}
