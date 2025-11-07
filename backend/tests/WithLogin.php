<?php

namespace Tests;

use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Testing\TestResponse;
use App\User\Application\Mappers\UserMapper;
use App\User\Domain\Factories\UserFactory;

trait WithLogin
{
    use WithFaker;

    /**
     * Create a new user instance.
     */
    protected function validCredentials(array $attributes = null): array
    {
        $password = $this->faker->password(8);
        $user = UserFactory::new($attributes);
        $userEloquent = UserMapper::toEloquent($user);

        $userEloquent->password = $password;
        $userEloquent->save();

        return [
            'id' => $userEloquent->id,
            'email' => $user->email,
            'password' => $password,
        ];
    }

    protected function newLoggedAdmin(): array
    {
        $credentials = $this->validCredentials(['is_admin' => true]);
        $response = $this->post('/api/auth/login', $credentials);

        return ['token' => $this->getToken($response), ...$credentials];
    }

    protected function newLoggedUser(): array
    {
        $credentials = $this->validCredentials(['is_admin' => false]);
        $response = $this->post('/api/auth/login', $credentials);

        return ['token' => $this->getToken($response), ...$credentials];
    }

    protected function getToken(TestResponse $response)
    {
        $arResponse = json_decode($response->getContent(), true);

        return $arResponse['accessToken'];
    }
}
