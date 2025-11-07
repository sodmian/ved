<?php

namespace App\User\Presentation\HTTP;

use App\Common\Domain\Exceptions\UnauthorizedUserException;
use App\Common\Presentation\HTTP\Responses\ResponseJson;
use App\User\Application\UseCases\Queries\GetRandomAvatarQuery;
use Illuminate\Http\JsonResponse;

class GetRandomAvatarController
{
    public function __invoke(): JsonResponse
    {
        try {
            return ResponseJson::ok((array) (new GetRandomAvatarQuery())->handle());
        } catch (UnauthorizedUserException $e) {
            return ResponseJson::unauthorized($e->getMessage());
        }
    }
}
