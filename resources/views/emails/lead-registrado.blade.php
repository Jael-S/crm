<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Postulacion recibida - UNEXO FICCT</title>
  <style>
    body { margin: 0; padding: 0; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #334155; }
    .container { max-width: 580px; margin: 30px auto; background: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); border: 1px solid #e2e8f0; }
    .header { background-color: #0a2540; padding: 28px; text-align: center; color: #ffffff; }
    .header h1 { margin: 0; font-size: 20px; font-weight: 800; letter-spacing: 0.5px; }
    .header p { margin: 4px 0 0; font-size: 11px; color: #00b4d8; text-transform: uppercase; font-weight: 600; letter-spacing: 1px; }
    .content { padding: 32px 28px; line-height: 1.6; }
    .content h2 { margin-top: 0; color: #0f172a; font-size: 18px; }
    .info-box { background: #f0f9ff; border-left: 4px solid #0284c7; border-radius: 6px; padding: 14px 18px; margin: 20px 0; }
    .info-box p { margin: 0; font-size: 14px; color: #0369a1; }
    .info-box strong { color: #0c4a6e; }
    .steps { margin: 20px 0; }
    .step { display: flex; gap: 12px; margin-bottom: 14px; }
    .step-num { background: #0284c7; color: white; border-radius: 50%; width: 24px; height: 24px; min-width: 24px; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 700; }
    .step-text { font-size: 13px; color: #334155; padding-top: 3px; }
    .btn-container { text-align: center; margin: 28px 0; }
    .btn { background-color: #0284c7; color: #ffffff !important; text-decoration: none; padding: 13px 28px; border-radius: 8px; font-weight: 700; font-size: 14px; display: inline-block; }
    .footer { background-color: #f8fafc; padding: 20px 28px; font-size: 11px; color: #64748b; text-align: center; border-top: 1px solid #e2e8f0; }
    .url-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 10px 14px; margin: 10px 0; word-break: break-all; font-size: 11px; color: #0284c7; }
  </style>
</head>
<body>
  <div class="container">
    <div class="header">
      <h1>UNEXO FICCT</h1>
      <p>Unidad de Emprendimiento y Tecnologia Avanzada</p>
    </div>
    <div class="content">
      <h2>Hola, {{ $lead->nombre }}</h2>
      <p>Recibimos tu postulacion al programa <strong>{{ $programaInteres }}</strong>. Tu solicitud fue registrada correctamente en nuestra plataforma.</p>

      <div class="info-box">
        <p><strong>Programa de interes:</strong> {{ $programaInteres }}</p>
        <p><strong>Fecha de registro:</strong> {{ $lead->created_at->format('d/m/Y H:i') }}</p>
        <p><strong>Estado actual:</strong> Postulacion recibida. Un asesor se pondra en contacto contigo a la brevedad.</p>
      </div>

      <p style="font-size: 14px; color: #475569; margin-top: 20px;">Puedes consultar el estado de tu postulacion en cualquier momento desde el siguiente enlace:</p>

      <div class="btn-container">
        <a href="{{ $urlSeguimiento }}" class="btn">Consultar estado de mi postulacion</a>
      </div>

      <p style="font-size: 12px; color: #64748b; text-align: center;">O copia este enlace en tu navegador:</p>
      <div class="url-box">{{ $urlSeguimiento }}</div>

      <p style="font-size: 13px; color: #475569; margin-top: 20px;">Nuestro equipo de asesores se comunicara contigo por WhatsApp o telefono para orientarte sobre el proceso de inscripcion.</p>
    </div>
    <div class="footer">
      <p>UNEXO FICCT &mdash; Facultad de Ingenieria en Ciencias de la Computacion y Telecomunicaciones</p>
      <p>Universidad Autonoma Gabriel Rene Moreno &mdash; Santa Cruz de la Sierra, Bolivia</p>
      <p style="margin-top: 8px; color: #94a3b8;">Este correo fue generado automaticamente. No respondas directamente a este mensaje.</p>
    </div>
  </div>
</body>
</html>
