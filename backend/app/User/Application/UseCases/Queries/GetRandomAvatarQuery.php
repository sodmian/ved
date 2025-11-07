<?php

namespace App\User\Application\UseCases\Queries;

use App\Common\Domain\QueryInterface;
use App\User\Domain\Policies\UserPolicy;
use App\User\Domain\Repositories\AvatarRepositoryInterface;

class GetRandomAvatarQuery implements QueryInterface
{
    private AvatarRepositoryInterface $avatarRepository;

    public function __construct()
    {
        $this->avatarRepository = app(AvatarRepositoryInterface::class);
    }

    public function handle(): ?string
    {
        authorize('getRandomAvatar', UserPolicy::class);

        return $this->avatarRepository->getRandomAvatar()->binary_data;
    }
}
