<?php

namespace App\Insurance\Presentation\HTTP;

use App\Chat\Application\Repositories\Traits\ChatRepositoryTrait;
use App\Common\Domain\Exceptions\UnauthorizedUserException;
use App\Common\Infrastructure\Laravel\Controller;
use App\Common\Presentation\HTTP\Responses\ResponseJson;
use App\Insurance\Application\UseCases\Commands\UpdateInsuranceCommand;
use App\Insurance\Application\UseCases\Queries\GetInsuranceByIdQuery;
use App\Insurance\Application\UseCases\Queries\GetInsuranceByIdsQuery;
use App\Insurance\Application\UseCases\Queries\GetInsuranceQuery;
use App\Insurance\Application\UseCases\Queries\GetInsuranceStatusesQuery;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InsuranceController extends Controller
{
    use ChatRepositoryTrait;

    public function index(Request $request): JsonResponse
    {
        try {
            if ($request->has('ids')) {
                $instance = new GetInsuranceByIdsQuery($request->get('ids'));
            } else {
                $instance = new GetInsuranceQuery();
            }

            return ResponseJson::ok($instance->handle());
        } catch (QueryException $queryException) {
            return ResponseJson::unprocessableEntity($queryException->getMessage());
        } catch (UnauthorizedUserException $e) {
            return ResponseJson::unauthorized($e->getMessage());
        }
    }

    public function show(int $id): JsonResponse
    {
        try {
            return ResponseJson::ok((new GetInsuranceByIdQuery($id))->handle());
        } catch (UnauthorizedUserException $e) {
            return ResponseJson::unauthorized($e->getMessage());
        }
    }

    public function statuses(): JsonResponse
    {
        try {
            return ResponseJson::ok((new GetInsuranceStatusesQuery())->handle());
        } catch (QueryException $queryException) {
            return ResponseJson::unprocessableEntity($queryException->getMessage());
        } catch (UnauthorizedUserException $e) {
            return ResponseJson::unauthorized($e->getMessage());
        }
    }

    public function update(int $id, Request $request): JsonResponse
    {
        try {
            return ResponseJson::ok((new UpdateInsuranceCommand($id, $request))->execute());
        } catch (QueryException $queryException) {
            return ResponseJson::unprocessableEntity($queryException->getMessage());
        } catch (UnauthorizedUserException $e) {
            return ResponseJson::unauthorized($e->getMessage());
        }
    }
}
