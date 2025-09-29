<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            SpecialtySeeder::class,
            UserSeeder::class,
            ScheduleSeeder::class,
            AppointmentSeeder::class,
        ]);

        $this->command->info('Base de datos poblada con datos de prueba exitosamente.');
        $this->command->info('Credenciales de acceso:');
        $this->command->info('Admin: admin@eps.com / password');
        $this->command->info('Médico: carlos.mendoza@eps.com / password');
        $this->command->info('Paciente: juan.perez@email.com / password');
    }
}
