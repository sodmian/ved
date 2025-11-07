<?php

namespace App\Auth\Application;

use App\Auth\Domain\AuthInterface;
use App\Auth\Domain\Exceptions\UserIsLockedException;
use App\User\Application\Mappers\UserMapper;
use App\User\Domain\Model\User;
use App\User\Domain\Repositories\AvatarRepositoryInterface;
use App\User\Infrastructure\EloquentModels\UserEloquentModel;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Log;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Facades\JWTAuth as TymonJWTAuth;

class JWTAuth implements AuthInterface
{
    public function __construct(protected AvatarRepositoryInterface $avatarRepository)
    {
    }

    /**
     * @throws AuthenticationException
     * @throws UserIsLockedException
     */
    public function login(array $credentials): string
    {
        /** @var UserEloquentModel $user */
        $user = UserEloquentModel::query()
            ->where('email', $credentials['email'])
            ->first();

        if (!$user) {
            throw new AuthenticationException();
        }

        if (!$user->is_active) {
            throw new UserIsLockedException();
        }

        $token = auth()->attempt($credentials);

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
        return UserMapper::fromAuth(auth()->user());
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
