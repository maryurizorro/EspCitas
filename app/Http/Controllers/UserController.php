<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Specialty;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Facades\JWTAuth;

class UserController extends Controller
{
    /**
     * Mostrar todos los usuarios (solo administradores)
     */
    public function index(Request $request)
    {
        $consulta = User::with('specialty');

        // Filtrar por rol si se especifica
        if ($request->has('role')) {
            $consulta->where('role', $request->role);
        }

        // Filtrar por especialidad si se especifica
        if ($request->has('specialty_id')) {
            $consulta->where('specialty_id', $request->specialty_id);
        }

        // Buscar por nombre o email
        if ($request->has('search')) {
            $busqueda = $request->search;
            $consulta->where(function($q) use ($busqueda) {
                $q->where('name', 'like', "%{$busqueda}%")
                  ->orWhere('surname', 'like', "%{$busqueda}%")
                  ->orWhere('email', 'like', "%{$busqueda}%");
            });
        }

        $usuarios = $consulta->orderBy('name')->get();

        // Agregar información adicional según el rol
        $usuariosConInfo = $usuarios->map(function($usuario) {
            $info = $usuario->toArray();

            if ($usuario->role === 'doctor') {
                // Agregar información de horario para doctores
                $schedules = \App\Models\Schedule::where('doctor_id', $usuario->id)
                    ->where('is_available', true)
                    ->orderBy('day_of_week')
                    ->get();

                $info['schedule_info'] = $schedules->map(function($schedule) {
                    return [
                        'day' => $schedule->day_of_week,
                        'start_time' => $schedule->start_time,
                        'end_time' => $schedule->end_time
                    ];
                });

                $info['availability_text'] = $schedules->count() > 0 ?
                    'Disponible ' . $schedules->count() . ' días' : 'Sin horario configurado';
            } elseif ($usuario->role === 'patient') {
                // Agregar información de citas para pacientes
                $appointmentCount = $usuario->patientAppointments()->count();
                $info['appointments_count'] = $appointmentCount;
                $info['appointments_text'] = $appointmentCount . ' cita(s) registrada(s)';
            } elseif ($usuario->role === 'admin') {
                // Agregar fecha de creación formateada
                $info['created_at_formatted'] = $usuario->created_at->format('d/m/Y');
            }

            return $info;
        });

        return response()->json([
            "success" => true,
            "data" => $usuariosConInfo
        ], 200);
    }

    /**
     * Crear un nuevo usuario (solo administradores)
     */
    public function store(Request $request)
    {
        $validation = Validator::make($request->all(), [
            "name" => "required|string|max:255",
            "surname" => "required|string|max:255",
            "email" => "required|email|unique:users,email",
            "password" => "required|string|min:6|confirmed",
            "role" => "required|in:patient,doctor,admin",
            "specialty_id" => "nullable|exists:specialties,id"
        ]);

        if ($validation->fails()) {
            return response()->json([
                "success" => false,
                "errors" => $validation->errors()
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

        $usuario = User::create([
            "name" => $request->name,
            "surname" => $request->surname,
            "email" => $request->email,
            "password" => Hash::make($request->password),
            "role" => $request->role,
            "specialty_id" => $request->specialty_id
        ]);

        $usuario = User::with('specialty')->find($usuario->id);

        return response()->json([
            "success" => true,
            "message" => "Usuario creado correctamente",
            "data" => $usuario
        ], 201);
    }

    /**
     * Mostrar un usuario específico
     */
    public function show(string $id)
    {
        $usuario = User::with('specialty')->find($id);

        if (!$usuario) {
            return response()->json([
                "success" => false,
                "message" => "Usuario no encontrado"
            ], 404);
        }

        // Verificar permisos
        $user = JWTAuth::user();
        if ($user->role !== 'admin' && $user->id != $id) {
            return response()->json([
                "success" => false,
                "message" => "No tienes permisos para ver este usuario"
            ], 403);
        }

        return response()->json([
            "success" => true,
            "data" => $usuario
        ], 200);
    }

    /**
     * Actualizar un usuario
     */
    public function update(Request $request, string $id)
    {
        $usuario = User::find($id);

        if (!$usuario) {
            return response()->json([
                "success" => false,
                "message" => "Usuario no encontrado"
            ], 404);
        }

        // Verificar permisos
        $user = JWTAuth::user();
        if ($user->role !== 'admin' && $user->id != $id) {
            return response()->json([
                "success" => false,
                "message" => "No tienes permisos para actualizar este usuario"
            ], 403);
        }

        $validacion = Validator::make($request->all(), [
            "name" => "sometimes|required|string|max:255",
            "surname" => "sometimes|required|string|max:255",
            "email" => "sometimes|required|email|unique:users,email," . $usuario->id,
            "password" => "sometimes|required|string|min:6|confirmed",
            "role" => "sometimes|required|in:patient,doctor,admin",
            "specialty_id" => "nullable|exists:specialties,id"
        ]);

        if ($validacion->fails()) {
            return response()->json([
                "success" => false,
                "errors" => $validacion->errors()
            ], 422);
        }

        $data = $validacion->validated();

        // Encriptar la contraseña solo si se actualiza
        if (isset($data["password"])) {
            $data["password"] = Hash::make($data["password"]);
        }

        // Validaciones adicionales para roles
        if (isset($data['role'])) {
            if ($data['role'] === 'doctor' && !isset($data['specialty_id'])) {
                $data['specialty_id'] = $usuario->specialty_id;
                if (!$data['specialty_id']) {
                    return response()->json([
                        "success" => false,
                        "error" => ["specialty_id" => ["La especialidad es requerida para los médicos"]]
                    ], 422);
                }
            }
            
            if ($data['role'] === 'patient') {
                $data['specialty_id'] = null;
            }
        }

        $usuario->update($data);

        $usuario = User::with('specialty')->find($usuario->id);

        return response()->json([
            "success" => true,
            "message" => "Usuario actualizado correctamente",
            "data" => $usuario
        ], 200);
    }

    /**
     * Eliminar un usuario (solo administradores)
     */
    public function destroy(string $id)
    {
        $usuario = User::find($id);

        if (!$usuario) {
            return response()->json([
                "success" => false,
                "message" => "Usuario no encontrado"
            ], 404);
        }

        // No permitir eliminar el propio usuario
        $user = JWTAuth::user();
        if ($user->id == $id) {
            return response()->json([
                "success" => false,
                "message" => "No puedes eliminar tu propia cuenta"
            ], 422);
        }

        $usuario->delete();

        return response()->json([
            "success" => true,
            "message" => "Usuario eliminado correctamente"
        ], 200);
    }

    /**
     * Obtener todos los médicos
     */
    public function doctors(Request $request)
    {
        $query = User::where('role', 'doctor')->with('specialty');

        // Filtrar por especialidad si se especifica
        if ($request->has('specialty_id')) {
            $query->where('specialty_id', $request->specialty_id);
        }

        $doctors = $query->orderBy('name')->get();

        return response()->json([
            "success" => true,
            "data" => $doctors
        ], 200);
    }

    /**
     * Obtener todos los pacientes
     */
    public function patients(Request $request)
    {
        $query = User::where('role', 'patient');

        // Buscar por nombre o email
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('surname', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $patients = $query->orderBy('name')->get();

        return response()->json([
            "success" => true,
            "data" => $patients
        ], 200);
    }

    /**
     * Obtener perfil del usuario autenticado
     */
    public function profile()
    {
        $user = User::with('specialty')->find(JWTAuth::user()->id);

        return response()->json([
            "success" => true,
            "data" => $user
        ], 200);
    }

    /**
     * Actualizar perfil del usuario autenticado
     */
    public function updateProfile(Request $request)
    {
        $user = JWTAuth::user();

        $validacion = Validator::make($request->all(), [
            "name" => "sometimes|required|string|max:255",
            "surname" => "sometimes|required|string|max:255",
            "email" => "sometimes|required|email|unique:users,email," . $user->id,
            "password" => "sometimes|required|string|min:6|confirmed",
            "current_password" => ($user->role === 'admin' ? "nullable" : "required_with:password") . "|string"
        ]);

        if ($validacion->fails()) {
            return response()->json([
                "success" => false,
                "errors" => $validacion->errors()
            ], 422);
        }

        // Verificar contraseña actual si se quiere cambiar (excepto para admins)
        if ($request->has('password') && $user->role !== 'admin') {
            if (!Hash::check($request->current_password, $user->password)) {
                return response()->json([
                    "success" => false,
                    "error" => ["current_password" => ["La contraseña actual es incorrecta"]]
                ], 422);
            }
        }

        $data = $validacion->validated();

        // Encriptar la nueva contraseña
        if (isset($data["password"])) {
            $data["password"] = Hash::make($data["password"]);
        }

        // Remover current_password del array de datos
        unset($data['current_password']);

        $user->update($data);

        $user = User::with('specialty')->find($user->id);

        return response()->json([
            "success" => true,
            "message" => "Perfil actualizado correctamente",
            "data" => $user
        ], 200);
    }

    /**
     * Obtener estadísticas de un usuario específico
     */
    public function userStats(string $id)
    {
        $usuario = User::find($id);

        if (!$usuario) {
            return response()->json([
                "success" => false,
                "message" => "Usuario no encontrado"
            ], 404);
        }

        $stats = [];

        if ($usuario->role === 'doctor') {
            $stats = [
                'total_appointments' => $usuario->doctorAppointments()->count(),
                'completed_appointments' => $usuario->doctorAppointments()->where('status', 'completed')->count(),
                'pending_appointments' => $usuario->doctorAppointments()->where('status', 'pending')->count(),
                'confirmed_appointments' => $usuario->doctorAppointments()->where('status', 'confirmed')->count(),
                'cancelled_appointments' => $usuario->doctorAppointments()->where('status', 'cancelled')->count(),
                'total_revenue' => $usuario->doctorAppointments()->where('status', 'completed')->sum('cost') ?? 0,
                'this_month_appointments' => $usuario->doctorAppointments()
                    ->whereMonth('appointment_date', now()->month)
                    ->whereYear('appointment_date', now()->year)
                    ->count(),
            ];
        } elseif ($usuario->role === 'patient') {
            $stats = [
                'total_appointments' => $usuario->patientAppointments()->count(),
                'completed_appointments' => $usuario->patientAppointments()->where('status', 'completed')->count(),
                'pending_appointments' => $usuario->patientAppointments()->where('status', 'pending')->count(),
                'confirmed_appointments' => $usuario->patientAppointments()->where('status', 'confirmed')->count(),
                'cancelled_appointments' => $usuario->patientAppointments()->where('status', 'cancelled')->count(),
                'this_month_appointments' => $usuario->patientAppointments()
                    ->whereMonth('appointment_date', now()->month)
                    ->whereYear('appointment_date', now()->year)
                    ->count(),
            ];
        }

        return response()->json([
            "success" => true,
            "data" => $stats
        ], 200);
    }

    /**
     * Obtener médicos por especialidad
     */
    public function doctorsBySpecialty(string $specialtyId)
    {
        $specialty = Specialty::find($specialtyId);

        if (!$specialty) {
            return response()->json([
                "success" => false,
                "message" => "Especialidad no encontrada"
            ], 404);
        }

        $doctors = User::where('role', 'doctor')
            ->where('specialty_id', $specialtyId)
            ->with('specialty')
            ->with('schedules') // Incluir horarios
            ->orderBy('name')
            ->get();

        return response()->json([
            "success" => true,
            "data" => $doctors
        ], 200);
    }
}