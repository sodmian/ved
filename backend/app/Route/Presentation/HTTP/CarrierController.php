<?php

namespace App\Route\Presentation\HTTP;

use App\Common\Domain\Exceptions\UnauthorizedUserException;
use App\Common\Infrastructure\Laravel\Controller;
use App\Common\Presentation\HTTP\Responses\ResponseJson;
use App\Route\Application\UseCases\Queries\GetCarrierListQuery;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;

class CarrierController extends Controller
{
    public function list(): JsonResponse
    {
        try {
            return ResponseJson::ok((new GetCarrierListQuery())->handle());
        } catch (QueryException $queryException) {
            return ResponseJson::unprocessableEntity($queryException->getMessage());
        } catch (UnauthorizedUserException $e) {
            return ResponseJson::unauthorized($e->getMessage());
        }
    }
}
