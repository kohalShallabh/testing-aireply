<?php

namespace App\Http\Middleware;

use Closure;
use Exception;
use Tymon\JWTAuth\Facades\JWTAuth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class jwtMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        try {
            // Manually set Authorization header if lowercase or missing
            if ($request->hasHeader('authorization') && !$request->hasHeader('Authorization')) {
                $request->headers->set('Authorization', $request->header('authorization'));
            }

            $user = JWTAuth::parseToken()->authenticate();
            $request->merge(['auth_user' => $user]);
            $request->setUserResolver(fn() => $user);

        } catch (Exception $e) {
            return response()->json([
                'error' => 'Token invalid or missing',
                'message' => $e->getMessage(),
                'code' => 'token_expired'
            ], 401);
        }
        return $next($request);
    }
}
