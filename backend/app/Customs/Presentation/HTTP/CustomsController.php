<?php

namespace App\Customs\Presentation\HTTP;

use App\Chat\Application\Repositories\Traits\ChatRepositoryTrait;
use App\Chat\Application\Services\ChatMergeService;
use App\Common\Domain\Exceptions\UnauthorizedUserException;
use App\Common\Infrastructure\Laravel\Controller;
use App\Common\Presentation\HTTP\Responses\ResponseJson;
use App\Customs\Application\UseCases\Commands\UpdateCustomsCommand;
use App\Customs\Application\UseCases\Queries\GetCustomsByIdQuery;
use App\Customs\Application\UseCases\Queries\GetCustomsByIdsQuery;
use App\Customs\Application\UseCases\Queries\GetCustomsQuery;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomsController extends Controller
{
    use ChatRepositoryTrait;

    public function index(
        Request $request,
        ChatMergeService $chatMergeService
    ): JsonResponse {
        try {
            if ($request->has('ids')) {
                $instance = new GetCustomsByIdsQuery($request->get('ids'));
            } else {
                $instance = new GetCustomsQuery();
            }

            return ResponseJson::ok(
                $chatMergeService->merge(
                    auth()->id(),
                    $instance->handle(),
                    [
                        'entityId' => 'custom_id',
                        'entityName' => 'customs',
                        'roomName' => 'DT_spec_name',
                        'roomNamePrefix' => $this->roomNamePrefix['customs'],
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
                    [(object) (new GetCustomsByIdQuery($id))->handle()],
                    [
                        'entityId' => 'custom_id',
                        'entityName' => 'customs',
                        'roomName' => 'DT_spec_name',
                        'roomNamePrefix' => $this->roomNamePrefix['customs'],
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
            return ResponseJson::ok(
                (array) $chatMergeService->merge(
                    auth()->id(),
                    [(object) (new UpdateCustomsCommand($id, $request))->execute()],
                    [
                        'entityId' => 'custom_id',
                        'entityName' => 'customs',
                        'roomName' => 'DT_spec_name',
                        'roomNamePrefix' => $this->roomNamePrefix['customs'],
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
