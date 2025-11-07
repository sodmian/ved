<?php

namespace App\User\Domain\Repositories;

use App\User\Domain\Model\ValueObjects\Avatar;

interface AvatarRepositoryInterface
{
    public function getRandomAvatar(?string $url = null): Avatar;

    public function storeAvatarFile(Avatar $avatar): ?string;

    public function retrieveAvatarFile(Avatar $avatar): ?string;

    public function deleteAvatarFile(Avatar $avatar): void;
}
