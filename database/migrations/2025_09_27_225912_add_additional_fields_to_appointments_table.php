<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            // Campos adicionales para el sistema de citas médicas
            $table->text('reason')->nullable()->comment('Motivo de la cita médica');
            $table->text('observations')->nullable()->comment('Observaciones del médico');
            $table->text('diagnosis')->nullable()->comment('Diagnóstico del médico');
            $table->text('prescription')->nullable()->comment('Prescripción médica');
            $table->string('appointment_type')->default('consultation')->comment('Tipo de cita: consultation, follow_up, emergency');
            $table->decimal('cost', 8, 2)->nullable()->comment('Costo de la consulta');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            // Eliminar los campos adicionales
            $table->dropColumn([
                'reason',
                'observations', 
                'diagnosis',
                'prescription',
                'appointment_type',
                'cost'
            ]);
        });
    }
};
