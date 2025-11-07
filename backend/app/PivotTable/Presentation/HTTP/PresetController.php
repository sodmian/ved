<?php

namespace App\PivotTable\Presentation\HTTP;

use App\Common\Domain\Exceptions\UnauthorizedUserException;
use App\Common\Infrastructure\Laravel\Controller;
use App\Common\Presentation\HTTP\Responses\ResponseJson;
use App\PivotTable\Application\UseCases\Queries\FindPresetByNameQuery;
use Illuminate\Http\JsonResponse;

class PresetController extends Controller
{
    public function index(string $name): JsonResponse
    {
        try {
            return ResponseJson::ok((new FindPresetByNameQuery($name))->handle());
        } catch (UnauthorizedUserException $e) {
            return ResponseJson::unauthorized($e->getMessage());
        }
    }
}
