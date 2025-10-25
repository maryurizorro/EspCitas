<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class CitaNotificationService
{
    /**
     * Envía notificación cuando se crea una nueva cita (estado programada)
     */
    public function enviarNotificacionCitaProgramada(Appointment $appointment)
    {
        try {
            $patient = $appointment->patient;

            if (!$patient || !$patient->email) {
                Log::warning('No se puede enviar notificación de cita programada: paciente sin email', [
                    'appointment_id' => $appointment->id,
                    'patient_id' => $appointment->patient_id
                ]);
                return false;
            }

            $appointmentDate = Carbon::parse($appointment->appointment_date);

            $statusText = match($appointment->status) {
                'pending' => 'PENDIENTE DE CONFIRMACIÓN',
                'confirmed' => 'CONFIRMADA',
                'completed' => 'COMPLETADA',
                'cancelled' => 'CANCELADA',
                default => 'DESCONOCIDO'
            };

            $datosCita = [
                'paciente_nombre' => $patient->name . ' ' . $patient->surname,
                'medico_nombre' => $appointment->doctor->name . ' ' . $appointment->doctor->surname,
                'especialidad' => $appointment->specialty->name ?? 'No especificada',
                'fecha' => $appointmentDate->format('d/m/Y'),
                'hora' => $appointmentDate->format('H:i'),
                'motivo' => $appointment->reason ?? 'No especificado',
                'tipo_cita' => $appointment->appointment_type ?? 'Consulta general',
                'estado' => $statusText,
                'observaciones' => $appointment->observations ?? 'Sin observaciones'
            ];

            Mail::send('emails.cita-programada', $datosCita, function ($message) use ($patient, $appointmentDate) {
                $message->to($patient->email, $patient->name . ' ' . $patient->surname)
                        ->subject('📅 Cita Médica Programada - Pendiente de Confirmación - ' . $appointmentDate->format('d/m/Y'));
            });

            Log::info('Notificación de cita programada enviada exitosamente', [
                'appointment_id' => $appointment->id,
                'patient_email' => $patient->email
            ]);

            return true;

        } catch (\Exception $e) {
            Log::error('Error al enviar notificación de cita programada', [
                'appointment_id' => $appointment->id,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Envía notificación de confirmación de cita al paciente
     */
    public function enviarConfirmacionCita(Appointment $appointment)
    {
        try {
            $patient = $appointment->patient;

            if (!$patient || !$patient->email) {
                Log::warning('No se puede enviar confirmación: paciente sin email', [
                    'appointment_id' => $appointment->id,
                    'patient_id' => $appointment->patient_id
                ]);
                return false;
            }

            $appointmentDate = Carbon::parse($appointment->appointment_date);

            $statusText = match($appointment->status) {
                'pending' => 'PENDIENTE DE CONFIRMACIÓN',
                'confirmed' => 'CONFIRMADA',
                'completed' => 'COMPLETADA',
                'cancelled' => 'CANCELADA',
                default => 'DESCONOCIDO'
            };

            $datosCita = [
                'paciente_nombre' => $patient->name . ' ' . $patient->surname,
                'medico_nombre' => $appointment->doctor->name . ' ' . $appointment->doctor->surname,
                'especialidad' => $appointment->specialty->name ?? 'No especificada',
                'fecha' => $appointmentDate->format('d/m/Y'),
                'hora' => $appointmentDate->format('H:i'),
                'motivo' => $appointment->reason ?? 'No especificado',
                'tipo_cita' => $appointment->appointment_type ?? 'Consulta general',
                'estado' => $statusText,
                'observaciones' => $appointment->observations ?? 'Sin observaciones'
            ];

            Mail::send('emails.cita-confirmada', $datosCita, function ($message) use ($patient, $appointmentDate) {
                $message->to($patient->email, $patient->name . ' ' . $patient->surname)
                        ->subject('✅ Cita Médica Confirmada - ' . $appointmentDate->format('d/m/Y'));
            });

            Log::info('Confirmación de cita enviada exitosamente', [
                'appointment_id' => $appointment->id,
                'patient_email' => $patient->email
            ]);

            return true;

        } catch (\Exception $e) {
            Log::error('Error al enviar confirmación de cita', [
                'appointment_id' => $appointment->id,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Envía notificación de cancelación de cita al paciente
     */
    public function enviarCancelacionCita(Appointment $appointment, $motivoCancelacion = null)
    {
        try {
            $patient = $appointment->patient;

            if (!$patient || !$patient->email) {
                Log::warning('No se puede enviar cancelación: paciente sin email', [
                    'appointment_id' => $appointment->id,
                    'patient_id' => $appointment->patient_id
                ]);
                return false;
            }

            $appointmentDate = Carbon::parse($appointment->appointment_date);

            $statusText = match($appointment->status) {
                'pending' => 'PENDIENTE DE CONFIRMACIÓN',
                'confirmed' => 'CONFIRMADA',
                'completed' => 'COMPLETADA',
                'cancelled' => 'CANCELADA',
                default => 'DESCONOCIDO'
            };

            $datosCita = [
                'paciente_nombre' => $patient->name . ' ' . $patient->surname,
                'medico_nombre' => $appointment->doctor->name . ' ' . $appointment->doctor->surname,
                'especialidad' => $appointment->specialty->name ?? 'No especificada',
                'fecha' => $appointmentDate->format('d/m/Y'),
                'hora' => $appointmentDate->format('H:i'),
                'motivo' => $appointment->reason ?? 'No especificado',
                'tipo_cita' => $appointment->appointment_type ?? 'Consulta general',
                'estado' => $statusText,
                'observaciones' => $appointment->observations ?? 'Sin observaciones',
                'motivo_cancelacion' => $motivoCancelacion ?? 'No especificado'
            ];

            Mail::send('emails.cita-cancelada', $datosCita, function ($message) use ($patient, $appointmentDate) {
                $message->to($patient->email, $patient->name . ' ' . $patient->surname)
                        ->subject('❌ Cita Médica Cancelada - ' . $appointmentDate->format('d/m/Y'));
            });

            Log::info('Cancelación de cita enviada exitosamente', [
                'appointment_id' => $appointment->id,
                'patient_email' => $patient->email
            ]);

            return true;

        } catch (\Exception $e) {
            Log::error('Error al enviar cancelación de cita', [
                'appointment_id' => $appointment->id,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }
}
