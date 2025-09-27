<?php

namespace Database\Seeders;

use App\Models\Specialty;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SpecialtySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $specialties = [
            [
                'name' => 'Medicina General',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Cardiología',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Dermatología',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Ginecología',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Pediatría',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Neurología',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Oftalmología',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Ortopedia',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Psiquiatría',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Urología',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Endocrinología',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Gastroenterología',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Neumología',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Oncología',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Radiología',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        Specialty::insert($specialties);
    }
}