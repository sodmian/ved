<?php

namespace App\User\Domain\Policies;

use App\User\Domain\Model\User;

class UserPolicy
{
    public static function findAll(): bool
    {
        return auth()->user()?->f_isactived ?? false;
    }

    public static function findById(): bool
    {
        return auth()->user()?->f_isactived ?? false;
    }

    public static function findByEmail(): bool
    {
        return auth()->user()?->f_isactived ?? false;
    }

    public static function store(): bool
    {
        return auth()->user()?->is_admin ?? false;
    }

    public static function update(User $user): bool
    {
        return auth()->user()?->is_admin || auth()->user()?->id == $user->id;
    }

    public static function delete(): bool
    {
        return auth()->user()?->is_admin ?? false;
    }

    public static function getRandomAvatar(): bool
    {
        return true;
    }
}
