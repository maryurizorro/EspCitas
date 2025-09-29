<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\SpecialtyController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\StatisticsController;
use App\Models\Specialty;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// ============================================================================
// RUTAS PÚBLICAS (SIN AUTENTICACIÓN)
// ============================================================================

// Autenticación pública
Route::post("login", [AuthController::class, "login"]);
Route::post("registro", [AuthController::class, "register"]);

// Especialidades públicas
Route::get("especialidades", [SpecialtyController::class, "index"]);
Route::get("especialidadById/{id}", [SpecialtyController::class, "show"]);

// Médicos públicos
Route::get("medicos", [UserController::class, "doctors"]);
Route::get("medicosPorEspecialidad/{specialtyId}", [UserController::class, "doctorsBySpecialty"]);

// ============================================================================
// RUTAS PROTEGIDAS POR AUTENTICACIÓN
// ============================================================================

Route::middleware("auth:api")->group(function(){
    
    // ========================================================================
    // AUTENTICACIÓN
    // ========================================================================
    Route::post("logout", [AuthController::class, "logout"]);
    Route::post("refresh", [AuthController::class, "refresh"]);
    Route::get("usuarioActual", [AuthController::class, "me"]);

    // ========================================================================
    // PERFIL DE USUARIO
    // ========================================================================
    Route::get("perfil", [UserController::class, "profile"]);
    Route::put("actualizarPerfil", [UserController::class, "updateProfile"]);

    // ========================================================================
    // CITAS PARA PACIENTES
    // ========================================================================
    Route::get("misCitas", [AppointmentController::class, "myAppointments"]);
    Route::post("crearCita", [AppointmentController::class, "store"]);
    Route::get("citaById/{id}", [AppointmentController::class, "show"]);
    Route::put("actualizarCita/{id}", [AppointmentController::class, "update"]);
    Route::delete("eliminarCita/{id}", [AppointmentController::class, "destroy"]);
    Route::put("reagendarCita/{id}", [AppointmentController::class, "rescheduleAppointment"]);
    Route::get("medicosDisponibles", [AppointmentController::class, "availableDoctors"]);

    // ========================================================================
    // CITAS PARA MÉDICOS
    // ========================================================================
    Route::get("citasMedico", [AppointmentController::class, "doctorAppointments"]);
    Route::get("citasPendientes", [AppointmentController::class, "pendingAppointments"]);
    Route::get("historialPacientes", [AppointmentController::class, "patientHistory"]);
    Route::put("aceptarCita/{id}", [AppointmentController::class, "acceptAppointment"]);
    Route::put("rechazarCita/{id}", [AppointmentController::class, "rejectAppointment"]);
    Route::put("completarCita/{id}", [AppointmentController::class, "completeAppointment"]);

    // ========================================================================
    // HORARIOS DE MÉDICOS
    // ========================================================================
    Route::get("miHorario", [ScheduleController::class, "getMySchedule"]);
    Route::put("actualizarHorario", [ScheduleController::class, "updateMySchedule"]);

    // ========================================================================
    // RUTAS SOLO PARA ADMINISTRADORES
    // ========================================================================
    Route::middleware("role:admin")->group(function(){
        
        // Gestión de usuarios
        Route::get("usuarios", [UserController::class, "index"]);
        Route::post("crearUsuario", [UserController::class, "store"]);
        Route::get("usuariosMedicos", [UserController::class, "doctors"]);
        Route::get("usuariosPacientes", [UserController::class, "patients"]);
        Route::get("usuarioById/{id}", [UserController::class, "show"]);
        Route::put("actualizarUsuario/{id}", [UserController::class, "update"]);
        Route::delete("eliminarUsuario/{id}", [UserController::class, "destroy"]);
        Route::get("estadisticasUsuario/{id}", [UserController::class, "userStats"]);

        // Gestión de especialidades
        Route::post("crearEspecialidad", [SpecialtyController::class, "store"]);
        Route::put("updateEspecialidad/{id}", [SpecialtyController::class, "update"]);
        Route::get("deleteEspecialidad/{id}", [SpecialtyController::class, "destroy"]);

        // Gestión de citas
        Route::get("todasLasCitas", [AppointmentController::class, "index"]);
        Route::get("citasPorEspecialidad", [AppointmentController::class, "bySpecialty"]);

        // Estadísticas del sistema
        Route::get("estadisticasGenerales", [StatisticsController::class, "general"]);
        Route::get("estadisticasPorEspecialidad", [StatisticsController::class, "bySpecialty"]);
        Route::get("estadisticasPorMedico", [StatisticsController::class, "byDoctor"]);
        Route::get("estadisticasPorPeriodo", [StatisticsController::class, "appointmentsByPeriod"]);
        Route::get("estadisticasRendimiento", [StatisticsController::class, "performance"]);
    });

    // ========================================================================
    // RUTAS PARA MÉDICOS Y ADMINISTRADORES
    // ========================================================================
    Route::middleware("role:doctor,admin")->group(function () {
        Route::get("estadisticasMedico", [StatisticsController::class, "byDoctor"]);
    });

    // ========================================================================
    // RUTAS PARA PACIENTES Y ADMINISTRADORES
    // ========================================================================
    Route::middleware("role:patient,admin")->group(function () {
        Route::get("citasPaciente", [AppointmentController::class, "myAppointments"]);
    });
});

/*
|--------------------------------------------------------------------------
| DOCUMENTACIÓN DE RUTAS EN ESPAÑOL
|--------------------------------------------------------------------------
|
| AUTENTICACIÓN:
| POST /api/login - Iniciar sesión
| POST /api/registro - Registrar usuario
| POST /api/logout - Cerrar sesión (requiere auth)
| POST /api/refresh - Refrescar token (requiere auth)
| GET /api/usuarioActual - Obtener usuario autenticado (requiere auth)
|
| PERFIL:
| GET /api/perfil - Obtener perfil (requiere auth)
| PUT /api/actualizarPerfil - Actualizar perfil (requiere auth)
|
| CITAS (PACIENTES):
| GET /api/misCitas - Mis citas (requiere auth)
| POST /api/crearCita - Crear cita (requiere auth)
| GET /api/citaById/{id} - Ver cita (requiere auth)
| PUT /api/actualizarCita/{id} - Actualizar cita (requiere auth)
| DELETE /api/eliminarCita/{id} - Cancelar cita (requiere auth)
| PUT /api/reagendarCita/{id} - Reagendar cita (requiere auth)
| GET /api/medicosDisponibles - Médicos disponibles (requiere auth)
|
| CITAS (MÉDICOS):
| GET /api/citasMedico - Mis citas como médico (requiere auth)
| GET /api/citasPendientes - Citas pendientes (requiere auth)
| GET /api/historialPacientes - Historial de pacientes (requiere auth)
| PUT /api/aceptarCita/{id} - Aceptar cita (requiere auth)
| PUT /api/rechazarCita/{id} - Rechazar cita (requiere auth)
| PUT /api/completarCita/{id} - Completar cita (requiere auth)
|
| ADMINISTRACIÓN (SOLO ADMIN):
| GET /api/usuarios - Listar usuarios (requiere admin)
| POST /api/crearUsuario - Crear usuario (requiere admin)
| GET /api/usuarioById/{id} - Ver usuario (requiere admin)
| PUT /api/actualizarUsuario/{id} - Actualizar usuario (requiere admin)
| DELETE /api/eliminarUsuario/{id} - Eliminar usuario (requiere admin)
| POST /api/crearEspecialidad - Crear especialidad (requiere admin)
| PUT /api/updateEspecialidad/{id} - Actualizar especialidad (requiere admin)
| GET /api/deleteEspecialidad/{id} - Eliminar especialidad (requiere admin)
| GET /api/todasLasCitas - Todas las citas (requiere admin)
| GET /api/estadisticas* - Estadísticas del sistema (requiere admin)
|
| PÚBLICAS:
| GET /api/especialidades - Listar especialidades
| GET /api/especialidadById/{id} - Ver especialidad
| GET /api/medicos - Listar médicos
| GET /api/medicosPorEspecialidad/{id} - Médicos por especialidad
|
*/