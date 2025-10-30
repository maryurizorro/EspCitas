<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Tymon\JWTAuth\Facades\JWTAuth;
use App\Services\CitaNotificationService;

class AppointmentController extends Controller
{
    protected $notificationService;

    public function __construct(CitaNotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * Mostrar todas las citas (solo para administradores)
     */
    public function index()
    {
        $citas = Appointment::with(['patient', 'doctor', 'specialty'])
            ->orderBy('appointment_date', 'desc')
            ->get();

        return response()->json([
            "success" => true,
            "data" => $citas
        ], 200);
    }

    /**
     * Crear una nueva cita (pacientes)
     */
    public function store(Request $request)
    {
        $validacion = Validator::make($request->all(), [
            "doctor_id" => "required|exists:users,id",
            "specialty_id" => "required|exists:specialties,id",
            "date" => "required|date|after:now",
            "time" => "required|date_format:H:i",
            "reason" => "nullable|string|max:500",
            "notes" => "nullable|string|max:500", // Agregar validación para notes
            "appointment_type" => "nullable|in:consultation,follow_up,emergency"
        ]);

        if ($validacion->fails()) {
            return response()->json([
                "success" => false,
                "errors" => $validacion->errors()
            ], 422);
        }

        // Verificar que el doctor pertenece a la especialidad
        $medico = User::where('id', $request->doctor_id)
            ->where('role', 'doctor')
            ->where('specialty_id', $request->specialty_id)
            ->first();

        if (!$medico) {
            return response()->json([
                "success" => false,
                "message" => "El médico no pertenece a la especialidad seleccionada"
            ], 422);
        }

        $appointmentDateTime = $request->date . ' ' . $request->time . ':00';

        // Verificar disponibilidad del doctor (sin mensajes al usuario)
        $dayOfWeek = strtolower(date('l', strtotime($request->date)));
        $schedule = \App\Models\Schedule::where('doctor_id', $request->doctor_id)
            ->where('day_of_week', $dayOfWeek)
            ->where('is_available', true)
            ->first();

        if (!$schedule) {
            // El doctor no tiene horario para este día - mostrar mensaje claro
            return response()->json([
                "success" => false,
                "message" => "El doctor no tiene horario disponible para el día seleccionado. Por favor elige otra fecha."
            ], 422);
        }

        // Verificar que la hora esté dentro del horario del médico
        if ($request->time < $schedule->start_time || $request->time >= $schedule->end_time) {
            // El doctor no atiende en este horario - mostrar mensaje claro
            return response()->json([
                "success" => false,
                "message" => "El doctor no atiende en el horario seleccionado. Por favor elige una hora dentro de su horario laboral."
            ], 422);
        }

        // Verificar disponibilidad del médico en esa fecha y hora
        $citaExistente = Appointment::where('doctor_id', $request->doctor_id)
            ->where('appointment_date', $appointmentDateTime)
            ->whereIn('status', ['pending', 'confirmed'])
            ->first();

        if ($citaExistente) {
            return response()->json([
                "success" => false,
                "message" => "El doctor ya tiene una cita programada en esa fecha y hora"
            ], 422);
        }

        $usuario = JWTAuth::user();

        // Crear la cita solo después de todas las validaciones
        $cita = Appointment::create([
            'patient_id' => $usuario->id,
            'doctor_id' => $request->doctor_id,
            'specialty_id' => $request->specialty_id,
            'appointment_date' => $appointmentDateTime,
            'reason' => $request->reason ?? $request->notes, // Usar notes si reason no está presente
            'appointment_type' => $request->appointment_type ?? 'consultation',
            'status' => 'pending'
        ]);

        // Enviar notificación de cita programada solo si la cita se creó exitosamente
        $this->notificationService->enviarNotificacionCitaProgramada($cita);

        // Notificar al médico sobre la nueva cita pendiente
        $doctor = $cita->doctor;
        if ($doctor) {
            $pendingCount = Appointment::where('doctor_id', $doctor->id)
                ->where('status', 'pending')
                ->count();

            $this->notificationService->notificarDoctorCitasPendientes($doctor, $pendingCount);
        }

        return response()->json([
            "success" => true,
            "message" => "Cita reservada correctamente. Recibirás una notificación por email cuando sea confirmada o cancelada.",
            "data" => $cita->load(['patient', 'doctor', 'specialty']),
            "appointment_details" => [
                "especialidad" => $cita->specialty->name ?? 'No especificada',
                "medico" => ($cita->doctor->name ?? '') . ' ' . ($cita->doctor->surname ?? ''),
                "fecha" => $cita->appointment_date ? \Carbon\Carbon::parse($cita->appointment_date)->format('d/m/Y') : 'No especificada',
                "hora" => $cita->appointment_date ? \Carbon\Carbon::parse($cita->appointment_date)->format('H:i') : 'No especificada',
                "motivo" => $cita->reason ?? 'No especificado',
                "tipo_cita" => $cita->appointment_type ?? 'Consulta general',
                "estado" => 'PENDIENTE DE CONFIRMACIÓN'
            ]
        ], 201);
    }

    /**
     * Mostrar una cita específica
     */
    public function show(string $id)
    {
        $cita = Appointment::with(['patient', 'doctor', 'specialty'])->find($id);

        if (!$cita) {
            return response()->json([
                "success" => false,
                "message" => "Cita no encontrada"
            ], 404);
        }

        // Verificar permisos
        $usuario = JWTAuth::user();
        if ($usuario->role !== 'admin' && 
            $cita->patient_id !== $usuario->id && 
            $cita->doctor_id !== $usuario->id) {
            return response()->json([
                "success" => false,
                "message" => "No tienes permisos para ver esta cita"
            ], 403);
        }

        return response()->json([
            "success" => true,
            "data" => $cita
        ], 200);
    }

    /**
     * Actualizar una cita
     */
    public function update(Request $request, string $id)
    {
        $cita = Appointment::find($id);

        if (!$cita) {
            return response()->json([
                "success" => false,
                "message" => "Cita no encontrada"
            ], 404);
        }

        $user = JWTAuth::user();

        // Verificar permisos
        if ($user->role !== 'admin' && 
            $cita->patient_id !== $user->id && 
            $cita->doctor_id !== $user->id) {
            return response()->json([
                "success" => false,
                "message" => "No tienes permisos para modificar esta cita"
            ], 403);
        }

        $validacion = Validator::make($request->all(), [
            "appointment_date" => "sometimes|required|date|after:now",
            "reason" => "nullable|string|max:500",
            "observations" => "nullable|string|max:1000",
            "diagnosis" => "nullable|string|max:1000",
            "prescription" => "nullable|string|max:1000",
            "status" => "sometimes|required|in:pending,confirmed,completed,cancelled",
            "cost" => "nullable|numeric|min:0"
        ]);

        if ($validacion->fails()) {
            return response()->json([
                "success" => false,
                "errors" => $validacion->errors()
            ], 422);
        }

        $oldStatus = $cita->status;
        $cita->update($validacion->validated());

        // Enviar notificación si el estado cambió
        if (isset($validacion->validated()['status']) && $validacion->validated()['status'] !== $oldStatus) {
            $newStatus = $validacion->validated()['status'];

            if ($newStatus === 'confirmed') {
                $this->notificationService->enviarConfirmacionCita($cita);
            } elseif ($newStatus === 'cancelled') {
                $motivoCancelacion = 'Estado actualizado a cancelado por ' . ($user->role === 'doctor' ? 'el médico' : ($user->role === 'admin' ? 'el administrador' : 'el paciente'));
                $this->notificationService->enviarCancelacionCita($cita, $motivoCancelacion);
            }
        }

        return response()->json([
            "success" => true,
            "message" => "Cita actualizada correctamente",
            "data" => $cita->load(['patient', 'doctor', 'specialty'])
        ], 200);
    }

    /**
     * Eliminar una cita
     */
    public function destroy(string $id)
    {
        $cita = Appointment::find($id);

        if (!$cita) {
            return response()->json([
                "success" => false,
                "message" => "Cita no encontrada"
            ], 404);
        }

        $user = JWTAuth::user();

        // Verificar permisos: admin puede eliminar cualquier cita, pacientes solo las suyas, doctores solo las suyas
        if ($user->role !== 'admin' && $cita->patient_id !== $user->id && !($user->role === 'doctor' && $cita->doctor_id === $user->id)) {
            return response()->json([
                "success" => false,
                "message" => "No tienes permisos para eliminar esta cita"
            ], 403);
        }

        // Para administradores: pueden eliminar cualquier cita completamente (sin importar estado)
        if ($user->role === 'admin') {
            $cita->delete();
            return response()->json([
                "success" => true,
                "message" => "Cita eliminada completamente del sistema por administrador"
            ], 200);
        }

        // Para doctores: pueden eliminar cualquier cita suya completamente
        if ($user->role === 'doctor' && $cita->doctor_id === $user->id) {
            $cita->delete();
            return response()->json([
                "success" => true,
                "message" => "Cita eliminada completamente del sistema"
            ], 200);
        }

        // Para pacientes: solo pueden cancelar citas pendientes o confirmadas, no eliminar completamente
        if ($cita->patient_id === $user->id) {
            // Verificar si la cita puede ser cancelada
            if (!$cita->canBeCancelled()) {
                return response()->json([
                    "success" => false,
                    "message" => "Esta cita no puede ser cancelada"
                ], 422);
            }

            $cita->update(['status' => 'cancelled']);

            // Enviar notificación de cancelación de cita
            $motivoCancelacion = 'Cancelada por el paciente';
            $this->notificationService->enviarCancelacionCita($cita, $motivoCancelacion);

            return response()->json([
                "success" => true,
                "message" => "Cita cancelada correctamente. El médico ha sido notificado por email.",
                "data" => $cita->load(['doctor', 'specialty']),
                "appointment_details" => [
                    "especialidad" => $cita->specialty->name ?? 'No especificada',
                    "medico" => ($cita->doctor->name ?? '') . ' ' . ($cita->doctor->surname ?? ''),
                    "paciente" => ($cita->patient->name ?? '') . ' ' . ($cita->patient->surname ?? ''),
                    "fecha" => $cita->appointment_date ? \Carbon\Carbon::parse($cita->appointment_date)->format('d/m/Y') : 'No especificada',
                    "hora" => $cita->appointment_date ? \Carbon\Carbon::parse($cita->appointment_date)->format('H:i') : 'No especificada',
                    "motivo" => $cita->reason ?? 'No especificado',
                    "tipo_cita" => $cita->appointment_type ?? 'Consulta general',
                    "estado" => 'CANCELADA',
                    "motivo_cancelacion" => $motivoCancelacion
                ]
            ], 200);
        }

        // Este código ya no se ejecuta para pacientes porque ahora solo cancelan, no eliminan completamente
    }

    /**
     * Obtener citas del paciente autenticado
     */
    public function myAppointments()
    {
        $user = JWTAuth::user();
        
        $citas = Appointment::where('patient_id', $user->id)
            ->with(['doctor', 'specialty'])
            ->orderBy('appointment_date', 'desc')
            ->get();

        return response()->json([
            "success" => true,
            "data" => $citas
        ], 200);
    }

    /**
     * Obtener citas del médico autenticado
     */
    public function doctorAppointments()
    {
        $user = JWTAuth::user();

        $citas = Appointment::where('doctor_id', $user->id)
            ->with(['patient', 'specialty'])
            ->orderBy('appointment_date', 'desc')
            ->get();

        // Contar citas pendientes
        $pendingCount = $citas->where('status', 'pending')->count();

        return response()->json([
            "success" => true,
            "data" => $citas,
            "pending_count" => $pendingCount
        ], 200);
    }

    /**
     * Obtener citas pendientes del médico
     */
    public function pendingAppointments()
    {
        $user = JWTAuth::user();
        
        $citas = Appointment::where('doctor_id', $user->id)
            ->where('status', 'pending')
            ->with(['patient', 'specialty'])
            ->orderBy('appointment_date', 'asc')
            ->get();

        return response()->json([
            "success" => true,
            "data" => $citas
        ], 200);
    }

    /**
     * Aceptar una cita (médico)
     */
    public function acceptAppointment(string $id)
    {
        $cita = Appointment::find($id);

        if (!$cita) {
            return response()->json([
                "success" => false,
                "message" => "Cita no encontrada"
            ], 404);
        }

        $user = JWTAuth::user();

        // Verificar que el usuario es el médico de la cita
        if ($cita->doctor_id !== $user->id) {
            return response()->json([
                "success" => false,
                "message" => "No tienes permisos para aceptar esta cita"
            ], 403);
        }

        if ($cita->status !== 'pending') {
            return response()->json([
                "success" => false,
                "message" => "Esta cita ya ha sido procesada"
            ], 422);
        }

        $cita->update(['status' => 'confirmed']);

        // Enviar notificación de confirmación de cita
        $this->notificationService->enviarConfirmacionCita($cita);

        return response()->json([
            "success" => true,
            "message" => "Cita confirmada correctamente. El paciente ha sido notificado por email.",
            "data" => $cita->load(['patient', 'specialty']),
            "appointment_details" => [
                "especialidad" => $cita->specialty->name ?? 'No especificada',
                "medico" => ($cita->doctor->name ?? '') . ' ' . ($cita->doctor->surname ?? ''),
                "paciente" => ($cita->patient->name ?? '') . ' ' . ($cita->patient->surname ?? ''),
                "fecha" => $cita->appointment_date ? \Carbon\Carbon::parse($cita->appointment_date)->format('d/m/Y') : 'No especificada',
                "hora" => $cita->appointment_date ? \Carbon\Carbon::parse($cita->appointment_date)->format('H:i') : 'No especificada',
                "motivo" => $cita->reason ?? 'No especificado',
                "tipo_cita" => $cita->appointment_type ?? 'Consulta general',
                "estado" => 'CONFIRMADA'
            ]
        ], 200);
    }

    /**
     * Rechazar una cita (médico)
     */
    public function rejectAppointment(string $id, Request $request)
    {
        $cita = Appointment::find($id);

        if (!$cita) {
            return response()->json([
                "success" => false,
                "message" => "Cita no encontrada"
            ], 404);
        }

        $user = JWTAuth::user();

        // Verificar que el usuario es el médico de la cita
        if ($cita->doctor_id !== $user->id) {
            return response()->json([
                "success" => false,
                "message" => "No tienes permisos para rechazar esta cita"
            ], 403);
        }

        if ($cita->status !== 'pending') {
            return response()->json([
                "success" => false,
                "message" => "Esta cita ya ha sido procesada"
            ], 422);
        }

        $validation = Validator::make($request->all(), [
            'observations' => 'required|string|max:500'
        ]);

        if ($validation->fails()) {
            return response()->json([
                "success" => false,
                "errors" => $validation->errors()
            ], 422);
        }

        $cita->update([
            'status' => 'cancelled',
            'observations' => $request->observations
        ]);

        // Enviar notificación de cancelación de cita
        $motivoCancelacion = 'Cita rechazada por el médico: ' . $request->observations;
        $this->notificationService->enviarCancelacionCita($cita, $motivoCancelacion);

        return response()->json([
            "success" => true,
            "message" => "Cita rechazada correctamente. El paciente ha sido notificado por email.",
            "data" => $cita->load(['patient', 'specialty']),
            "appointment_details" => [
                "especialidad" => $cita->specialty->name ?? 'No especificada',
                "medico" => ($cita->doctor->name ?? '') . ' ' . ($cita->doctor->surname ?? ''),
                "paciente" => ($cita->patient->name ?? '') . ' ' . ($cita->patient->surname ?? ''),
                "fecha" => $cita->appointment_date ? \Carbon\Carbon::parse($cita->appointment_date)->format('d/m/Y') : 'No especificada',
                "hora" => $cita->appointment_date ? \Carbon\Carbon::parse($cita->appointment_date)->format('H:i') : 'No especificada',
                "motivo" => $cita->reason ?? 'No especificado',
                "tipo_cita" => $cita->appointment_type ?? 'Consulta general',
                "estado" => 'CANCELADA',
                "motivo_cancelacion" => 'Cita rechazada por el médico: ' . ($cita->observations ?? 'No especificado')
            ]
        ], 200);
    }

    /**
     * Completar una cita (médico)
     */
    public function completeAppointment(string $id, Request $request)
    {
        $cita = Appointment::find($id);

        if (!$cita) {
            return response()->json([
                "success" => false,
                "message" => "Cita no encontrada"
            ], 404);
        }

        $user = JWTAuth::user();

        // Verificar que el usuario es el médico de la cita
        if ($cita->doctor_id !== $user->id) {
            return response()->json([
                "success" => false,
                "message" => "No tienes permisos para completar esta cita"
            ], 403);
        }

        if ($cita->status !== 'confirmed') {
            return response()->json([
                "success" => false,
                "message" => "Solo se pueden completar citas confirmadas"
            ], 422);
        }

        $validation = Validator::make($request->all(), [
            'diagnosis' => 'required|string|max:1000',
            'observations' => 'nullable|string|max:1000',
            'prescription' => 'nullable|string|max:1000',
            'cost' => 'nullable|numeric|min:0'
        ]);

        if ($validation->fails()) {
            return response()->json([
                "success" => false,
                "errors" => $validation->errors()
            ], 422);
        }

        $cita->update([
            'status' => 'completed',
            'diagnosis' => $request->diagnosis,
            'observations' => $request->observations,
            'prescription' => $request->prescription,
            'cost' => $request->cost
        ]);

        return response()->json([
            "success" => true,
            "message" => "Cita completada correctamente",
            "data" => $cita->load(['patient', 'specialty'])
        ], 200);
    }

    /**
     * Reagendar una cita
     */
    public function rescheduleAppointment(string $id, Request $request)
    {
        $cita = Appointment::find($id);

        if (!$cita) {
            return response()->json([
                "success" => false,
                "message" => "Cita no encontrada"
            ], 404);
        }

        $user = JWTAuth::user();

        // Verificar permisos (paciente o médico de la cita)
        if ($cita->patient_id !== $user->id && $cita->doctor_id !== $user->id) {
            return response()->json([
                "success" => false,
                "message" => "No tienes permisos para reagendar esta cita"
            ], 403);
        }

        if (!$cita->canBeRescheduled()) {
            return response()->json([
                "success" => false,
                "message" => "Esta cita no puede ser reagendada"
            ], 422);
        }

        $validation = Validator::make($request->all(), [
            'appointment_date' => 'required|date|after:now'
        ]);

        if ($validation->fails()) {
            return response()->json([
                "success" => false,
                "errors" => $validation->errors()
            ], 422);
        }

        $newAppointmentDateTime = $request->appointment_date . ' ' . ($request->time ?? '00:00') . ':00';

        // Verificar que la nueva fecha y hora estén dentro del horario del médico
        $dayOfWeek = strtolower(date('l', strtotime($request->appointment_date)));
        $schedule = \App\Models\Schedule::where('doctor_id', $cita->doctor_id)
            ->where('day_of_week', $dayOfWeek)
            ->where('is_available', true)
            ->where('start_time', '<=', ($request->time ?? '00:00'))
            ->where('end_time', '>', ($request->time ?? '00:00'))
            ->first();

        if (!$schedule) {
            return response()->json([
                "success" => false,
                "message" => "El médico no está disponible en esa fecha y hora"
            ], 422);
        }

        // Verificar disponibilidad del médico en la nueva fecha
        $existingAppointment = Appointment::where('doctor_id', $cita->doctor_id)
            ->where('appointment_date', $newAppointmentDateTime)
            ->where('id', '!=', $cita->id)
            ->whereIn('status', ['pending', 'confirmed'])
            ->first();

        if ($existingAppointment) {
            return response()->json([
                "success" => false,
                "message" => "El médico ya tiene una cita programada en esa fecha y hora"
            ], 422);
        }

        $cita->update([
            'appointment_date' => $newAppointmentDateTime,
            'status' => 'pending' // Volver a pendiente para nueva confirmación
        ]);

        return response()->json([
            "success" => true,
            "message" => "Cita reagendada correctamente",
            "data" => $cita->load(['patient', 'doctor', 'specialty'])
        ], 200);
    }

    /**
     * Obtener historial de pacientes atendidos (médico)
     */
    public function patientHistory()
    {
        $user = JWTAuth::user();
        
        $citas = Appointment::where('doctor_id', $user->id)
            ->where('status', 'completed')
            ->with(['patient', 'specialty'])
            ->orderBy('appointment_date', 'desc')
            ->get();

        return response()->json([
            "success" => true,
            "data" => $citas
        ], 200);
    }

    /**
     * Obtener citas por especialidad
     */
    public function bySpecialty(Request $request)
    {
        $validation = Validator::make($request->all(), [
            'specialty_id' => 'required|exists:specialties,id'
        ]);

        if ($validation->fails()) {
            return response()->json([
                "success" => false,
                "errors" => $validation->errors()
            ], 422);
        }

        $citas = Appointment::where('specialty_id', $request->specialty_id)
            ->with(['patient', 'doctor', 'specialty'])
            ->orderBy('appointment_date', 'desc')
            ->get();

        return response()->json([
            "success" => true,
            "data" => $citas
        ], 200);
    }

    /**
     * Obtener médicos disponibles por especialidad
     */
    public function availableDoctors(Request $request)
    {
        $validation = Validator::make($request->all(), [
            'specialty_id' => 'required|exists:specialties,id',
            'appointment_date' => 'required|date|after:now'
        ]);

        if ($validation->fails()) {
            return response()->json([
                "success" => false,
                "errors" => $validation->errors()
            ], 422);
        }

        // Obtener médicos de la especialidad
        $doctors = User::where('role', 'doctor')
            ->where('specialty_id', $request->specialty_id)
            ->with('specialty')
            ->get();

        $dayOfWeek = strtolower(date('l', strtotime($request->appointment_date)));

        // Filtrar médicos disponibles en la fecha especificada
        $availableDoctors = $doctors->filter(function($doctor) use ($request, $dayOfWeek) {
            // Verificar horario
            $schedule = \App\Models\Schedule::where('doctor_id', $doctor->id)
                ->where('day_of_week', $dayOfWeek)
                ->where('is_available', true)
                ->first();

            if (!$schedule) return false;

            // Verificar que no tenga cita en esa fecha
            $hasAppointment = Appointment::where('doctor_id', $doctor->id)
                ->where('appointment_date', $request->appointment_date)
                ->whereIn('status', ['pending', 'confirmed'])
                ->exists();

            return !$hasAppointment;
        });

        return response()->json([
            "success" => true,
            "data" => $availableDoctors->values()
        ], 200);
    }

    /**
     * Verificar citas que ya no son válidas por cambios de horario
     */
    public function checkInvalidAppointments()
    {
        $user = JWTAuth::user();

        if ($user->role !== 'admin' && $user->role !== 'doctor') {
            return response()->json([
                "success" => false,
                "message" => "No tienes permisos para esta función"
            ], 403);
        }

        $query = Appointment::where('appointment_date', '>', now())
            ->whereIn('status', ['pending', 'confirmed'])
            ->with(['patient', 'doctor', 'specialty']);

        // Si es doctor, solo sus citas
        if ($user->role === 'doctor') {
            $query->where('doctor_id', $user->id);
        }

        $appointments = $query->get();
        $invalidAppointments = [];

        foreach ($appointments as $appointment) {
            $appointmentDate = \Carbon\Carbon::parse($appointment->appointment_date);
            $dayOfWeek = strtolower($appointmentDate->format('l'));
            $appointmentTime = $appointmentDate->format('H:i');

            // Verificar si hay horario disponible para esta cita
            $schedule = \App\Models\Schedule::where('doctor_id', $appointment->doctor_id)
                ->where('day_of_week', $dayOfWeek)
                ->where('is_available', true)
                ->where('start_time', '<=', $appointmentTime)
                ->where('end_time', '>', $appointmentTime)
                ->first();

            if (!$schedule) {
                $invalidAppointments[] = $appointment;
            }
        }

        return response()->json([
            "success" => true,
            "data" => $invalidAppointments,
            "total_invalid" => count($invalidAppointments)
        ], 200);
    }


}