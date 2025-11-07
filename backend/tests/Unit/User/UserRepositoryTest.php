<?php

declare(strict_types=1);

namespace Tests\Unit\User;

use App\User\Domain\Repositories\UserRepositoryInterface;
use Illuminate\Support\Str;
use Tests\TestCase;

class UserRepositoryTest extends TestCase
{
    private readonly UserRepositoryInterface $userRepository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->userRepository = app(UserRepositoryInterface::class);
    }

    public function testSearchByName(): void
    {
        $user = $this->getRandomUser();
        $searchStr = Str::lower(Str::substr($user->f_name1, 0, 3));

        $users = $this->userRepository->searchByName($searchStr);

        $this->assertArrayHasKey(0, [
            'id',
            'fullName',
            'shortName',
            'suggestName',
        ]);
    }
}
