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
        try {
            $usuario = JWTAuth::parseToken()->authenticate();
            if (!$usuario) {
                return response()->json([
                    "success" => false,
                    "error" => "Token inválido o expirado."
                ], 401);
            }

            if (!in_array($usuario->role, $roles, true)) {
                return response()->json([
                    "success" => false,
                    "error" => "No tienes los permisos necesarios para acceder a esta función."
                ], 403); // Cambiar a 403 Forbidden en lugar de 401
            }

            return $next($request);
        } catch (\Tymon\JWTAuth\Exceptions\TokenExpiredException $e) {
            return response()->json([
                "success" => false,
                "error" => "Token expirado."
            ], 401);
        } catch (\Tymon\JWTAuth\Exceptions\TokenInvalidException $e) {
            return response()->json([
                "success" => false,
                "error" => "Token inválido."
            ], 401);
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                "error" => "Error de autenticación."
            ], 401);
        }
    }
}
