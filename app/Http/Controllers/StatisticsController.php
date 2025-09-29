<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StatisticsController extends Controller
{
    /**
     * Obtener estadísticas generales del sistema
     */
    public function general()
    {
        try {
            $estadisticas = [
                // Estadísticas de usuarios
                'usuarios' => [
                    'total' => User::count(),
                    'medicos' => User::where('role', 'doctor')->count(),
                    'pacientes' => User::where('role', 'patient')->count(),
                    'administradores' => User::where('role', 'admin')->count(),
                ],
                
                // Estadísticas de citas
                'citas' => [
                    'total' => Appointment::count(),
                    'pendientes' => Appointment::where('status', 'pending')->count(),
                    'confirmadas' => Appointment::where('status', 'confirmed')->count(),
                    'completadas' => Appointment::where('status', 'completed')->count(),
                    'canceladas' => Appointment::where('status', 'cancelled')->count(),
                    'hoy' => Appointment::whereDate('appointment_date', today())->count(),
                    'esta_semana' => Appointment::whereBetween('appointment_date', [
                        now()->startOfWeek(),
                        now()->endOfWeek()
                    ])->count(),
                    'este_mes' => Appointment::whereMonth('appointment_date', now()->month)
                        ->whereYear('appointment_date', now()->year)
                        ->count(),
                ],
                
                // Estadísticas de especialidades
                'especialidades' => [
                    'total' => Specialty::count(),
                    'mas_popular' => $this->obtenerEspecialidadMasPopular(),
                ],
                
                // Estadísticas financieras
                'financiero' => [
                    'ingresos_totales' => Appointment::where('status', 'completed')
                        ->sum('cost') ?? 0,
                    'ingresos_mensuales' => Appointment::where('status', 'completed')
                        ->whereMonth('appointment_date', now()->month)
                        ->whereYear('appointment_date', now()->year)
                        ->sum('cost') ?? 0,
                ]
            ];

            return response()->json([
                'success' => true,
                'data' => $estadisticas
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener estadísticas',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener estadísticas por especialidad
     */
    public function bySpecialty()
    {
        try {
            $specialtyStats = Specialty::withCount(['appointments', 'users'])
                ->with(['appointments' => function($query) {
                    $query->select('specialty_id', 'status')
                        ->selectRaw('COUNT(*) as count')
                        ->groupBy('specialty_id', 'status');
                }])
                ->get()
                ->map(function($specialty) {
                    return [
                        'id' => $specialty->id,
                        'name' => $specialty->name,
                        'doctors_count' => $specialty->users_count,
                        'appointments_count' => $specialty->appointments_count,
                        'appointments_by_status' => $specialty->appointments->groupBy('status')
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => $specialtyStats
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener estadísticas por especialidad',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener estadísticas por médico
     */
    public function byDoctor()
    {
        try {
            $doctorStats = User::where('role', 'doctor')
                ->with(['specialty', 'doctorAppointments'])
                ->get()
                ->map(function($doctor) {
                    $appointments = $doctor->doctorAppointments;
                    return [
                        'id' => $doctor->id,
                        'name' => $doctor->name . ' ' . $doctor->surname,
                        'specialty' => $doctor->specialty->name ?? 'Sin especialidad',
                        'total_appointments' => $appointments->count(),
                        'completed_appointments' => $appointments->where('status', 'completed')->count(),
                        'pending_appointments' => $appointments->where('status', 'pending')->count(),
                        'confirmed_appointments' => $appointments->where('status', 'confirmed')->count(),
                        'cancelled_appointments' => $appointments->where('status', 'cancelled')->count(),
                        'total_revenue' => $appointments->where('status', 'completed')->sum('cost') ?? 0,
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => $doctorStats
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener estadísticas por médico',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener estadísticas de citas por período
     */
    public function appointmentsByPeriod(Request $request)
    {
        try {
            $period = $request->get('period', 'month'); // day, week, month, year
            $startDate = $request->get('start_date');
            $endDate = $request->get('end_date');

            $query = Appointment::query();

            if ($startDate && $endDate) {
                $query->whereBetween('appointment_date', [$startDate, $endDate]);
            } else {
                switch ($period) {
                    case 'day':
                        $query->whereDate('appointment_date', today());
                        break;
                    case 'week':
                        $query->whereBetween('appointment_date', [
                            now()->startOfWeek(),
                            now()->endOfWeek()
                        ]);
                        break;
                    case 'month':
                        $query->whereMonth('appointment_date', now()->month)
                            ->whereYear('appointment_date', now()->year);
                        break;
                    case 'year':
                        $query->whereYear('appointment_date', now()->year);
                        break;
                }
            }

            $appointments = $query->get();
            
            $stats = [
                'period' => $period,
                'total' => $appointments->count(),
                'by_status' => $appointments->groupBy('status')->map->count(),
                'by_specialty' => $appointments->groupBy('specialty_id')->map->count(),
                'by_doctor' => $appointments->groupBy('doctor_id')->map->count(),
                'revenue' => $appointments->where('status', 'completed')->sum('cost') ?? 0,
            ];

            return response()->json([
                'success' => true,
                'data' => $stats
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener estadísticas por período',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener la especialidad más popular
     */
    private function obtenerEspecialidadMasPopular()
    {
        $especialidadMasPopular = Specialty::withCount('appointments')
            ->orderBy('appointments_count', 'desc')
            ->first();

        return $especialidadMasPopular ? [
            'id' => $especialidadMasPopular->id,
            'name' => $especialidadMasPopular->name,
            'appointments_count' => $especialidadMasPopular->appointments_count
        ] : null;
    }

    /**
     * Obtener estadísticas de rendimiento del sistema
     */
    public function performance()
    {
        try {
            $stats = [
                'appointments_today' => Appointment::whereDate('appointment_date', today())->count(),
                'appointments_this_week' => Appointment::whereBetween('appointment_date', [
                    now()->startOfWeek(),
                    now()->endOfWeek()
                ])->count(),
                'cancellation_rate' => $this->getCancellationRate(),
                'completion_rate' => $this->getCompletionRate(),
                'average_appointment_duration' => $this->getAverageAppointmentDuration(),
                'most_active_doctors' => $this->getMostActiveDoctors(),
            ];

            return response()->json([
                'success' => true,
                'data' => $stats
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener estadísticas de rendimiento',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Calcular tasa de cancelación
     */
    private function getCancellationRate()
    {
        $total = Appointment::count();
        $cancelled = Appointment::where('status', 'cancelled')->count();
        
        return $total > 0 ? round(($cancelled / $total) * 100, 2) : 0;
    }

    /**
     * Calcular tasa de finalización
     */
    private function getCompletionRate()
    {
        $total = Appointment::count();
        $completed = Appointment::where('status', 'completed')->count();
        
        return $total > 0 ? round(($completed / $total) * 100, 2) : 0;
    }

    /**
     * Obtener duración promedio de citas (simulado)
     */
    private function getAverageAppointmentDuration()
    {
        // En un sistema real, esto se calcularía basado en timestamps de inicio y fin
        // Por ahora retornamos un valor simulado
        return 30; // minutos
    }

    /**
     * Obtener médicos más activos
     */
    private function getMostActiveDoctors()
    {
        return User::where('role', 'doctor')
            ->withCount('doctorAppointments')
            ->orderBy('doctor_appointments_count', 'desc')
            ->limit(5)
            ->get()
            ->map(function($doctor) {
                return [
                    'id' => $doctor->id,
                    'name' => $doctor->name . ' ' . $doctor->surname,
                    'appointments_count' => $doctor->doctor_appointments_count,
                    'specialty' => $doctor->specialty->name ?? 'Sin especialidad'
                ];
            });
    }
}