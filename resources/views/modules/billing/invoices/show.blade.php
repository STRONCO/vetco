@extends('layouts.app')

@section('title', $invoice->invoice_number)
@section('page_title', 'Comprobante '.$invoice->invoice_number)

@section('content')
    <div class="space-y-6">
        <div class="vetco-card p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <span class="font-mono text-base font-extrabold" style="color: var(--brand-primary);">{{ $invoice->invoice_number }}</span>
                    <span class="vetco-badge" style="background: {{ $invoice->status === 'paid' ? 'var(--status-ok-bg)' : ($invoice->status === 'voided' ? 'var(--status-danger-bg)' : 'var(--status-warn-bg)') }}; color: {{ $invoice->status === 'paid' ? 'var(--status-ok)' : ($invoice->status === 'voided' ? 'var(--status-danger)' : 'var(--status-warn)') }};">{{ $invoice->statusLabel() }}</span>
                </div>
                <p class="text-xs" style="color: var(--text-secondary);">
                    Emitido: {{ $invoice->issued_at->format('d/m/Y H:i') }} · Cliente: <strong>{{ $invoice->owner?->full_name ?? 'Público en General' }}</strong>
                    @if($invoice->patient) · Paciente: <strong>{{ $invoice->patient->name }}</strong> @endif
                </p>
                @if($invoice->status === 'voided')
                    <p class="text-xs font-semibold" style="color: var(--status-danger);">Anulado: {{ $invoice->void_reason }}</p>
                @endif
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('app.billing.invoices.index') }}" class="vetco-btn vetco-btn-outline text-xs">← Ventas</a>
                <a href="{{ route('billing.invoices.print', $invoice) }}" target="_blank" class="vetco-btn vetco-btn-primary text-xs">Imprimir Ticket</a>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <section class="lg:col-span-2 vetco-card p-5 space-y-4">
                <h3 class="text-sm font-bold uppercase tracking-wider" style="color: var(--brand-primary);">Conceptos</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="border-b" style="border-color: var(--border-subtle); color: var(--text-muted);">
                                <th class="py-2">Descripción</th>
                                <th class="py-2 text-right">Cant.</th>
                                <th class="py-2 text-right">P. Unit.</th>
                                <th class="py-2 text-right">Desc.</th>
                                <th class="py-2 text-right">IVA</th>
                                <th class="py-2 text-right">Importe</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y" style="border-color: var(--border-subtle);">
                            @foreach($invoice->items as $item)
                                <tr>
                                    <td class="py-2.5 pr-3">
                                        <div class="font-semibold">{{ $item->description }}</div>
                                        @if($item->hasPriceOverride())
                                            <div class="mt-1 inline-flex flex-wrap items-center gap-1.5 rounded-lg px-2 py-0.5 text-[11px]" style="background: var(--status-warn-bg); color: var(--status-warn);">
                                                <span class="font-bold">Precio ajustado</span>
                                                <span>(catálogo ${{ number_format((float) $item->original_unit_price, 2) }})</span>
                                                @if($item->price_override_reason)
                                                    <span>· Motivo: {{ $item->price_override_reason }}</span>
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                    <td class="py-2.5 text-right tabular-nums">{{ (float) $item->quantity }}</td>
                                    <td class="py-2.5 text-right tabular-nums">${{ number_format((float) $item->unit_price, 2) }}</td>
                                    <td class="py-2.5 text-right tabular-nums" style="color: {{ (float) $item->discount_amount > 0 ? 'var(--status-ok)' : 'var(--text-muted)' }};">
                                        @if((float) $item->discount_amount > 0)
                                            -${{ number_format((float) $item->discount_amount, 2) }}
                                            @if($item->discount_type === 'percent' && (float) $item->discount_value > 0)
                                                <span class="block text-[10px]">({{ (float) $item->discount_value }}%)</span>
                                            @endif
                                        @else
                                            $0.00
                                        @endif
                                    </td>
                                    <td class="py-2.5 text-right tabular-nums">${{ number_format((float) $item->tax_amount, 2) }}</td>
                                    <td class="py-2.5 text-right tabular-nums font-bold">${{ number_format((float) $item->line_total, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="border-t pt-3 space-y-1 text-xs max-w-xs ml-auto" style="border-color: var(--border-subtle);">
                    <div class="flex justify-between"><span style="color: var(--text-muted);">Subtotal</span><span class="tabular-nums">${{ number_format((float) $invoice->subtotal, 2) }}</span></div>
                    @if((float) $invoice->discount_total > 0)
                        <div class="flex justify-between" style="color: var(--status-ok);"><span>Descuentos</span><span class="tabular-nums">-${{ number_format((float) $invoice->discount_total, 2) }}</span></div>
                    @endif
                    <div class="flex justify-between"><span style="color: var(--text-muted);">IVA</span><span class="tabular-nums">${{ number_format((float) $invoice->tax_total, 2) }}</span></div>
                    <div class="flex justify-between text-base font-extrabold pt-1 border-t" style="border-color: var(--border-subtle);"><span>Total</span><span class="tabular-nums" style="color: var(--brand-primary);">${{ number_format((float) $invoice->total, 2) }}</span></div>
                    <div class="flex justify-between pt-1"><span style="color: var(--text-muted);">Pagado</span><span class="tabular-nums font-semibold" style="color: var(--status-ok);">${{ number_format((float) $invoice->paid_total, 2) }}</span></div>
                    @if($invoice->balanceDue() > 0 && $invoice->status !== 'voided')
                        <div class="flex justify-between font-bold" style="color: var(--status-warn);"><span>Saldo pendiente</span><span class="tabular-nums">${{ number_format($invoice->balanceDue(), 2) }}</span></div>
                    @endif
                </div>
            </section>

            <div class="space-y-5">
                <section class="vetco-card p-5 space-y-3">
                    <h3 class="text-sm font-bold">Pagos y Abonos Registrados</h3>
                    @forelse($invoice->payments as $pay)
                        <div class="rounded-xl p-3 border text-xs space-y-0.5" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                            <div class="flex justify-between font-bold">
                                <span>{{ $pay->methodLabel() }}</span>
                                <span class="tabular-nums">${{ number_format((float) $pay->amount, 2) }}</span>
                            </div>
                            <div class="text-[11px]" style="color: var(--text-muted);">
                                {{ $pay->paid_at?->format('d/m/Y H:i') }}@if($pay->cashier) · {{ $pay->cashier->name }}@endif
                            </div>
                            @if((float) $pay->change_amount > 0)
                                <div style="color: var(--text-muted);">Recibido: ${{ number_format((float) $pay->tendered_amount, 2) }} · Cambio: ${{ number_format((float) $pay->change_amount, 2) }}</div>
                            @endif
                            @if($pay->reference_number)
                                <div style="color: var(--text-muted);">Ref: {{ $pay->reference_number }}</div>
                            @endif
                        </div>
                    @empty
                        <p class="text-xs" style="color: var(--text-muted);">Sin pagos registrados aún.</p>
                    @endforelse
                </section>

                @if(in_array($invoice->status, ['pending', 'partial'], true) && $invoice->balanceDue() > 0)
                    @can('create', \App\Modules\Billing\Models\Invoice::class)
                        <section class="vetco-card p-5 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-sm font-bold" style="color: var(--brand-primary);">Registrar Abono</h3>
                                <span class="vetco-badge text-[11px] tabular-nums" style="background: var(--status-warn-bg); color: var(--status-warn);">
                                    Saldo: ${{ number_format($invoice->balanceDue(), 2) }}
                                </span>
                            </div>

                            <form
                                id="invoice-abono-form"
                                method="POST"
                                action="{{ route('app.billing.invoices.payments.store', $invoice) }}"
                                data-has-session="{{ $activeSession !== null ? '1' : '0' }}"
                                data-balance="{{ number_format($invoice->balanceDue(), 2, '.', '') }}"
                                class="space-y-3"
                                novalidate
                            >
                                @csrf
                                <div>
                                    <label for="abono-method" class="block text-[11px] font-semibold mb-1" style="color: var(--text-muted);">Método de pago</label>
                                    <select id="abono-method" name="payment_method" class="vetco-input text-xs min-h-[38px]">
                                        @foreach($paymentMethods as $pk => $pl)
                                            <option value="{{ $pk }}" @selected($pk === ($activeSession ? 'cash' : 'debit_card'))>{{ $pl }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="abono-amount" class="block text-[11px] font-semibold mb-1" style="color: var(--text-muted);">Monto del abono ($)</label>
                                    <input
                                        type="text"
                                        inputmode="decimal"
                                        data-strict-numeric
                                        data-decimals="2"
                                        id="abono-amount"
                                        name="amount"
                                        value="{{ old('amount', number_format($invoice->balanceDue(), 2, '.', '')) }}"
                                        class="vetco-input text-xs min-h-[38px] tabular-nums"
                                        placeholder="0.00"
                                        required
                                    >
                                </div>
                                <div id="abono-tendered-wrap">
                                    <label for="abono-tendered" class="block text-[11px] font-semibold mb-1" style="color: var(--text-muted);">Efectivo recibido ($)</label>
                                    <input
                                        type="text"
                                        inputmode="decimal"
                                        data-strict-numeric
                                        data-decimals="2"
                                        id="abono-tendered"
                                        name="tendered_amount"
                                        value="{{ old('tendered_amount') }}"
                                        class="vetco-input text-xs min-h-[38px] tabular-nums"
                                        placeholder="Dejar vacío si es pago exacto"
                                    >
                                </div>
                                <div id="abono-ref-wrap" class="hidden">
                                    <label for="abono-ref" class="block text-[11px] font-semibold mb-1" style="color: var(--text-muted);">Referencia / Folio</label>
                                    <input
                                        type="text"
                                        id="abono-ref"
                                        name="reference_number"
                                        value="{{ old('reference_number') }}"
                                        maxlength="100"
                                        class="vetco-input text-xs min-h-[38px]"
                                        placeholder="Opcional (ej. AUTH-123)"
                                    >
                                </div>

                                <p id="abono-feedback" class="hidden text-xs font-semibold"></p>

                                <button type="submit" id="abono-submit-btn" data-loading-text="Registrando abono..." class="vetco-btn vetco-btn-primary w-full text-xs">
                                    Registrar Abono
                                </button>
                            </form>
                        </section>
                    @endcan
                @endif

                @if($invoice->status !== 'voided')
                    @can('void', $invoice)
                        <section class="vetco-card p-5 space-y-3">
                            <h3 class="text-sm font-bold" style="color: var(--status-danger);">Anular Comprobante</h3>
                            <p class="text-xs" style="color: var(--text-muted);">Anular devuelve automáticamente el stock descontado al inventario y lo registra en Kardex y Auditoría.</p>
                            <form method="POST" action="{{ route('app.billing.invoices.void', $invoice) }}" class="space-y-2.5" data-confirm="¿Anular definitivamente esta venta y devolver el stock al inventario?">
                                @csrf
                                <input type="text" name="void_reason" required minlength="5" maxlength="255" class="vetco-input text-xs" placeholder="Motivo obligatorio de anulación...">
                                <button type="submit" data-loading-text="Anulando..." class="vetco-btn vetco-btn-danger w-full text-xs">Anular Venta y Restaurar Stock</button>
                            </form>
                        </section>
                    @endcan
                @endif
            </div>
        </div>
    </div>
@endsection
