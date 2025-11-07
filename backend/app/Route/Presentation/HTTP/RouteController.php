<?php

namespace App\Route\Presentation\HTTP;

use App\Common\Domain\Exceptions\UnauthorizedUserException;
use App\Common\Infrastructure\Laravel\Controller;
use App\Common\Presentation\HTTP\Responses\ResponseJson;
use App\Route\Application\UseCases\Queries\GetRouteStatusesQuery;
use App\Route\Application\UseCases\Queries\GetRouteTypesQuery;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;

class RouteController extends Controller
{
    public function statuses(): JsonResponse
    {
        try {
            return ResponseJson::ok((new GetRouteStatusesQuery())->handle());
        } catch (QueryException $queryException) {
            return ResponseJson::unprocessableEntity($queryException->getMessage());
        } catch (UnauthorizedUserException $e) {
            return ResponseJson::unauthorized($e->getMessage());
        }
    }

    public function types(): JsonResponse
    {
        try {
            return ResponseJson::ok((new GetRouteTypesQuery())->handle());
        } catch (QueryException $queryException) {
            return ResponseJson::unprocessableEntity($queryException->getMessage());
        } catch (UnauthorizedUserException $e) {
            return ResponseJson::unauthorized($e->getMessage());
        }
    }
}
