<?php

namespace Tests\Feature;

use App\User\Infrastructure\EloquentModels\UserLegacyEloquentModel;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class LoginTest extends TestCase
{
    protected string $routeLogin = 'auth.login';

    protected string $routeLogout = 'auth.logout';

    protected string $routeRefresh = 'auth.refresh';

    protected string $routeMy = 'auth.me';

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = UserLegacyEloquentModel::factory()->create();
    }

    public function testActiveUserCanLogin(): void
    {
        $credentials = [
            'email' => $this->user->f_login,
            'password' => $this->user->f_password,
        ];

        $response = $this->postJson(route($this->routeLogin), $credentials);

        $response->assertStatus(Response::HTTP_OK)
            ->assertSee(['accessToken']);

        $this->assertAuthenticated();
    }

    public function testInactiveUserCannotLogin(): void
    {
        $this->user->f_isactived = false;
        $this->user->save();

        $credentials = [
            'email' => $this->user->f_login,
            'password' => $this->user->f_password,
        ];

        $response = $this->postJson(route($this->routeLogin), $credentials);

        $response->assertStatus(Response::HTTP_FORBIDDEN)
            ->assertSee(['error' => 'User is locked']);
    }

    public function testUserCanNotLoginWithoutCredentials(): void
    {
        $response = $this->postJson(route($this->routeLogin));

        $response->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonStructure([
                'message',
                'errors' => [
                    'email',
                    'password'
                ]
            ]);
    }

    public function testUserCanNotLoginWithoutEmail(): void
    {
        $response = $this->postJson(route($this->routeLogin), [
            'password' => $this->faker->password,
        ]);
        $response->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonStructure([
                'message',
                'errors' => [
                    'email',
                ]
            ]);
    }

    public function testUserCannotLoginWithoutPassword(): void
    {
        $response = $this->postJson(route($this->routeLogin), [
            'email' => $this->faker->email,
        ]);
        $response->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonStructure([
                'message',
                'errors' => [
                    'password',
                ]
            ]);
    }

    public function testUserCannotLoginWithInvalidCredentials(): void
    {
        $credentials = ['email' => 'test@invalid.credentials', 'password' => 'invalid'];

        $response = $this->postJson(route('auth.login'), $credentials);

        $response->assertStatus(Response::HTTP_UNAUTHORIZED);
    }

    public function testUserCanGetHisOwnInfo(): void
    {
        $response = $this
            ->withHeaders(['Authorization' => $this->getBearerToken()])
            ->getJson(route('auth.me'));

        $response->assertStatus(Response::HTTP_OK)
            ->assertSee(['id', 'name', 'email', 'avatar', 'is_admin', 'is_active']);
    }

    public function testLoggedUserCanLogout(): void
    {
        $this->withHeaders(['Authorization' => $this->getBearerToken()])
            ->postJson(route($this->routeLogout))
            ->assertStatus(Response::HTTP_OK)
            ->assertSee(['message' => 'Successfully logged out']);

        $this->assertGuest();
    }

    public function testLoggedUserCanRefresh(): void
    {
        $response = $this->withHeaders(['Authorization' => $this->getBearerToken()])
            ->post(route($this->routeRefresh))
            ->assertStatus(Response::HTTP_OK)
            ->assertSee(['accessToken']);

        // The previous token should be invalid.
        $this->withHeaders(['Authorization' => 'Bearer xxx'])
            ->post(route($this->routeRefresh))
            ->assertStatus(Response::HTTP_FORBIDDEN);

        // The new token should be valid.
        $this->withHeaders(['Authorization' => 'Bearer ' . $response->json('accessToken')])
            ->getJson(route($this->routeMy))
            ->assertStatus(Response::HTTP_OK);
    }
}
