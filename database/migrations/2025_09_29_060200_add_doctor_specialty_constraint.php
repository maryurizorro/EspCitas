<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::unprepared('
            CREATE TRIGGER check_doctor_specialty_before_insert
            BEFORE INSERT ON users
            FOR EACH ROW
            BEGIN
                IF NEW.role = "doctor" AND NEW.specialty_id IS NULL THEN
                    SIGNAL SQLSTATE "45000" SET MESSAGE_TEXT = "Doctors must have a specialty";
                END IF;
            END
        ');

        DB::unprepared('
            CREATE TRIGGER check_doctor_specialty_before_update
            BEFORE UPDATE ON users
            FOR EACH ROW
            BEGIN
                IF NEW.role = "doctor" AND NEW.specialty_id IS NULL THEN
                    SIGNAL SQLSTATE "45000" SET MESSAGE_TEXT = "Doctors must have a specialty";
                END IF;
            END
        ');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS check_doctor_specialty_before_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS check_doctor_specialty_before_update');
    }
};
