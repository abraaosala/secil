<?php

declare(strict_types=1);

namespace App\Domain\Shared\Traits;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasTimestamps as EloquentHasTimestamps;

trait HasTimestamps
{
    use EloquentHasTimestamps;

    /**
     * The format for storing timestamps.
     */
    protected string $dateFormat = 'Y-m-d H:i:s';

    /**
     * Prepare a date for array / JSON serialization.
     */
    protected function serializeDate(\DateTimeInterface $date): string
    {
        return $date->format($this->dateFormat);
    }

    /**
     * Get the value of the model's created_at timestamp.
     */
    public function getCreatedAt(): ?CarbonImmutable
    {
        $createdAt = $this->getAttribute('created_at');

        if ($createdAt instanceof CarbonImmutable) {
            return $createdAt;
        }

        if ($createdAt instanceof \DateTime) {
            return CarbonImmutable::instance($createdAt);
        }

        return null;
    }

    /**
     * Get the value of the model's updated_at timestamp.
     */
    public function getUpdatedAt(): ?CarbonImmutable
    {
        $updatedAt = $this->getAttribute('updated_at');

        if ($updatedAt instanceof CarbonImmutable) {
            return $updatedAt;
        }

        if ($updatedAt instanceof \DateTime) {
            return CarbonImmutable::instance($updatedAt);
        }

        return null;
    }
}
