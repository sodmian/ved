<?php

namespace App\User\Presentation\HTTP;

use App\Common\Presentation\HTTP\Responses\ResponseJson;
use App\User\Application\Mappers\PresetMapper;
use App\User\Application\UseCases\Commands\DestroyPresetCommand;
use App\User\Application\UseCases\Commands\StorePresetCommand;
use App\User\Application\UseCases\Commands\UpdatePresetCommand;
use App\User\Application\UseCases\Queries\FindPresetByIdQuery;
use App\User\Application\UseCases\Queries\FindPresetsByKeyQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PresetController
{
    public function index(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'key' => 'required|string',
            ]);

            if ($validator->fails()) {
                throw new ValidationException($validator);
            }

            return ResponseJson::ok(
                PresetMapper::toRequest((new FindPresetsByKeyQuery())->handle($request->get('key')))
            );
        } catch (ValidationException $validationException) {
            return ResponseJson::badRequest($validationException->errors());
        } catch (\DomainException $domainException) {
            return ResponseJson::unprocessableEntity($domainException->getMessage());
        }
    }

    public function show(int $id): JsonResponse
    {
        try {
            return ResponseJson::ok((new FindPresetByIdQuery())->handle($id)->toArray());
        } catch (\DomainException $domainException) {
            return ResponseJson::unprocessableEntity($domainException->getMessage());
        }
    }

    public function store(Request $request): JsonResponse
    {
        try {
            return ResponseJson::ok((new StorePresetCommand())->execute($request)->toArray());
        } catch (\DomainException $domainException) {
            return ResponseJson::unprocessableEntity($domainException->getMessage());
        }
    }

    public function update(int $id, Request $request): JsonResponse
    {
        try {
            return ResponseJson::ok((new UpdatePresetCommand())->execute($id, $request)->toArray());
        } catch (\DomainException $domainException) {
            return ResponseJson::unprocessableEntity($domainException->getMessage());
        }
    }

    public function destroy(int $id): Response|JsonResponse
    {
        try {
            (new DestroyPresetCommand())->execute($id);

            return ResponseJson::noContent();
        } catch (\DomainException $domainException) {
            return ResponseJson::unprocessableEntity($domainException->getMessage());
        }
    }
}
