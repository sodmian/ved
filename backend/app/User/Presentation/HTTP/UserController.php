<?php

namespace App\User\Presentation\HTTP;

use App\Common\Domain\Exceptions\UnauthorizedUserException;
use App\Common\Infrastructure\Laravel\Controller;
use App\Common\Presentation\HTTP\Responses\ResponseJson;
use App\User\Application\Mappers\UserMapper;
use App\User\Application\UseCases\Commands\DestroyUserCommand;
use App\User\Application\UseCases\Commands\StoreUserCommand;
use App\User\Application\UseCases\Commands\UpdateUserCommand;
use App\User\Application\UseCases\Queries\FindAllUsersQuery;
use App\User\Application\UseCases\Queries\FindUserByIdQuery;
use App\User\Domain\Model\ValueObjects\Password;
use App\User\Domain\Repositories\UserRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(): JsonResponse
    {
        try {
            return ResponseJson::ok((new FindAllUsersQuery())->handle());
        } catch (UnauthorizedUserException $e) {
            return ResponseJson::unauthorized($e->getMessage());
        }
    }

    public function search(
        Request $request,
        UserRepositoryInterface $userRepository
    ): JsonResponse {
        return ResponseJson::ok($userRepository->findByName($request->input('name')));
    }

    public function show(int $id): JsonResponse
    {
        try {
            return ResponseJson::ok((array) (new FindUserByIdQuery($id))->handle());
        } catch (UnauthorizedUserException $e) {
            return ResponseJson::unauthorized($e->getMessage());
        }
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $userData = UserMapper::fromRequest($request);
            $password = new Password(
                $request->input('password'),
                $request->input('password_confirmation'),
            );
            $user = (new StoreUserCommand($userData, $password))->execute();

            return ResponseJson::ok($user->toArray());
        } catch (\DomainException $domainException) {
            return ResponseJson::unprocessableEntity($domainException->getMessage());
        } catch (UnauthorizedUserException $e) {
            return ResponseJson::unauthorized($e->getMessage());
        }
    }

    public function update(int $user_id, Request $request): JsonResponse
    {
        try {
            $user = UserMapper::fromRequest($request, $user_id);
            $password = new Password(
                $request->input('password'),
                $request->input('password_confirmation'),
            );
            (new UpdateUserCommand($user, $password))->execute();

            return ResponseJson::ok($user->toArray());
        } catch (\DomainException $domainException) {
            return ResponseJson::unprocessableEntity($domainException->getMessage());
        } catch (UnauthorizedUserException $e) {
            return ResponseJson::unauthorized($e->getMessage());
        }
    }

    public function destroy(int $user_id): JsonResponse
    {
        try {
            (new DestroyUserCommand($user_id))->execute();

            return ResponseJson::noContent();
        } catch (UnauthorizedUserException $e) {
            return ResponseJson::unauthorized($e->getMessage());
        }
    }
}
