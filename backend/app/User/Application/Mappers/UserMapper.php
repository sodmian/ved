<?php

namespace App\User\Application\Mappers;

use App\User\Domain\Model\User;
use App\User\Domain\Model\ValueObjects\Avatar;
use App\User\Domain\Model\ValueObjects\Email;
use App\User\Domain\Model\ValueObjects\Name;
use App\User\Infrastructure\EloquentModels\UserLegacyEloquentModel;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;

class UserMapper
{
    public static function fromRequest(
        Request $request,
        ?int $user_id = null,
    ): User {
        return new User(
            id: $user_id,
            name: new Name($request->string('name')),
            email: new Email($request->string('email')),
            avatar: new Avatar(
                binary_data: $request->string('avatar'),
                filename: null,
            ),
            is_admin: $request->boolean('is_admin', false),
            is_active: $request->boolean('is_active', true),
        );
    }

    public static function fromEloquent(UserLegacyEloquentModel $userEloquent): User
    {
        return new User(
            id: $userEloquent->f_id,
            name: new Name("$userEloquent->f_name1 $userEloquent->f_name2"),
            email: new Email($userEloquent->f_login),
            is_admin: $userEloquent->f_isadmin,
            is_active: $userEloquent->f_isactived,
        );
    }

    public static function fromAuth(Authenticatable $userEloquent): User
    {
        /** @var User $user */
        $user = $userEloquent;

        $avatar = new Avatar(
            binary_data: null,
            filename: $user->avatar,
        );

        return new User(
            id: $user->id,
            name: new Name($user->name),
            email: new Email($user->email),
            avatar: $avatar,
            is_admin: $user->is_admin,
            is_active: $user->is_active,
        );
    }

    public static function fromLegacyAuth(Authenticatable $userEloquent): User
    {
        /** @var UserLegacyEloquentModel $user */
        $user = $userEloquent;

        return new User(
            id: $user->f_id,
            name: new Name("$user->f_name1 $user->f_name2"),
            email: new Email($user->f_login),
            is_admin: $user->f_isadmin,
            is_active: $user->f_isactived,
        );
    }

    public static function toEloquent(User $user): UserLegacyEloquentModel
    {
        $userEloquent = new UserLegacyEloquentModel();
        if ($user->id) {
            $userEloquent = UserLegacyEloquentModel::query()->findOrFail($user->id);
        }
        $userEloquent->name = $user->name;
        $userEloquent->email = $user->email;
        $userEloquent->avatar = $user->avatar->filename;
        $userEloquent->is_admin = $user->is_admin;
        $userEloquent->is_active = $user->is_active;

        return $userEloquent;
    }
}
