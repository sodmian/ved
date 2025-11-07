<?php

namespace App\PivotTable\Presentation\HTTP;

use App\Common\Domain\Exceptions\UnauthorizedUserException;
use App\Common\Infrastructure\Laravel\Controller;
use App\Common\Presentation\HTTP\Responses\ResponseJson;
use App\PivotTable\Application\Mappers\FilterMapper;
use App\PivotTable\Application\UseCases\Queries\GetFilterQuery;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FilterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        try {
            return ResponseJson::ok(
                (new GetFilterQuery(
                    FilterMapper::fromRequest($request)
                ))->handle()
            );
        } catch (\DomainException|BindingResolutionException $domainException) {
            return ResponseJson::unprocessableEntity($domainException->getMessage());
        } catch (UnauthorizedUserException $e) {
            return ResponseJson::unauthorized($e->getMessage());
        }
    }
}
