<?php

namespace App\User\Application\UseCases\Commands;

use App\Common\Domain\CommandInterface;
use App\User\Domain\Model\User;
use App\User\Domain\Model\ValueObjects\Password;
use App\User\Domain\Policies\UserPolicy;
use App\User\Domain\Repositories\AvatarRepositoryInterface;
use App\User\Domain\Repositories\UserRepositoryInterface;

class UpdateUserCommand implements CommandInterface
{
    private UserRepositoryInterface $repository;

    private AvatarRepositoryInterface $avatarRepository;

    public function __construct(
        private readonly User $user,
        private readonly Password $password
    ) {
        $this->repository = app(UserRepositoryInterface::class);
        $this->avatarRepository = app(AvatarRepositoryInterface::class);
    }

    public function execute(): void
    {
        authorize('update', UserPolicy::class, ['user' => $this->user]);

        $avatar = $this->user->avatar;
        if ($avatar->hasBinaryData()) {
            $filename = $this->avatarRepository->storeAvatarFile($avatar);
            $this->user->setAvatar($avatar->binary_data, $filename);
            $oldUser = $this->repository->findById($this->user->id);
            $this->avatarRepository->deleteAvatarFile($oldUser->avatar);
        }

        $this->repository->update($this->user, $this->password);
    }
}
