<?php

namespace App\CarPickup\Presentation\HTTP;

use App\CarPickup\Application\UseCases\Commands\UpdateCarPickupCommand;
use App\CarPickup\Application\UseCases\Queries\GetCarPickupByIdQuery;
use App\CarPickup\Application\UseCases\Queries\GetCarPickupByIdsQuery;
use App\CarPickup\Application\UseCases\Queries\GetCarPickupQuery;
use App\CarPickup\Domain\Services\DataCorrection\DeliveryDateCorrectionService;
use App\Chat\Application\Repositories\Traits\ChatRepositoryTrait;
use App\Chat\Application\Services\ChatMergeService;
use App\Common\Domain\Exceptions\UnauthorizedUserException;
use App\Common\Infrastructure\Laravel\Controller;
use App\Common\Presentation\HTTP\Responses\ResponseJson;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CarPickupController extends Controller
{
    use ChatRepositoryTrait;

    public function index(Request $request, ChatMergeService $chatMergeService): JsonResponse
    {
        try {
            if ($request->has('ids')) {
                $instance = new GetCarPickupByIdsQuery($request->get('ids'));
            } else {
                $instance = new GetCarPickupQuery();
            }

            return ResponseJson::ok(
                $chatMergeService->merge(
                    auth()->id(),
                    $instance->handle(),
                    [
                        'entityId' => 'route_id',
                        'entityName' => 'car-pickup',
                        'roomName' => 'spec_name',
                        'roomNamePrefix' => $this->roomNamePrefix['car-pickup'],
                    ]
                )
            );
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
                    [(object) (new GetCarPickupByIdQuery($id))->handle()],
                    [
                        'entityId' => 'route_id',
                        'entityName' => 'car-pickup',
                        'roomName' => 'spec_name',
                        'roomNamePrefix' => $this->roomNamePrefix['car-pickup'],
                    ]
                )[0]
            );
        } catch (UnauthorizedUserException $e) {
            return ResponseJson::unauthorized($e->getMessage());
        }
    }

    public function update(int $id, Request $request, ChatMergeService $chatMergeService): JsonResponse
    {
        try {
            $data = (array) $chatMergeService->merge(
                auth()->id(),
                [(object) (new UpdateCarPickupCommand($id, $request))->execute()],
                [
                    'entityId' => 'route_id',
                    'entityName' => 'car-pickup',
                    'roomName' => 'spec_name',
                    'roomNamePrefix' => $this->roomNamePrefix['car-pickup'],
                ]
            )[0];

            (new DeliveryDateCorrectionService())->execute($id);

            return ResponseJson::ok($data);
        } catch (QueryException $queryException) {
            return ResponseJson::unprocessableEntity($queryException->getMessage());
        } catch (UnauthorizedUserException $e) {
            return ResponseJson::unauthorized($e->getMessage());
        }
    }
}
