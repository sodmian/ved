<?php

namespace App\User\Domain\Repositories;

use App\User\Domain\Model\User;
use App\User\Domain\Model\ValueObjects\Password;

interface UserRepositoryInterface
{
    public function findAll(): array;

    public function findById(int $userId): User;

    public function findByEmail(string $email): User;

    public function findByName(string $string): ?array;

    public function store(User $user, Password $password): User;

    public function update(User $user, Password $password): void;

    public function delete(int $user_id): void;
}
