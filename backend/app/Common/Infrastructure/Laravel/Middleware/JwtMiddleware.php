<?php

namespace App\Common\Infrastructure\Laravel\Middleware;

use App\Common\Presentation\HTTP\Responses\ResponseJson;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Http\Middleware\BaseMiddleware;

class JwtMiddleware extends BaseMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, \Closure $next)
    {
        try {
            if (
                in_array($request->decodedPath(), ['api/auth/login', 'api/auth/refresh'])
                && 'POST' == $request->method()
            ) {
                return $next($request);
            }

            JWTAuth::parseToken()->authenticate();
        } catch (\Exception $e) {
            if ($e instanceof TokenInvalidException) {
                return ResponseJson::unauthorized('Token is Invalid');
            } elseif ($e instanceof TokenExpiredException) {
                return ResponseJson::unauthorized('Token is Expired');
            } else {
                return ResponseJson::unauthorized('Authorization Token not found');
            }
        }

        return $next($request);
    }
}
