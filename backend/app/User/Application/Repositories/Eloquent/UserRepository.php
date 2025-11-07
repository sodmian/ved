<?php

namespace App\User\Application\Repositories\Eloquent;

use App\User\Application\Mappers\UserMapper;
use App\User\Application\Resources\UserResource;
use App\User\Domain\Model\User;
use App\User\Domain\Model\ValueObjects\Password;
use App\User\Domain\Repositories\UserRepositoryInterface;
use App\User\Infrastructure\EloquentModels\UserLegacyEloquentModel;
use Illuminate\Support\Facades\DB;

class UserRepository implements UserRepositoryInterface
{
    public function findAll(): array
    {
        $users = [];
        foreach (UserLegacyEloquentModel::all()->sortBy('f_name1') as $userEloquent) {
            if ($userEloquent->f_login) {
                $users[] = UserMapper::fromEloquent($userEloquent);
            }
        }

        return $users;
    }

    public function findById(int $userId): User
    {
        /** @var UserLegacyEloquentModel $userEloquent */
        $userEloquent = UserLegacyEloquentModel::query()->findOrFail($userId);

        return UserMapper::fromEloquent($userEloquent);
    }

    public function findByName(string $string): ?array
    {
        $users = UserLegacyEloquentModel::query()
            ->where(DB::raw("concat(f_name1, ' ', f_name2, ' ', f_name3)"), 'like', '%'.$string.'%')
            ->orderByRaw("concat(f_name1, ' ', f_name2, ' ', f_name3)")
            ->get()
            ->toArray();

        return UserResource::collection($users)->resolve();
    }

    public function findByEmail(string $email): User
    {
        /** @var UserLegacyEloquentModel $userEloquent */
        $userEloquent = UserLegacyEloquentModel::query()
            ->where('email', $email)
            ->firstOrFail();

        return UserMapper::fromEloquent($userEloquent);
    }

    public function store(User $user, Password $password): User
    {
        $userEloquent = UserMapper::toEloquent($user);
        $userEloquent->password = $password->value;
        $userEloquent->save();

        return UserMapper::fromEloquent($userEloquent);
    }

    public function update(User $user, Password $password): void
    {
        $userEloquent = UserMapper::toEloquent($user);
        if ($password->isNotEmpty()) {
            $userEloquent->password = $password->value;
        }
        $userEloquent->save();
    }

    public function delete(int $user_id): void
    {
        $userEloquent = UserLegacyEloquentModel::query()->findOrFail($user_id);
        $userEloquent->delete();
    }
}
