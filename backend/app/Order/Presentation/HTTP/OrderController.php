<?php

namespace App\Order\Presentation\HTTP;

use App\Chat\Application\Services\ChatMergeService;
use App\Common\Domain\Exceptions\UnauthorizedUserException;
use App\Common\Infrastructure\Laravel\Controller;
use App\Common\Presentation\HTTP\Responses\ResponseJson;
use App\Order\Application\Mappers\OrderMapper;
use App\Order\Application\UseCases\Commands\UpdateOrderCommand;
use App\Order\Application\UseCases\Queries\GetOrderByIdQuery;
use App\Order\Application\UseCases\Queries\GetOrderByIdsQuery;
use App\Order\Application\UseCases\Queries\GetOrderBySearchTextQuery;
use App\Order\Application\UseCases\Queries\GetOrderQuery;
use App\Order\Application\UseCases\Queries\GetOrderStatusesQuery;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request, ChatMergeService $chatMergeService): JsonResponse
    {
        try {
            if ($request->has('ids')) {
                $instance = new GetOrderByIdsQuery($request->get('ids'));
            } else {
                $instance = new GetOrderQuery();
            }

            return ResponseJson::ok(
                $chatMergeService->merge(
                    auth()->id(),
                    array_map(
                        fn ($v) => (object) $v,
                        OrderMapper::toRequest($instance->handle())
                    ),
                    [
                        'entityId' => 'spec_id',
                        'entityName' => 'order',
                        'roomName' => 'spec_name',
                    ]
                )
            );
        } catch (QueryException|BindingResolutionException $queryException) {
            return ResponseJson::unprocessableEntity($queryException->getMessage());
        } catch (UnauthorizedUserException $e) {
            return ResponseJson::unauthorized($e->getMessage());
        }
    }

    public function search(Request $request): JsonResponse
    {
        try {
            return ResponseJson::ok((new GetOrderBySearchTextQuery($request->get('searchText')))->handle());
        } catch (QueryException $queryException) {
            return ResponseJson::unprocessableEntity($queryException->getMessage());
        } catch (UnauthorizedUserException $e) {
            return ResponseJson::unauthorized($e->getMessage());
        }
    }

    public function show(int $id, ChatMergeService $chatMergeService): JsonResponse
    {
        try {
            return ResponseJson::ok(
                (array) $chatMergeService->merge(
                    auth()->id(),
                    [(object) OrderMapper::toRequest((object) (new GetOrderByIdQuery($id))->handle())],
                    [
                        'entityId' => 'spec_id',
                        'entityName' => 'order',
                        'roomName' => 'spec_name',
                    ]
                )[0]
            );
        } catch (QueryException|BindingResolutionException $queryException) {
            return ResponseJson::unprocessableEntity($queryException->getMessage());
        } catch (UnauthorizedUserException $e) {
            return ResponseJson::unauthorized($e->getMessage());
        }
    }

    public function statuses(): JsonResponse
    {
        try {
            return ResponseJson::ok((new GetOrderStatusesQuery())->handle());
        } catch (QueryException $queryException) {
            return ResponseJson::unprocessableEntity($queryException->getMessage());
        } catch (UnauthorizedUserException $e) {
            return ResponseJson::unauthorized($e->getMessage());
        }
    }

    public function update(int $id, Request $request, ChatMergeService $chatMergeService): JsonResponse
    {
        try {
            return ResponseJson::ok(
                (array) $chatMergeService->merge(
                    auth()->id(),
                    [(object) OrderMapper::toRequest((object) (new UpdateOrderCommand($id, $request))->execute())],
                    [
                        'entityId' => 'spec_id',
                        'entityName' => 'order',
                        'roomName' => 'spec_name',
                    ]
                )[0]
            );
        } catch (QueryException $queryException) {
            return ResponseJson::unprocessableEntity($queryException->getMessage());
        } catch (UnauthorizedUserException $e) {
            return ResponseJson::unauthorized($e->getMessage());
        }
    }
}
