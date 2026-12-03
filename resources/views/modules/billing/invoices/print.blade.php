<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ticket {{ $invoice->invoice_number }} — VETCO</title>
    <style>
        body { font-family: ui-monospace, Consolas, monospace; font-size: 12px; color: #000; background: #e5e7eb; margin: 0; padding: 16px; }
        .ticket { width: 80mm; max-width: 100%; margin: 0 auto; background: #fff; padding: 12px; box-shadow: 0 4px 16px rgba(0,0,0,0.12); }
        .center { text-align: center; }
        .right { text-align: right; }
        hr { border: none; border-top: 1px dashed #000; margin: 8px 0; }
        table { width: 100%; border-collapse: collapse; }
        td, th { padding: 2px 0; vertical-align: top; }
        .toolbar { max-width: 80mm; margin: 0 auto 10px; display: flex; justify-content: space-between; gap: 8px; }
        .toolbar button, .toolbar a { padding: 6px 12px; border-radius: 6px; border: none; background: #0d9488; color: #fff; font-family: sans-serif; font-size: 12px; font-weight: 600; cursor: pointer; text-decoration: none; }
        .toolbar a { background: #374151; }
        .void-stamp { border: 2px solid #b91c1c; color: #b91c1c; text-align: center; font-weight: 900; font-size: 15px; letter-spacing: 0.14em; padding: 4px 6px; margin: 8px 0; }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none !important; }
            .ticket { box-shadow: none; padding: 0; width: 100%; }
        }
    </style>
</head>
<body>
<div class="toolbar">
    <a href="{{ route('app.billing.invoices.show', $invoice) }}" onclick="if (window.opener) { window.close(); return false; }">← Volver</a>
    <button type="button" onclick="window.print()">Imprimir Ticket</button>
</div>
<div class="ticket">
    <div class="center">
        <strong style="font-size: 15px;">{{ $invoice->clinic?->name }}</strong><br>
        {{ $invoice->branch?->name }}<br>
        {{ $invoice->branch?->address }}<br>
        Tel: {{ $invoice->clinic?->phone }}
    </div>
    @if($invoice->status === 'voided')
        <div class="void-stamp">COMPROBANTE ANULADO</div>
    @endif
    <hr>
    <div>
        <strong>Folio:</strong> {{ $invoice->invoice_number }}<br>
        <strong>Fecha:</strong> {{ $invoice->issued_at->format('d/m/Y H:i') }}<br>
        <strong>Cliente:</strong> {{ $invoice->owner?->full_name ?? 'Público en General' }}<br>
        @if($invoice->patient)<strong>Paciente:</strong> {{ $invoice->patient->name }}<br>@endif
        <strong>Estado:</strong> {{ strtoupper($invoice->statusLabel()) }}
    </div>
    <hr>
    <table>
        <thead>
            <tr>
                <th style="text-align:left;">Concepto</th>
                <th class="right">Cant</th>
                <th class="right">Importe</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->items as $item)
                <tr>
                    <td>
                        {{ $item->description }}
                        @if((float) $item->discount_amount > 0)
                            <div style="font-size: 10px;">Desc: -${{ number_format((float) $item->discount_amount, 2) }}@if($item->discount_type === 'percent' && (float) $item->discount_value > 0) ({{ (float) $item->discount_value }}%)@endif</div>
                        @endif
                    </td>
                    <td class="right">{{ (float) $item->quantity }}</td>
                    <td class="right">${{ number_format((float) $item->line_total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <hr>
    <table>
        <tr><td>Subtotal:</td><td class="right">${{ number_format((float) $invoice->subtotal, 2) }}</td></tr>
        @if((float) $invoice->discount_total > 0)
            <tr><td>Descuentos:</td><td class="right">-${{ number_format((float) $invoice->discount_total, 2) }}</td></tr>
        @endif
        <tr><td>IVA:</td><td class="right">${{ number_format((float) $invoice->tax_total, 2) }}</td></tr>
        <tr><td><strong>TOTAL:</strong></td><td class="right"><strong>${{ number_format((float) $invoice->total, 2) }}</strong></td></tr>
        @if($invoice->balanceDue() > 0 && $invoice->status !== 'voided')
            <tr><td>Pagado:</td><td class="right">${{ number_format((float) $invoice->paid_total, 2) }}</td></tr>
            <tr><td><strong>SALDO:</strong></td><td class="right"><strong>${{ number_format($invoice->balanceDue(), 2) }}</strong></td></tr>
        @endif
    </table>
    @if($invoice->payments->isNotEmpty())
        <hr>
        @foreach($invoice->payments as $pay)
            <div>{{ $pay->methodLabel() }}: ${{ number_format((float) $pay->amount, 2) }}@if((float) $pay->change_amount > 0) (Cambio ${{ number_format((float) $pay->change_amount, 2) }})@endif</div>
        @endforeach
    @endif
    <hr>
    <div class="center" style="font-size:11px;">¡Gracias por confiar la salud de tu mascota a {{ $invoice->clinic?->name ?? 'nuestra clínica' }}!</div>
</div>
</body>
</html>
