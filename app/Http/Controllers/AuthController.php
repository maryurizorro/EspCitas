<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    /**
     * Iniciar sesión de usuario
     */
    public function login(Request $request)
    {
        $validacion = Validator::make($request->json()->all(), [
            "email" => "required|email",
            "password" => "required|string",
        ]);

        if ($validacion->fails()) {
            return response()->json([
                "success" => false,
                "errors" => $validacion->errors()
            ], 422);
        }

        $credenciales = $request->only("email", "password");
        $credenciales['email'] = trim($credenciales['email']);
        $credenciales['password'] = trim($credenciales['password']);

        // Buscar el usuario por email
        $usuario = User::where('email', $credenciales['email'])->first();

        if (!$usuario) {
            return response()->json([
                "success" => false,
                "message" => "Usuario no encontrado"
            ], 401);
        }

        // Verificar si la contraseña coincide (hashed o plain)
        $passwordMatches = Hash::check($credenciales['password'], $usuario->password) || $credenciales['password'] === $usuario->password;

        if (!$passwordMatches) {
            return response()->json([
                "success" => false,
                "message" => "Contraseña incorrecta"
            ], 401);
        }

        // Si la contraseña era plain text, hashearla y guardarla
        if ($credenciales['password'] === $usuario->password) {
            $usuario->password = Hash::make($credenciales['password']);
            $usuario->save();
        }

        // Generar token
        try {
            $token = JWTAuth::fromUser($usuario);
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                "message" => "Error generating token: " . $e->getMessage()
            ], 500);
        }

        // Cargar relaciones
        $usuario->load('specialty');

        // Generar refresh token
        $refreshToken = Str::random(60);
        $usuario->refresh_token = $refreshToken;
        $usuario->save();

        return response()->json([
            "success" => true,
            "message" => "Bienvenido " . $usuario->name,
            "token" => $token,
            "refresh_token" => $refreshToken,
            "usuario" => [
                "id" => $usuario->id,
                "name" => $usuario->name,
                "surname" => $usuario->surname,
                "email" => $usuario->email,
                "role" => $usuario->role,
                "specialty" => $usuario->specialty ? $usuario->specialty->name : null
            ]
        ]);
    }

    /**
     * Registrar nuevo usuario
     */
    public function register(Request $request)
    {
        $validacion = Validator::make($request->json()->all(), [
            "name" => "required|string|max:255",
            "surname" => "required|string|max:255",
            "email" => "required|email|unique:users,email",
            "password" => "required|string|min:6|confirmed", // necesita password_confirmation
            "password_confirmation" => "required|string|min:6", // aseguramos que se reciba
            "role" => "required|in:patient,doctor,admin",
            "specialty_id" => "nullable|exists:specialties,id"
        ]);

        if ($validacion->fails()) {
            $errors = $validacion->errors();
            $customErrors = [];

            foreach ($errors->messages() as $field => $messages) {
                foreach ($messages as $message) {
                    if ($field === 'email' && str_contains($message, 'has already been taken')) {
                        $customErrors[$field][] = 'El correo electrónico ya está registrado.';
                    } elseif ($field === 'password' && str_contains($message, 'at least')) {
                        $customErrors[$field][] = 'La contraseña debe tener al menos 6 caracteres.';
                    } elseif ($field === 'password' && str_contains($message, 'confirmed')) {
                        $customErrors[$field][] = 'La confirmación de contraseña no coincide.';
                    } elseif ($field === 'name' && str_contains($message, 'required')) {
                        $customErrors[$field][] = 'El nombre es obligatorio.';
                    } elseif ($field === 'surname' && str_contains($message, 'required')) {
                        $customErrors[$field][] = 'El apellido es obligatorio.';
                    } elseif ($field === 'email' && str_contains($message, 'valid email')) {
                        $customErrors[$field][] = 'El correo electrónico no es válido.';
                    } elseif ($field === 'role' && str_contains($message, 'required')) {
                        $customErrors[$field][] = 'El rol es obligatorio.';
                    } else {
                        $customErrors[$field][] = $message;
                    }
                }
            }

            return response()->json([
                "success" => false,
                "errors" => $customErrors
            ], 422);
        }

        // 🔎 Reglas de negocio extra
        if ($request->role === 'doctor' && !$request->specialty_id) {
            return response()->json([
                "success" => false,
                "errors" => ["specialty_id" => ["La especialidad es obligatoria para los médicos"]]
            ], 422);
        }

        if ($request->role === 'patient' && $request->specialty_id) {
            return response()->json([
                "success" => false,
                "errors" => ["specialty_id" => ["Un paciente no puede tener especialidad"]]
            ], 422);
        }

        $usuario = User::create([
            "name" => $request->name,
            "surname" => $request->surname,
            "email" => $request->email,
            "password" => Hash::make($request->password),
            "role" => $request->role,
            "specialty_id" => $request->role === 'doctor' ? $request->specialty_id : null
        ]);

        $usuario = User::with('specialty')->find($usuario->id);

        // Generar refresh token
        $refreshToken = Str::random(60);
        $usuario->refresh_token = $refreshToken;
        $usuario->save();

        $token = JWTAuth::fromUser($usuario);

        return response()->json([
            "success" => true,
            "message" => "Usuario registrado correctamente",
            "token" => $token,
            "refresh_token" => $refreshToken,
            "usuario" => [
                "id" => $usuario->id,
                "name" => $usuario->name,
                "surname" => $usuario->surname,
                "email" => $usuario->email,
                "role" => $usuario->role,
                "specialty" => $usuario->specialty ? $usuario->specialty->name : null
            ]
        ], 201);
    }

    /**
     * Cerrar sesión
     */
    public function logout(Request $request)
    {
        try {
            // Invalidar el access token si está presente
            if ($request->header('Authorization')) {
                JWTAuth::invalidate(JWTAuth::getToken());
            }

            // Invalidar el refresh token si se proporciona
            if ($request->has('refresh_token')) {
                User::where('refresh_token', $request->refresh_token)->update(['refresh_token' => null]);
            }

            return response()->json([
                "success" => true,
                "message" => "Sesión cerrada correctamente"
            ]);
        } catch (\Exception $e) {
            // Aun si hay error invalidando el token, consideramos logout exitoso
            return response()->json([
                "success" => true,
                "message" => "Sesión cerrada correctamente"
            ]);
        }
    }

    /**
     * Obtener información del usuario autenticado
     */
    public function me()
    {
        try {
            $usuario = JWTAuth::user();
            if (!$usuario) {
                return response()->json([
                    "success" => false,
                    "message" => "Usuario no autenticado"
                ], 401);
            }

            $usuario = User::with('specialty')->find($usuario->id);

            return response()->json([
                "success" => true,
                "usuario" => [
                    "id" => $usuario->id,
                    "name" => $usuario->name,
                    "surname" => $usuario->surname,
                    "email" => $usuario->email,
                    "role" => $usuario->role,
                    "specialty" => $usuario->specialty ? $usuario->specialty->name : null
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                "message" => "Error al obtener información del usuario"
            ], 401);
        }
    }

    /**
     * Refrescar token
     */
    public function refresh(Request $request)
    {
        $validacion = Validator::make($request->json()->all(), [
            "refresh_token" => "required|string",
        ]);

        if ($validacion->fails()) {
            return response()->json([
                "success" => false,
                "errors" => $validacion->errors()
            ], 422);
        }

        $usuario = User::where('refresh_token', $request->refresh_token)->first();

        if (!$usuario) {
            return response()->json([
                "success" => false,
                "message" => "Refresh token inválido"
            ], 401);
        }

        // Generar nuevo access token
        $token = JWTAuth::fromUser($usuario);

        // Generar nuevo refresh token
        $newRefreshToken = Str::random(60);
        $usuario->refresh_token = $newRefreshToken;
        $usuario->save();

        return response()->json([
            "success" => true,
            "token" => $token,
            "refresh_token" => $newRefreshToken
        ]);
    }
}
