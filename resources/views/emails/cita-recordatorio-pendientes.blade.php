<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recordatorio de Citas Pendientes</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f4f4f4;
        }
        .container {
            background-color: #ffffff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            padding: 20px;
            background: linear-gradient(135deg, #ffc107, #e0a800);
            color: white;
            border-radius: 8px;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
        }
        .reminder-icon {
            font-size: 48px;
            margin-bottom: 10px;
        }
        .info-section {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
            border-left: 4px solid #ffc107;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            margin: 10px 0;
            padding: 8px 0;
            border-bottom: 1px solid #e9ecef;
        }
        .info-row:last-child {
            border-bottom: none;
        }
        .label {
            font-weight: bold;
            color: #495057;
        }
        .value {
            color: #212529;
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            padding: 20px;
            background-color: #e9ecef;
            border-radius: 8px;
            font-size: 14px;
            color: #6c757d;
        }
        .highlight {
            background-color: #fff3cd;
            padding: 15px;
            border-radius: 5px;
            border: 1px solid #ffeaa7;
            margin: 20px 0;
        }
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background-color: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin: 10px 5px;
        }
        .btn:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="reminder-icon">🔔</div>
            <h1>Recordatorio de Citas Pendientes</h1>
            <p>Tiene citas pendientes que requieren su atención</p>
        </div>

        <div class="highlight">
            <strong>¡Acción requerida!</strong> Tiene {{ $cantidad_pendientes }} cita(s) pendiente(s) que necesitan ser revisada(s) y confirmada(s).
        </div>

        <div class="info-section">
            <h3 style="margin-top: 0; color: #ffc107;">📋 Resumen de Citas Pendientes</h3>
            
            <div class="info-row">
                <span class="label">👨‍⚕️ Médico:</span>
                <span class="value">{{ $medico_nombre }}</span>
            </div>
            
            <div class="info-row">
                <span class="label">🏥 Especialidad:</span>
                <span class="value">{{ $especialidad }}</span>
            </div>
            
            <div class="info-row">
                <span class="label">⏳ Citas Pendientes:</span>
                <span class="value" style="color: #ffc107; font-weight: bold;">{{ $cantidad_pendientes }}</span>
            </div>
        </div>

        <div class="highlight">
            <strong>⏰ Próximos pasos:</strong>
            <ul style="margin: 10px 0;">
                <li>Revise sus citas pendientes en el sistema</li>
                <li>Confirme o rechace las citas según su disponibilidad</li>
                <li>Los pacientes están esperando su respuesta</li>
                <li>Actúe lo antes posible para evitar inconvenientes</li>
            </ul>
        </div>

        <div style="background-color: #f8f9fa; padding: 15px; border-radius: 5px; border: 1px solid #dee2e6; margin: 20px 0;">
            <strong>📞 Información de contacto:</strong>
            <p style="margin: 10px 0;">Si tiene alguna pregunta, contacte con el administrador del sistema.</p>
        </div>

        <div class="footer">
            <p><strong>Sistema de Gestión de Citas Médicas</strong></p>
            <p>Este es un correo automático, por favor no responda a este mensaje.</p>
            <p>Recuerde revisar regularmente sus citas pendientes.</p>
        </div>
    </div>
</body>
</html>