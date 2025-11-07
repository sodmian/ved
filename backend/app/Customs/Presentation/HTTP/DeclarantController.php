<?php

namespace App\Customs\Presentation\HTTP;

use App\Common\Domain\Exceptions\UnauthorizedUserException;
use App\Common\Infrastructure\Laravel\Controller;
use App\Common\Presentation\HTTP\Responses\ResponseJson;
use App\Customs\Application\UseCases\Queries\GetDeclarantListQuery;
use App\Customs\Application\UseCases\Queries\GetDeclarantTypesQuery;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeclarantController extends Controller
{
    public function list(Request $request): JsonResponse
    {
        try {
            return ResponseJson::ok((new GetDeclarantListQuery($request->get('type')))->handle());
        } catch (QueryException $queryException) {
            return ResponseJson::unprocessableEntity($queryException->getMessage());
        } catch (UnauthorizedUserException $e) {
            return ResponseJson::unauthorized($e->getMessage());
        }
    }

    public function types(): JsonResponse
    {
        try {
            return ResponseJson::ok((new GetDeclarantTypesQuery())->handle());
        } catch (QueryException $queryException) {
            return ResponseJson::unprocessableEntity($queryException->getMessage());
        } catch (UnauthorizedUserException $e) {
            return ResponseJson::unauthorized($e->getMessage());
        }
    }
}
