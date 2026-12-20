<?php

declare(strict_types=1);

namespace App\Domain\Auth\Services;

use App\Domain\Auth\Entities\User;
use App\Domain\Auth\Repositories\UserRepositoryInterface;
use App\Domain\Shared\DomainException;

final class AuthService
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepo,
    ) {}

    public function login(string $email, string $password): ?User
    {
        $user = $this->userRepo->findByEmail($email);

        if (! $user) {
            return null;
        }

        if (! password_verify($password, $user->passwordHash)) {
            return null;
        }

        return $user;
    }

    public function createUser(string $name, string $email, string $password): User
    {
        $existing = $this->userRepo->findByEmail($email);
        if ($existing) {
            throw new DomainException('Email já cadastrado');
        }

        $hash = password_hash($password, PASSWORD_BCRYPT);

        return $this->userRepo->create($name, $email, $hash);
    }

    public function findById(string $id): ?User
    {
        return $this->userRepo->findById($id);
    }
}
