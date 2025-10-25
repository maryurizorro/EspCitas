<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cita Médica Confirmada</title>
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
            background: linear-gradient(135deg, #4CAF50, #45a049);
            color: white;
            border-radius: 8px;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
        }
        .success-icon {
            font-size: 48px;
            margin-bottom: 10px;
        }
        .info-section {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
            border-left: 4px solid #4CAF50;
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
            background-color: #d4edda;
            padding: 15px;
            border-radius: 5px;
            border: 1px solid #c3e6cb;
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
            <div class="success-icon">✅</div>
            <h1>Cita Médica Confirmada</h1>
            <p>Su cita ha sido confirmada exitosamente</p>
        </div>

        <div class="highlight">
            <strong>¡Excelente noticia!</strong> Su cita médica ha sido confirmada y está lista para la fecha programada.
        </div>

        <div class="info-section">
            <h3 style="margin-top: 0; color: #4CAF50;">📋 Detalles de la Cita</h3>
            
            <div class="info-row">
                <span class="label">👤 Paciente:</span>
                <span class="value">{{ $paciente_nombre }}</span>
            </div>
            
            <div class="info-row">
                <span class="label">👨‍⚕️ Médico:</span>
                <span class="value">{{ $medico_nombre }}</span>
            </div>
            
            <div class="info-row">
                <span class="label">🏥 Especialidad:</span>
                <span class="value">{{ $especialidad }}</span>
            </div>
            
            <div class="info-row">
                <span class="label">📅 Fecha:</span>
                <span class="value">{{ $fecha }}</span>
            </div>
            
            <div class="info-row">
                <span class="label">🕐 Hora:</span>
                <span class="value">{{ $hora }}</span>
            </div>
            
            <div class="info-row">
                <span class="label">📝 Motivo:</span>
                <span class="value">{{ $motivo }}</span>
            </div>

            <div class="info-row">
                <span class="label">🏥 Tipo de Cita:</span>
                <span class="value">{{ $tipo_cita }}</span>
            </div>

            <div class="info-row">
                <span class="label">⏳ Estado:</span>
                <span class="value" style="color: #4CAF50; font-weight: bold;">{{ $estado }}</span>
            </div>

            @if($observaciones && $observaciones != 'Sin observaciones')
            <div class="info-row">
                <span class="label">📋 Observaciones:</span>
                <span class="value">{{ $observaciones }}</span>
            </div>
            @endif
        </div>

        <div style="background-color: #fff3cd; padding: 15px; border-radius: 5px; border: 1px solid #ffeaa7; margin: 20px 0;">
            <strong>⚠️ Recordatorios importantes:</strong>
            <ul style="margin: 10px 0;">
                <li>Llegue 15 minutos antes de su cita</li>
                <li>Traiga su documento de identidad</li>
                <li>Si necesita cancelar o reagendar, hágalo con al menos 24 horas de anticipación</li>
                <li>En caso de emergencia, contacte directamente con el consultorio</li>
            </ul>
        </div>

        <div class="footer">
            <p><strong>Sistema de Gestión de Citas Médicas</strong></p>
            <p>Este es un correo automático, por favor no responda a este mensaje.</p>
            <p>Si tiene alguna consulta, contacte directamente con su médico o el consultorio.</p>
        </div>
    </div>
</body>
</html>
