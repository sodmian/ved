<?php

namespace App\Customs\Presentation\HTTP;

use App\Common\Domain\Exceptions\UnauthorizedUserException;
use App\Common\Infrastructure\Laravel\Controller;
use App\Common\Presentation\HTTP\Responses\ResponseJson;
use App\Customs\Application\UseCases\Queries\GetDeclarationStatusesQuery;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;

class DeclarationController extends Controller
{
    public function statuses(): JsonResponse
    {
        try {
            return ResponseJson::ok((new GetDeclarationStatusesQuery())->handle());
        } catch (QueryException $queryException) {
            return ResponseJson::unprocessableEntity($queryException->getMessage());
        } catch (UnauthorizedUserException $e) {
            return ResponseJson::unauthorized($e->getMessage());
        }
    }
}
