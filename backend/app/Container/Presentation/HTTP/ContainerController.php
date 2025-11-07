<?php

namespace App\Container\Presentation\HTTP;

use App\Common\Domain\Exceptions\UnauthorizedUserException;
use App\Common\Infrastructure\Laravel\Controller;
use App\Common\Presentation\HTTP\Responses\ResponseJson;
use App\Container\Application\UseCases\Queries\GetContainerStatusesQuery;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;

class ContainerController extends Controller
{
    public function statuses(): JsonResponse
    {
        try {
            return ResponseJson::ok((new GetContainerStatusesQuery())->handle());
        } catch (QueryException $queryException) {
            return ResponseJson::unprocessableEntity($queryException->getMessage());
        } catch (UnauthorizedUserException $e) {
            return ResponseJson::unauthorized($e->getMessage());
        }
    }
}
