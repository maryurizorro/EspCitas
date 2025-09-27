<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Specialty;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Crear administrador
        User::create([
            'name' => 'Admin',
            'surname' => 'Sistema',
            'email' => 'admin@eps.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'specialty_id' => null,
        ]);

        // Obtener especialidades para asignar a médicos
        $specialties = Specialty::all();

        // Crear médicos
        $doctors = [
            [
                'name' => 'Dr. Carlos',
                'surname' => 'Mendoza',
                'email' => 'carlos.mendoza@eps.com',
                'role' => 'doctor',
                'specialty_id' => $specialties->where('name', 'Medicina General')->first()->id,
            ],
            [
                'name' => 'Dra. Ana',
                'surname' => 'Rodríguez',
                'email' => 'ana.rodriguez@eps.com',
                'role' => 'doctor',
                'specialty_id' => $specialties->where('name', 'Cardiología')->first()->id,
            ],
            [
                'name' => 'Dr. Luis',
                'surname' => 'García',
                'email' => 'luis.garcia@eps.com',
                'role' => 'doctor',
                'specialty_id' => $specialties->where('name', 'Dermatología')->first()->id,
            ],
            [
                'name' => 'Dra. María',
                'surname' => 'López',
                'email' => 'maria.lopez@eps.com',
                'role' => 'doctor',
                'specialty_id' => $specialties->where('name', 'Ginecología')->first()->id,
            ],
            [
                'name' => 'Dr. Pedro',
                'surname' => 'Martínez',
                'email' => 'pedro.martinez@eps.com',
                'role' => 'doctor',
                'specialty_id' => $specialties->where('name', 'Pediatría')->first()->id,
            ],
            [
                'name' => 'Dra. Carmen',
                'surname' => 'Fernández',
                'email' => 'carmen.fernandez@eps.com',
                'role' => 'doctor',
                'specialty_id' => $specialties->where('name', 'Neurología')->first()->id,
            ],
            [
                'name' => 'Dr. Roberto',
                'surname' => 'Sánchez',
                'email' => 'roberto.sanchez@eps.com',
                'role' => 'doctor',
                'specialty_id' => $specialties->where('name', 'Oftalmología')->first()->id,
            ],
            [
                'name' => 'Dra. Laura',
                'surname' => 'González',
                'email' => 'laura.gonzalez@eps.com',
                'role' => 'doctor',
                'specialty_id' => $specialties->where('name', 'Ortopedia')->first()->id,
            ],
            [
                'name' => 'Dr. Miguel',
                'surname' => 'Hernández',
                'email' => 'miguel.hernandez@eps.com',
                'role' => 'doctor',
                'specialty_id' => $specialties->where('name', 'Psiquiatría')->first()->id,
            ],
            [
                'name' => 'Dra. Isabel',
                'surname' => 'Jiménez',
                'email' => 'isabel.jimenez@eps.com',
                'role' => 'doctor',
                'specialty_id' => $specialties->where('name', 'Urología')->first()->id,
            ],
        ];

        foreach ($doctors as $doctor) {
            User::create([
                'name' => $doctor['name'],
                'surname' => $doctor['surname'],
                'email' => $doctor['email'],
                'password' => Hash::make('password'),
                'role' => $doctor['role'],
                'specialty_id' => $doctor['specialty_id'],
            ]);
        }

        // Crear pacientes
        $patients = [
            [
                'name' => 'Juan',
                'surname' => 'Pérez',
                'email' => 'juan.perez@email.com',
                'role' => 'patient',
            ],
            [
                'name' => 'María',
                'surname' => 'González',
                'email' => 'maria.gonzalez@email.com',
                'role' => 'patient',
            ],
            [
                'name' => 'Carlos',
                'surname' => 'López',
                'email' => 'carlos.lopez@email.com',
                'role' => 'patient',
            ],
            [
                'name' => 'Ana',
                'surname' => 'Martínez',
                'email' => 'ana.martinez@email.com',
                'role' => 'patient',
            ],
            [
                'name' => 'Luis',
                'surname' => 'Rodríguez',
                'email' => 'luis.rodriguez@email.com',
                'role' => 'patient',
            ],
            [
                'name' => 'Carmen',
                'surname' => 'Sánchez',
                'email' => 'carmen.sanchez@email.com',
                'role' => 'patient',
            ],
            [
                'name' => 'Pedro',
                'surname' => 'Fernández',
                'email' => 'pedro.fernandez@email.com',
                'role' => 'patient',
            ],
            [
                'name' => 'Laura',
                'surname' => 'García',
                'email' => 'laura.garcia@email.com',
                'role' => 'patient',
            ],
            [
                'name' => 'Roberto',
                'surname' => 'Hernández',
                'email' => 'roberto.hernandez@email.com',
                'role' => 'patient',
            ],
            [
                'name' => 'Isabel',
                'surname' => 'Jiménez',
                'email' => 'isabel.jimenez@email.com',
                'role' => 'patient',
            ],
            [
                'name' => 'Miguel',
                'surname' => 'Ruiz',
                'email' => 'miguel.ruiz@email.com',
                'role' => 'patient',
            ],
            [
                'name' => 'Elena',
                'surname' => 'Díaz',
                'email' => 'elena.diaz@email.com',
                'role' => 'patient',
            ],
            [
                'name' => 'Francisco',
                'surname' => 'Moreno',
                'email' => 'francisco.moreno@email.com',
                'role' => 'patient',
            ],
            [
                'name' => 'Patricia',
                'surname' => 'Álvarez',
                'email' => 'patricia.alvarez@email.com',
                'role' => 'patient',
            ],
            [
                'name' => 'Antonio',
                'surname' => 'Romero',
                'email' => 'antonio.romero@email.com',
                'role' => 'patient',
            ],
        ];

        foreach ($patients as $patient) {
            User::create([
                'name' => $patient['name'],
                'surname' => $patient['surname'],
                'email' => $patient['email'],
                'password' => Hash::make('password'),
                'role' => $patient['role'],
                'specialty_id' => null,
            ]);
        }
    }
}