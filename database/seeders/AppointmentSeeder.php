<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\User;
use App\Models\Specialty;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class AppointmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $doctors = User::where('role', 'doctor')->get();
        $patients = User::where('role', 'patient')->get();
        $specialties = Specialty::all();

        if ($doctors->isEmpty() || $patients->isEmpty() || $specialties->isEmpty()) {
            $this->command->warn('No hay doctores, pacientes o especialidades. Ejecuta primero SpecialtySeeder y UserSeeder.');
            return;
        }

        $appointments = [];

        // Crear citas para los últimos 30 días y próximos 30 días
        for ($i = 0; $i < 50; $i++) {
            $doctor = $doctors->random();
            $patient = $patients->random();
            $specialty = $specialties->random();
            
            // Asegurar que el doctor pertenece a la especialidad
            if ($doctor->specialty_id !== $specialty->id) {
                $specialty = Specialty::find($doctor->specialty_id);
            }

            // Generar fecha aleatoria entre -30 y +30 días
            $daysOffset = rand(-30, 30);
            $appointmentDate = now()->addDays($daysOffset)->setTime(
                rand(8, 17), // Hora entre 8 AM y 5 PM
                rand(0, 59) // Minutos aleatorios
            );

            // Determinar estado basado en la fecha
            $status = 'pending';
            if ($appointmentDate < now()) {
                $status = rand(0, 1) ? 'completed' : 'cancelled';
            } elseif ($appointmentDate < now()->addDays(7)) {
                $status = rand(0, 1) ? 'confirmed' : 'pending';
            }

            $appointmentTypes = ['consultation', 'follow_up', 'emergency'];
            $reasons = [
                'Consulta de rutina',
                'Dolor de cabeza',
                'Dolor abdominal',
                'Fiebre',
                'Control de presión arterial',
                'Revisión de medicamentos',
                'Síntomas de gripe',
                'Dolor en las articulaciones',
                'Problemas de sueño',
                'Ansiedad',
                'Dolor de espalda',
                'Problemas digestivos',
                'Fatiga',
                'Mareos',
                'Control de diabetes',
            ];

            $diagnoses = [
                'Hipertensión arterial',
                'Diabetes tipo 2',
                'Gripe común',
                'Migraña',
                'Gastritis',
                'Artritis',
                'Ansiedad generalizada',
                'Insomnio',
                'Lumbalgia',
                'Síndrome del intestino irritable',
                'Anemia',
                'Vértigo',
                'Bronquitis',
                'Dermatitis',
                'Infección urinaria',
            ];

            $prescriptions = [
                'Paracetamol 500mg cada 8 horas por 5 días',
                'Ibuprofeno 400mg cada 12 horas por 3 días',
                'Omeprazol 20mg en ayunas por 30 días',
                'Lorazepam 1mg al acostarse por 15 días',
                'Metformina 500mg cada 12 horas',
                'Losartán 50mg una vez al día',
                'Amoxicilina 500mg cada 8 horas por 7 días',
                'Cetirizina 10mg una vez al día',
                'Diclofenaco gel aplicar 3 veces al día',
                'Vitamina D3 1000 UI una vez al día',
            ];

            $observations = [
                'Paciente colaborador, sigue indicaciones médicas',
                'Requiere seguimiento en 15 días',
                'Paciente con buena evolución',
                'Necesita estudios complementarios',
                'Paciente ansioso, requiere tranquilización',
                'Buen control de síntomas',
                'Paciente informado sobre su condición',
                'Requiere cambio de medicación',
                'Paciente estable, continuar tratamiento',
                'Seguimiento telefónico en 1 semana',
            ];

            $appointment = [
                'doctor_id' => $doctor->id,
                'patient_id' => $patient->id,
                'specialty_id' => $specialty->id,
                'appointment_date' => $appointmentDate,
                'status' => $status,
                'reason' => $reasons[array_rand($reasons)],
                'appointment_type' => $appointmentTypes[array_rand($appointmentTypes)],
                'cost' => rand(50000, 200000), // Costo entre $50,000 y $200,000 COP
                'created_at' => now()->subDays(rand(1, 60)),
                'updated_at' => now()->subDays(rand(1, 60)),
            ];

            // Agregar campos adicionales si la cita está completada
            if ($status === 'completed') {
                $appointment['diagnosis'] = $diagnoses[array_rand($diagnoses)];
                $appointment['observations'] = $observations[array_rand($observations)];
                $appointment['prescription'] = $prescriptions[array_rand($prescriptions)];
            } else {
                $appointment['diagnosis'] = null;
                $appointment['observations'] = null;
                $appointment['prescription'] = null;
            }

            // Agregar observaciones si está cancelada
            if ($status === 'cancelled') {
                $appointment['observations'] = 'Cita cancelada por el paciente';
            }

            $appointments[] = $appointment;
        }

        // Insertar todas las citas
        Appointment::insert($appointments);

        $this->command->info('Se crearon ' . count($appointments) . ' citas de prueba.');
    }
}