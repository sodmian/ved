<?php

namespace App\User\Domain\Factories;

use App\User\Domain\Model\User;
use App\User\Domain\Model\ValueObjects\Avatar;
use App\User\Domain\Model\ValueObjects\Email;
use App\User\Domain\Model\ValueObjects\Name;

class UserFactory
{
    public static function new(?array $attributes = null): User
    {
        $attributes = $attributes ?: [];

        $defaults = [
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'avatar' => null,
            'is_admin' => true,
            'is_active' => true,
        ];

        $attributes = array_replace($defaults, $attributes);

        return new User(
            id: null,
            name: new Name($attributes['name']),
            email: new Email($attributes['email']),
            avatar: new Avatar(
                binary_data: $attributes['avatar'],
                filename: null,
            ),
            is_admin: $attributes['is_admin'],
            is_active: $attributes['is_active'],
        );
    }
}
