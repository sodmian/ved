<?php

namespace App\Common\Presentation\HTTP\Responses;

use Illuminate\Http\JsonResponse;

final class ResponseJson extends JsonResponse
{
    public static function ok(array $data = []): JsonResponse
    {
        return response()->success($data, self::HTTP_OK);
    }

    public static function created(array $data = []): JsonResponse
    {
        return response()->success($data, self::HTTP_CREATED);
    }

    public static function badRequest(string|array $message): JsonResponse
    {
        return response()->error($message, self::HTTP_BAD_REQUEST);
    }

    public static function forbidden(string|array $message = ''): JsonResponse
    {
        return response()->error($message, self::HTTP_FORBIDDEN);
    }

    public static function unauthorized(string|array $message): JsonResponse
    {
        return response()->error($message, self::HTTP_UNAUTHORIZED);
    }

    public static function noContent(): JsonResponse
    {
        return response()->success([], self::HTTP_NO_CONTENT);
    }

    public static function notFound(string|array $message = 'Item not found'): JsonResponse
    {
        return response()->error($message, self::HTTP_NOT_FOUND);
    }

    public static function unprocessableEntity(string|array $message): JsonResponse
    {
        return response()->error($message, self::HTTP_UNPROCESSABLE_ENTITY);
    }
}
