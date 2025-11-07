<?php

namespace App\Auth\Presentation\HTTP;

use App\Auth\Domain\AuthInterface;
use App\Auth\Presentation\HTTP\Requests\LoginRequest;
use App\Common\Infrastructure\Laravel\Controller;
use App\Common\Presentation\HTTP\Responses\ResponseJson;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;

class AuthController extends Controller
{
    public function __construct(private readonly AuthInterface $auth)
    {
    }

    /**
     * Get a JWT via given credentials.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        try {
            return $this->respondWithToken(
                $this->auth->login($request->getCredentials())
            );
        } catch (AuthenticationException $e) {
            return ResponseJson::unauthorized($e->getMessage());
        }
    }

    public function me(): JsonResponse
    {
        return ResponseJson::ok($this->auth->me()->toArray());
    }

    /**
     * Log the user out (Invalidate the token).
     */
    public function logout(): JsonResponse
    {
        $this->auth->logout();

        return ResponseJson::ok(['message' => 'Successfully logged out']);
    }

    /**
     * Refresh a token.
     */
    public function refresh(): JsonResponse
    {
        try {
            $token = $this->auth->refresh();
        } catch (AuthenticationException $e) {
            return ResponseJson::forbidden($e->getMessage());
        }

        return $this->respondWithToken($token);
    }

    /**
     * Get the token array structure.
     */
    protected function respondWithToken(string $token): JsonResponse
    {
        return ResponseJson::ok([
            'accessToken' => $token,
            'token_type' => 'bearer',
            'expires_in' => config('jwt.ttl') * 1,
        ]);
    }
}
