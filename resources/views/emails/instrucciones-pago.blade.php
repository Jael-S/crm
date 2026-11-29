<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Instrucciones de Pago - UNEXO FICCT</title>
  <style>
    body { margin: 0; padding: 0; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #334155; }
    .container { max-width: 580px; margin: 30px auto; background: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); border: 1px solid #e2e8f0; }
    .header { background-color: #0a2540; padding: 28px; text-align: center; color: #ffffff; }
    .header h1 { margin: 0; font-size: 20px; font-weight: 800; letter-spacing: 0.5px; }
    .header p { margin: 4px 0 0; font-size: 11px; color: #00b4d8; text-transform: uppercase; font-weight: 600; letter-spacing: 1px; }
    .content { padding: 32px 28px; line-height: 1.6; }
    .content h2 { margin-top: 0; color: #0f172a; font-size: 18px; }
    .monto-box { background: #0a2540; color: white; border-radius: 10px; padding: 20px 24px; text-align: center; margin: 24px 0; }
    .monto-box .label { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #94a3b8; margin-bottom: 6px; }
    .monto-box .monto { font-size: 36px; font-weight: 900; color: #00b4d8; }
    .monto-box .programa { font-size: 13px; color: #cbd5e1; margin-top: 4px; }
    .banco-card { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 18px 20px; margin: 16px 0; }
    .banco-card h3 { margin: 0 0 12px; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b; }
    .banco-row { display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 13px; }
    .banco-row .key { color: #64748b; }
    .banco-row .val { font-weight: 700; color: #0f172a; }
    .steps { margin: 20px 0; }
    .step { display: flex; gap: 12px; margin-bottom: 10px; align-items: flex-start; }
    .step-num { background: #0284c7; color: white; border-radius: 50%; width: 22px; height: 22px; min-width: 22px; display: flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 700; }
    .step-text { font-size: 13px; color: #334155; padding-top: 2px; }
    .alert { background: #fffbeb; border-left: 4px solid #f59e0b; border-radius: 4px; padding: 12px 16px; margin: 20px 0; font-size: 12px; color: #92400e; }
    .btn-container { text-align: center; margin: 24px 0; }
    .btn { background-color: #0284c7; color: #ffffff !important; text-decoration: none; padding: 12px 26px; border-radius: 8px; font-weight: 700; font-size: 13px; display: inline-block; }
    .footer { background-color: #f8fafc; padding: 20px 28px; font-size: 11px; color: #64748b; text-align: center; border-top: 1px solid #e2e8f0; }
  </style>
</head>
<body>
  <div class="container">
    <div class="header">
      <h1>UNEXO FICCT</h1>
      <p>Instrucciones de Pago</p>
    </div>
    <div class="content">
      <h2>Hola, {{ $lead->nombre }}</h2>
      <p>Tu postulacion al programa <strong>{{ $programa }}</strong> fue aprobada. Para completar tu inscripcion, realiza el pago de acuerdo a las siguientes instrucciones:</p>

      <div class="monto-box">
        <div class="label">Monto a Depositar</div>
        <div class="monto">Bs. {{ number_format($monto, 2) }}</div>
        <div class="programa">{{ $programa }}</div>
      </div>

      <div class="banco-card">
        <h3>Datos para Transferencia Bancaria</h3>
        @foreach($datosBancarios as $key => $value)
        <div class="banco-row">
          <span class="key">{{ $key }}</span>
          <span class="val">{{ $value }}</span>
        </div>
        @endforeach
      </div>

      <div class="steps">
        <p style="font-weight: 700; font-size: 14px; margin-bottom: 10px;">Pasos para completar el pago:</p>
        <div class="step">
          <div class="step-num">1</div>
          <div class="step-text">Realiza la transferencia bancaria por el monto indicado a la cuenta UNEXO.</div>
        </div>
        <div class="step">
          <div class="step-num">2</div>
          <div class="step-text">Fotografía o guarda el comprobante de pago (recibo digital o papeleta).</div>
        </div>
        <div class="step">
          <div class="step-num">3</div>
          <div class="step-text">Envía el comprobante a tu asesor por WhatsApp o al correo institucional.</div>
        </div>
        <div class="step">
          <div class="step-num">4</div>
          <div class="step-text">Tu asesor verificara el pago y completara tu matricula en el sistema.</div>
        </div>
      </div>

      <div class="alert">
        El pago debe realizarse a nombre de UNEXO en la cuenta indicada. No realices pagos a cuentas personales. Ante cualquier duda, contacta a tu asesor comercial asignado.
      </div>

      <p style="font-size: 14px; color: #475569;">Consulta el estado de tu matricula:</p>
      <div class="btn-container">
        <a href="{{ $urlSeguimiento }}" class="btn">Ver mi estado de inscripcion</a>
      </div>
    </div>
    <div class="footer">
      <p>UNEXO FICCT &mdash; Facultad de Ingenieria en Ciencias de la Computacion y Telecomunicaciones</p>
      <p>Universidad Autonoma Gabriel Rene Moreno &mdash; Santa Cruz de la Sierra, Bolivia</p>
    </div>
  </div>
</body>
</html>
