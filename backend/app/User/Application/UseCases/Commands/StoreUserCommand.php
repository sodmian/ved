<?php

namespace App\User\Application\UseCases\Commands;

use App\Common\Domain\CommandInterface;
use App\User\Application\Exceptions\EmailAlreadyUsedException;
use App\User\Domain\Model\User;
use App\User\Domain\Model\ValueObjects\Password;
use App\User\Domain\Policies\UserPolicy;
use App\User\Domain\Repositories\AvatarRepositoryInterface;
use App\User\Domain\Repositories\UserRepositoryInterface;
use App\User\Infrastructure\EloquentModels\UserLegacyEloquentModel;

class StoreUserCommand implements CommandInterface
{
    private UserRepositoryInterface $repository;

    private AvatarRepositoryInterface $avatarRepository;

    public function __construct(
        private readonly User $user,
        private readonly Password $password,
    ) {
        $this->repository = app(UserRepositoryInterface::class);
        $this->avatarRepository = app(AvatarRepositoryInterface::class);
    }

    public function execute(): User
    {
        authorize('store', UserPolicy::class);
        if (
            UserLegacyEloquentModel::query()
                ->where('email', $this->user->email)
                ->exists()
        ) {
            throw new EmailAlreadyUsedException();
        }

        $avatar = $this->user->avatar;
        if ($avatar->hasBinaryData()) {
            $filename = $this->avatarRepository->storeAvatarFile($avatar);
            $this->user->setAvatar($avatar->binary_data, $filename);
        }

        return $this->repository->store($this->user, $this->password);
    }
}
