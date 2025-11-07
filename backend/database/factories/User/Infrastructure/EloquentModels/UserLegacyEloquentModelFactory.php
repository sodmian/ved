<?php

declare(strict_types=1);

namespace Database\Factories\User\Infrastructure\EloquentModels;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\User\Infrastructure\EloquentModels\UserLegacyEloquentModel;

final class UserLegacyEloquentModelFactory extends Factory
{
    protected $model = UserLegacyEloquentModel::class;
    public function definition()
    {
        return [
            'f_login' => fake()->email,
            'f_password' => fake()->password,
            'f_name1' => fake()->firstName,
            'f_name2' => fake()->lastName,
            'f_isadmin' => false,
            'f_isactived' => true,
        ];
    }
}
