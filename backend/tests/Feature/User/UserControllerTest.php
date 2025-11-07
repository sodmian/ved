<?php

declare(strict_types=1);

namespace Tests\Feature\User;

use Illuminate\Support\Str;
use Tests\TestCase;

final class UserControllerTest extends TestCase
{
    public function testSearchSuccess(): void
    {
        $user = $this->getRandomUser();
        $searchStr = Str::lower(Str::substr($user->f_name1, 0, 3));

        $response = $this
            ->withHeaders(['Authorization' => $this->getBearerToken()])
            ->getJson(
                route('user.search', [
                    'name' => $searchStr,
                ])
            );

        $response->assertStatus(200)
            ->assertJsonStructure([
                '*' => [
                    'id',
                    'fullName',
                    'shortName',
                    'suggestName',
                ]
            ]);
    }
}
