<?php

declare(strict_types=1);

namespace App\Domain\Auth\Repositories;

use App\Domain\Auth\Entities\User;
use App\Infrastructure\Persistence\Eloquent\Auth\User as EloquentUser;
use Carbon\CarbonImmutable;

final class EloquentUserRepository implements UserRepositoryInterface
{
    public function findById(string $id): ?User
    {
        $model = EloquentUser::find($id);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByEmail(string $email): ?User
    {
        $model = EloquentUser::where('email', strtolower(trim($email)))->first();

        return $model ? $this->toEntity($model) : null;
    }

    public function all(): array
    {
        return EloquentUser::orderBy('name')->get()->map(fn ($m) => $this->toEntity($m))->all();
    }

    public function create(string $name, string $email, string $passwordHash): User
    {
        $model = EloquentUser::create([
            'name' => $name,
            'email' => strtolower(trim($email)),
            'password' => $passwordHash,
        ]);

        return $this->toEntity($model->fresh());
    }

    private function toEntity(EloquentUser $model): User
    {
        return new User(
            id: (string) $model->id,
            name: (string) $model->name,
            email: (string) $model->email,
            passwordHash: (string) $model->password,
            createdAt: $model->created_at ? CarbonImmutable::parse($model->created_at) : null,
            updatedAt: $model->updated_at ? CarbonImmutable::parse($model->updated_at) : null,
        );
    }
}
