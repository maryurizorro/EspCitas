<?php

namespace App\Http\Controllers;

use App\Models\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Tymon\JWTAuth\Facades\JWTAuth;

class ScheduleController extends Controller
{
    /**
     * Obtener el horario del médico autenticado
     */
    public function getMySchedule()
    {
        $user = JWTAuth::user();

        if ($user->role !== 'doctor') {
            return response()->json([
                "success" => false,
                "message" => "Solo los médicos pueden acceder a esta función"
            ], 403);
        }

        $schedules = Schedule::where('doctor_id', $user->id)
            ->orderBy('day_of_week')
            ->get();

        return response()->json([
            "success" => true,
            "data" => $schedules
        ], 200);
    }

    /**
     * Actualizar el horario del médico autenticado
     */
    public function updateMySchedule(Request $request)
    {
        $user = JWTAuth::user();

        if ($user->role !== 'doctor') {
            return response()->json([
                "success" => false,
                "message" => "Solo los médicos pueden acceder a esta función"
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'schedules' => 'required|array',
            'schedules.*.day_of_week' => 'required|in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
            'schedules.*.start_time' => 'required|date_format:H:i',
            'schedules.*.end_time' => 'required|date_format:H:i|after:schedules.*.start_time',
            'schedules.*.is_available' => 'required|boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                "success" => false,
                "errors" => $validator->errors()
            ], 422);
        }

        // Verificar citas existentes que puedan verse afectadas por el cambio de horario
        $conflictingAppointments = [];
        $futureAppointments = \App\Models\Appointment::where('doctor_id', $user->id)
            ->where('appointment_date', '>', now())
            ->whereIn('status', ['pending', 'confirmed'])
            ->with(['patient'])
            ->get();

        foreach ($futureAppointments as $appointment) {
            $appointmentDate = \Carbon\Carbon::parse($appointment->appointment_date);
            $dayOfWeek = strtolower($appointmentDate->format('l'));
            $appointmentTime = $appointmentDate->format('H:i');

            // Buscar si este día/hora está en el nuevo horario
            $matchingSchedule = collect($request->schedules)->first(function ($schedule) use ($dayOfWeek, $appointmentTime) {
                return $schedule['day_of_week'] === $dayOfWeek &&
                       $schedule['is_available'] &&
                       $schedule['start_time'] <= $appointmentTime &&
                       $schedule['end_time'] > $appointmentTime;
            });

            // Si no hay horario coincidente o el horario no está disponible, marcar como conflicto
            if (!$matchingSchedule) {
                $conflictingAppointments[] = $appointment;
            }
        }

        // Si hay citas conflictivas, cancelarlas automáticamente
        $cancelledCount = 0;
        if (!empty($conflictingAppointments)) {
            foreach ($conflictingAppointments as $appointment) {
                $appointment->update([
                    'status' => 'cancelled',
                    'observations' => 'Cita cancelada automáticamente debido a cambio de horario del médico'
                ]);
                $cancelledCount++;
            }
        }

        // Eliminar horarios existentes
        Schedule::where('doctor_id', $user->id)->delete();

        // Crear nuevos horarios
        $schedules = [];
        foreach ($request->schedules as $scheduleData) {
            $schedules[] = Schedule::create([
                'doctor_id' => $user->id,
                'day_of_week' => $scheduleData['day_of_week'],
                'start_time' => $scheduleData['start_time'],
                'end_time' => $scheduleData['end_time'],
                'is_available' => $scheduleData['is_available']
            ]);
        }

        $message = "Horario actualizado correctamente";
        if ($cancelledCount > 0) {
            $message .= ". Se cancelaron {$cancelledCount} cita(s) que ya no coinciden con tu nuevo horario.";
        }

        return response()->json([
            "success" => true,
            "message" => $message,
            "data" => $schedules,
            "cancelled_appointments" => $cancelledCount
        ], 200);
    }

    /**
     * Obtener horarios de un médico específico (para admins)
     */
    public function getDoctorSchedule($doctorId)
    {
        $user = JWTAuth::user();

        if ($user->role !== 'admin') {
            return response()->json([
                "success" => false,
                "message" => "No tienes permisos para ver horarios de médicos"
            ], 403);
        }

        $schedules = Schedule::where('doctor_id', $doctorId)
            ->orderBy('day_of_week')
            ->get();

        return response()->json([
            "success" => true,
            "data" => $schedules
        ], 200);
    }
}
