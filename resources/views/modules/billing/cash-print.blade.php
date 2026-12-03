<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Corte de Caja #{{ $session->id }} — VETCO</title>
    <style>
        @page { size: letter portrait; margin: 12mm; }
        * { box-sizing: border-box; }
        body { font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; font-size: 12px; color: #111827; background: #e5e7eb; margin: 0; padding: 16px; }
        .toolbar { max-width: 210mm; margin: 0 auto 12px; display: flex; justify-content: space-between; align-items: center; gap: 8px; background: #111827; color: #fff; padding: 10px 14px; border-radius: 10px; }
        .toolbar a, .toolbar button { padding: 7px 14px; border-radius: 8px; border: none; font-size: 12px; font-weight: 600; cursor: pointer; text-decoration: none; color: #fff; background: #2563eb; }
        .toolbar a { background: #374151; }
        .sheet { max-width: 210mm; margin: 0 auto; background: #fff; padding: 22px 26px; border-radius: 10px; box-shadow: 0 4px 18px rgba(0,0,0,0.12); }
        h1 { font-size: 18px; margin: 0 0 4px; }
        h2 { font-size: 13px; text-transform: uppercase; letter-spacing: 0.04em; color: #1d4ed8; margin: 18px 0 8px; border-bottom: 1px solid #d1d5db; padding-bottom: 4px; }
        .meta { font-size: 11px; color: #4b5563; line-height: 1.5; }
        .grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-top: 10px; }
        .kpi { border: 1px solid #d1d5db; border-radius: 8px; padding: 8px 10px; }
        .kpi span { display: block; font-size: 10px; color: #6b7280; text-transform: uppercase; }
        .kpi strong { font-size: 14px; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; font-size: 11px; }
        th, td { border-bottom: 1px solid #e5e7eb; padding: 6px 8px; text-align: left; }
        th { background: #f3f4f6; font-weight: 700; text-transform: uppercase; font-size: 10px; color: #374151; }
        .right { text-align: right; font-variant-numeric: tabular-nums; }
        .signatures { display: grid; grid-template-columns: 1fr 1fr; gap: 36px; margin-top: 36px; text-align: center; font-size: 11px; color: #374151; }
        .sig-line { border-top: 1px solid #111827; padding-top: 6px; }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none !important; }
            .sheet { box-shadow: none; padding: 0; border-radius: 0; max-width: 100%; }
        }
    </style>
</head>
<body>
<div class="toolbar">
    <a href="{{ route('app.billing.cash.show', $session) }}" onclick="if (window.opener) { window.close(); return false; }">← Volver</a>
    <button type="button" onclick="window.print()">Imprimir / Guardar PDF</button>
</div>

<div class="sheet">
    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; border-bottom: 2px solid #111827; padding-bottom: 10px;">
        <div>
            <h1>{{ $currentClinic?->name ?? 'VETCO' }} — Corte de Caja #{{ $session->id }}</h1>
            <div class="meta">
                Sucursal: <strong>{{ $currentBranch?->name ?? 'Matriz' }}</strong> · Caja: <strong>{{ $session->cashRegister?->name }}</strong><br>
                Apertura: {{ $session->opened_at?->format('d/m/Y H:i') }} ({{ $session->opener?->name }}) ·
                Cierre: {{ $session->closed_at?->format('d/m/Y H:i') ?? 'Turno Abierto' }}{{ $session->closer ? ' ('.$session->closer->name.')' : '' }}
            </div>
        </div>
        <div class="meta" style="text-align: right;">
            Impreso: {{ now()->format('d/m/Y H:i') }}<br>
            Estado: <strong>{{ $session->status === 'closed' ? 'CERRADO' : 'ABIERTO' }}</strong>
        </div>
    </div>

    <h2>Resumen de Efectivo y Arqueo</h2>
    <div class="grid">
        <div class="kpi"><span>Fondo Inicial</span><strong>${{ number_format($summary['opening_amount'], 2) }}</strong></div>
        <div class="kpi"><span>+ Ventas Efectivo</span><strong>${{ number_format($summary['cash_sales'], 2) }}</strong></div>
        <div class="kpi"><span>+ Ingresos Manuales</span><strong>${{ number_format($summary['cash_in'], 2) }}</strong></div>
        <div class="kpi"><span>− Retiros a Bóveda</span><strong>${{ number_format($summary['cash_out'], 2) }}</strong></div>
        <div class="kpi"><span>− Gastos Menores</span><strong>${{ number_format($summary['expenses'], 2) }}</strong></div>
        <div class="kpi" style="border-color: #1d4ed8; background: #eff6ff;"><span>= Efectivo Esperado</span><strong>${{ number_format($summary['expected_cash'], 2) }}</strong></div>
    </div>

    <div class="grid">
        <div class="kpi"><span>Efectivo Real Contado</span><strong>{{ $session->actual_closing_amount !== null ? '$'.number_format((float) $session->actual_closing_amount, 2) : '—' }}</strong></div>
        <div class="kpi"><span>Diferencia</span><strong>{{ $session->difference_amount !== null ? (((float) $session->difference_amount > 0 ? '+' : '').'$'.number_format((float) $session->difference_amount, 2)) : '—' }}</strong></div>
        <div class="kpi"><span>Tarjetas + SPEI + Otros</span><strong>${{ number_format($summary['card_sales'] + $summary['transfer_sales'] + $summary['other_sales'], 2) }}</strong></div>
    </div>

    @if($session->notes)
        <p class="meta" style="margin-top: 10px;"><strong>Observaciones:</strong> {{ $session->notes }}</p>
    @endif

    <h2>Movimientos Manuales de Efectivo ({{ $session->movements->count() }})</h2>
    <table>
        <thead>
            <tr>
                <th>Hora</th>
                <th>Tipo</th>
                <th>Concepto</th>
                <th>Usuario</th>
                <th class="right">Monto</th>
            </tr>
        </thead>
        <tbody>
            @forelse($session->movements as $mov)
                <tr>
                    <td>{{ $mov->created_at?->format('d/m H:i') }}</td>
                    <td>{{ $mov->typeLabel() }}</td>
                    <td>{{ $mov->concept }}</td>
                    <td>{{ $mov->author?->name ?? 'Sistema' }}</td>
                    <td class="right">{{ $mov->movement_type === 'cash_in' ? '+' : '-' }}${{ number_format((float) $mov->amount, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" style="text-align: center; color: #6b7280;">Sin movimientos manuales registrados.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Cobros y Abonos del Turno ({{ $payments->count() }})</h2>
    <table>
        <thead>
            <tr>
                <th>Hora</th>
                <th>Comprobante</th>
                <th>Cliente</th>
                <th>Método</th>
                <th class="right">Monto</th>
            </tr>
        </thead>
        <tbody>
            @forelse($payments as $pay)
                <tr>
                    <td>{{ $pay->paid_at?->format('d/m H:i') }}</td>
                    <td>{{ $pay->invoice?->invoice_number ?? '—' }}</td>
                    <td>{{ $pay->invoice?->owner?->full_name ?? 'Público en General' }}</td>
                    <td>{{ $pay->methodLabel() }}</td>
                    <td class="right">${{ number_format((float) $pay->amount, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" style="text-align: center; color: #6b7280;">Sin cobros registrados en este turno.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="signatures">
        <div class="sig-line">Firma del Cajero ({{ $session->closer?->name ?? $session->opener?->name }})</div>
        <div class="sig-line">Visto Bueno / Administración</div>
    </div>
</div>
</body>
</html>
