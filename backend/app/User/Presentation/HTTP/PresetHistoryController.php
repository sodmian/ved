<?php

namespace App\User\Presentation\HTTP;

use App\Common\Presentation\HTTP\Responses\ResponseJson;
use App\User\Application\UseCases\Commands\UpdatePresetHistoryCommand;
use Illuminate\Http\JsonResponse;

class PresetHistoryController
{
    public function update(int $id): JsonResponse
    {
        try {
            return ResponseJson::ok((new UpdatePresetHistoryCommand())->execute($id)->toArray());
        } catch (\DomainException $domainException) {
            return ResponseJson::unprocessableEntity($domainException->getMessage());
        }
    }
}
