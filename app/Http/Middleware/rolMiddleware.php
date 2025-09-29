<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tymon\JWTAuth\Facades\JWTAuth;

class rolMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $usuario = JWTAuth::parseToken()->authenticate();
        if(!in_array($usuario->role, $roles, true)){
            return response()->json([
                "success" => false,
                "error" => "No tienes los permisos necesarios para acceder a esta función."
            ], 401);
        }
        return $next($request);
    }
}
