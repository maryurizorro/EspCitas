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

        return response()->json([
            "success" => true,
            "message" => "Horario actualizado correctamente",
            "data" => $schedules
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
