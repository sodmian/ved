<?php

namespace App\Auth\Application;

use App\Auth\Domain\Exceptions\UserIsLockedException;
use App\User\Application\Mappers\UserMapper;
use App\User\Domain\Model\User;
use App\User\Infrastructure\EloquentModels\UserLegacyEloquentModel;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Log;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Facades\JWTAuth as TymonJWTAuth;

class LegacyAuth extends JWTAuth
{
    /**
     * @throws AuthenticationException
     * @throws UserIsLockedException
     */
    public function login(array $credentials): string
    {
        /** @var UserLegacyEloquentModel $user */
        $user = UserLegacyEloquentModel::query()
            ->where('f_login', $credentials['email'])
            ->first();

        if (!$user) {
            throw new AuthenticationException();
        }

        if (!$user->f_isactived) {
            throw new UserIsLockedException();
        }

        $token = auth()->attempt(['f_login' => $credentials['email'], 'password' => $credentials['password']]);

        if (!$token) {
            throw new AuthenticationException();
        }

        return $token;
    }

    public function logout(): void
    {
        auth()->logout();
    }

    public function me(): User
    {
        return UserMapper::fromLegacyAuth(auth()->user());
    }

    public function refresh(): string
    {
        try {
            return TymonJWTAuth::parseToken()->refresh();
        } catch (JWTException $e) {
            Log::error($e->getMessage());
            throw new AuthenticationException($e->getMessage());
        }
    }
}
