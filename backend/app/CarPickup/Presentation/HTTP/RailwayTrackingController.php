<?php

namespace App\CarPickup\Presentation\HTTP;

use App\CarPickup\Application\UseCases\Commands\UpdateRailwayTrackingCommand;
use App\CarPickup\Application\UseCases\Queries\GetRailwayTrackingByIdsQuery;
use App\CarPickup\Application\UseCases\Queries\GetRailwayTrackingQuery;
use App\Common\Domain\Exceptions\UnauthorizedUserException;
use App\Common\Infrastructure\Laravel\Controller;
use App\Common\Presentation\HTTP\Responses\ResponseJson;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RailwayTrackingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        try {
            if ($request->has('ids')) {
                $instance = new GetRailwayTrackingByIdsQuery($request->get('ids'));
            } else {
                $instance = new GetRailwayTrackingQuery();
            }

            return ResponseJson::ok($instance->handle());
        } catch (QueryException $queryException) {
            return ResponseJson::unprocessableEntity($queryException->getMessage());
        } catch (UnauthorizedUserException $e) {
            return ResponseJson::unauthorized($e->getMessage());
        }
    }

    public function update(int $id, Request $request): JsonResponse
    {
        try {
            return ResponseJson::ok((new UpdateRailwayTrackingCommand($id, $request))->execute());
        } catch (QueryException $queryException) {
            return ResponseJson::unprocessableEntity($queryException->getMessage());
        } catch (UnauthorizedUserException $e) {
            return ResponseJson::unauthorized($e->getMessage());
        }
    }
}
