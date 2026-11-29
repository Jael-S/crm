<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Estado de Postulacion - UNEXO FICCT</title>
  <style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #334155; min-height: 100vh; }
    .wrapper { max-width: 600px; margin: 0 auto; padding: 32px 16px; }
    .card { background: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 24px rgba(0,0,0,0.07); border: 1px solid #e2e8f0; }
    .header { background: #0a2540; padding: 28px 32px; display: flex; align-items: center; gap: 16px; }
    .header .logo-text { color: white; }
    .header .logo-text h1 { margin: 0; font-size: 20px; font-weight: 900; letter-spacing: 0.5px; }
    .header .logo-text p { margin: 2px 0 0; font-size: 11px; color: #00b4d8; text-transform: uppercase; letter-spacing: 1px; font-weight: 600; }
    .body { padding: 32px; }
    .body h2 { margin: 0 0 4px; font-size: 20px; color: #0f172a; font-weight: 800; }
    .body .subtitle { font-size: 13px; color: #64748b; margin-bottom: 28px; }
    .status-badge { display: inline-block; padding: 6px 14px; border-radius: 999px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 24px; }
    .status-1 { background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }
    .status-2 { background: #cffafe; color: #0e7490; border: 1px solid #a5f3fc; }
    .status-3 { background: #dbeafe; color: #1d4ed8; border: 1px solid #93c5fd; }
    .status-4 { background: #fef3c7; color: #b45309; border: 1px solid #fcd34d; }
    .status-5 { background: #d1fae5; color: #065f46; border: 1px solid #6ee7b7; }
    .status-6 { background: #ffe4e6; color: #9f1239; border: 1px solid #fca5a5; }
    .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 24px; }
    .info-item { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 14px 16px; }
    .info-item .label { font-size: 10px; text-transform: uppercase; letter-spacing: 0.5px; color: #94a3b8; font-weight: 600; margin-bottom: 4px; }
    .info-item .value { font-size: 14px; font-weight: 700; color: #0f172a; }
    .timeline { margin-top: 24px; }
    .timeline h3 { font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b; font-weight: 700; margin-bottom: 16px; }
    .etapa-row { display: flex; align-items: flex-start; gap: 12px; margin-bottom: 12px; }
    .etapa-dot { width: 10px; height: 10px; border-radius: 50%; margin-top: 4px; min-width: 10px; }
    .etapa-dot.active { width: 14px; height: 14px; margin-top: 2px; }
    .etapa-info .nombre { font-size: 13px; font-weight: 700; color: #0f172a; }
    .etapa-info .desc { font-size: 11px; color: #64748b; }
    .etapa-info .activo { font-size: 11px; color: #0284c7; font-weight: 600; }
    .footer { background: #f8fafc; padding: 20px 32px; border-top: 1px solid #e2e8f0; }
    .footer p { margin: 0; font-size: 11px; color: #94a3b8; text-align: center; line-height: 1.6; }
    .vendedor-box { background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 10px; padding: 14px 16px; margin-bottom: 20px; }
    .vendedor-box .label { font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; color: #3b82f6; font-weight: 600; margin-bottom: 4px; }
    .vendedor-box .nombre { font-size: 15px; font-weight: 800; color: #1e40af; }
    .vendedor-box .msg { font-size: 12px; color: #3b82f6; margin-top: 2px; }
    .sin-vendedor { background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 10px; padding: 14px 16px; margin-bottom: 20px; font-size: 13px; color: #64748b; }
    @media (max-width: 480px) { .info-grid { grid-template-columns: 1fr; } }
  </style>
</head>
<body>
  <div class="wrapper">
    <div class="card">
      <div class="header">
        <div class="logo-text">
          <h1>UNEXO FICCT</h1>
          <p>Estado de tu Postulacion</p>
        </div>
      </div>
      <div class="body">
        <h2>Hola, {{ $lead->nombre }}</h2>
        <p class="subtitle">Aqui puedes consultar el estado actual de tu postulacion a UNEXO FICCT.</p>

        @php
          $etapaNombres = [
            1 => 'Postulacion recibida',
            2 => 'En contacto con asesor',
            3 => 'En seguimiento',
            4 => 'En proceso de pago',
            5 => 'Matriculado - Alumno',
            6 => 'Postulacion cerrada',
          ];
          $etapaDesc = [
            1 => 'Tu solicitud fue recibida. Un asesor se pondra en contacto contigo pronto.',
            2 => 'Tu asesor se puso en contacto contigo.',
            3 => 'Tu asesor esta realizando el seguimiento de tu postulacion.',
            4 => 'Estas en la etapa de promesa de pago. Tu asesor te enviara los datos para completar el pago.',
            5 => 'Felicidades. Ya eres alumno de UNEXO FICCT.',
            6 => 'Esta postulacion fue cerrada.',
          ];
          $etapaColors = [1 => '#64748b', 2 => '#00b4d8', 3 => '#0284c7', 4 => '#f59e0b', 5 => '#10b981', 6 => '#e63946'];
          $etapaActual = $lead->id_etapa;
        @endphp

        <span class="status-badge status-{{ $etapaActual }}">
          {{ $etapaNombres[$etapaActual] ?? 'Estado desconocido' }}
        </span>

        <div class="info-grid">
          <div class="info-item">
            <div class="label">Fecha de registro</div>
            <div class="value">{{ $lead->created_at->format('d/m/Y') }}</div>
          </div>
          <div class="info-item">
            <div class="label">Hora de registro</div>
            <div class="value">{{ $lead->created_at->format('H:i') }}</div>
          </div>
          @if($lead->intereses->isNotEmpty())
          <div class="info-item" style="grid-column: 1 / -1;">
            <div class="label">Programa de interes</div>
            <div class="value">{{ $lead->intereses->first()->nombre_snapshot }}</div>
          </div>
          @endif
        </div>

        @if($lead->vendedor)
        <div class="vendedor-box">
          <div class="label">Tu asesor comercial</div>
          <div class="nombre">{{ $lead->vendedor->nombre_completo }}</div>
          <div class="msg">Tu asesor se pondra en contacto contigo para acompanarte en el proceso.</div>
        </div>
        @else
        <div class="sin-vendedor">
          Tu postulacion esta en nuestra lista de espera. Pronto un asesor sera asignado y se pondra en contacto contigo.
        </div>
        @endif

        <div class="timeline">
          <h3>Etapas del proceso</h3>
          @foreach([1 => 'Postulacion recibida', 2 => 'En contacto', 3 => 'Seguimiento', 4 => 'Promesa de pago', 5 => 'Matriculado'] as $id => $nombre)
          @php $esActiva = $id === $etapaActual; $esPasada = $id < $etapaActual && $etapaActual !== 6; @endphp
          <div class="etapa-row">
            <div class="etapa-dot {{ $esActiva ? 'active' : '' }}" style="background-color: {{ ($esActiva || $esPasada) ? $etapaColors[$id] : '#e2e8f0' }};"></div>
            <div class="etapa-info">
              <div class="nombre" style="color: {{ $esActiva ? $etapaColors[$id] : ($esPasada ? '#334155' : '#94a3b8') }};">{{ $nombre }}</div>
              @if($esActiva)
              <div class="activo">Estado actual &mdash; {{ $etapaDesc[$id] }}</div>
              @endif
            </div>
          </div>
          @endforeach
        </div>
      </div>
      <div class="footer">
        <p>UNEXO FICCT &mdash; Facultad de Ingenieria en Ciencias de la Computacion y Telecomunicaciones</p>
        <p>Universidad Autonoma Gabriel Rene Moreno &mdash; Santa Cruz de la Sierra, Bolivia</p>
        <p style="margin-top: 8px;">Esta pagina es de acceso personal. No la compartas con terceros.</p>
      </div>
    </div>
  </div>
</body>
</html>
