<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    /**
     * Iniciar sesión de usuario
     */
    public function login(Request $request)
    {
        $validate = Validator::make($request->all(), [
            "email" => "required|email",
            "password" => "required|string",
        ]);

        if ($validate->fails()) {
            return response()->json([
                "success" => false,
                "error" => $validate->errors()
            ], 422);
        }

        $credenciales = $request->only("email", "password");
        
        if (!$token = JWTAuth::attempt($credenciales)) {
            return response()->json([
                "success" => false,
                "message" => "Credenciales inválidas"
            ], 401);
        }

        $user = JWTAuth::user();

        return response()->json([
            "success" => true,
            "message" => "Bienvenido " . $user->name,
            "token" => $token,
            "user" => [
                "id" => $user->id,
                "name" => $user->name,
                "surname" => $user->surname,
                "email" => $user->email,
                "role" => $user->role,
                "specialty" => $user->specialty ? $user->specialty->name : null
            ]
        ]);
    }

    /**
     * Registrar nuevo usuario
     */
    public function register(Request $request)
    {
        $validate = Validator::make($request->all(), [
            "name" => "required|string|max:255",
            "surname" => "required|string|max:255",
            "email" => "required|email|unique:users,email",
            "password" => "required|string|min:6|confirmed",
            "role" => "required|in:patient,doctor,admin",
            "specialty_id" => "nullable|exists:specialties,id"
        ]);

        if ($validate->fails()) {
            return response()->json([
                "success" => false,
                "error" => $validate->errors()
            ], 422);
        }

        // Validar que solo los doctores tengan especialidad
        if ($request->role === 'doctor' && !$request->specialty_id) {
            return response()->json([
                "success" => false,
                "error" => ["specialty_id" => ["La especialidad es requerida para los médicos"]]
            ], 422);
        }

        // Validar que los pacientes no tengan especialidad
        if ($request->role === 'patient' && $request->specialty_id) {
            return response()->json([
                "success" => false,
                "error" => ["specialty_id" => ["Los pacientes no pueden tener especialidad"]]
            ], 422);
        }

        $user = User::create([
            "name" => $request->name,
            "surname" => $request->surname,
            "email" => $request->email,
            "password" => Hash::make($request->password),
            "role" => $request->role,
            "specialty_id" => $request->specialty_id
        ]);

        $token = JWTAuth::fromUser($user);

        return response()->json([
            "success" => true,
            "message" => "Usuario registrado correctamente",
            "token" => $token,
            "user" => [
                "id" => $user->id,
                "name" => $user->name,
                "surname" => $user->surname,
                "email" => $user->email,
                "role" => $user->role,
                "specialty" => $user->specialty ? $user->specialty->name : null
            ]
        ], 201);
    }

    /**
     * Cerrar sesión
     */
    public function logout()
    {
        JWTAuth::invalidate(JWTAuth::getToken());

        return response()->json([
            "success" => true,
            "message" => "Sesión cerrada correctamente"
        ]);
    }

    /**
     * Obtener información del usuario autenticado
     */
    public function me()
    {
        $user = JWTAuth::user();

        return response()->json([
            "success" => true,
            "user" => [
                "id" => $user->id,
                "name" => $user->name,
                "surname" => $user->surname,
                "email" => $user->email,
                "role" => $user->role,
                "specialty" => $user->specialty ? $user->specialty->name : null
            ]
        ]);
    }

    /**
     * Refrescar token
     */
    public function refresh()
    {
        $token = JWTAuth::refresh(JWTAuth::getToken());

        return response()->json([
            "success" => true,
            "token" => $token
        ]);
    }
}
