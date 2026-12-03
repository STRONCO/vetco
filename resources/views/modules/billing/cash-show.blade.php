@extends('layouts.app')

@section('title', 'Detalle de Corte #'.$session->id)
@section('page_title', 'Detalle de Corte #'.$session->id)

@section('content')
    <div class="space-y-5">
        <x-ui.page-header
            :title="($session->cashRegister?->name ?? 'Caja').' — Turno #'.$session->id"
            :subtitle="'Apertura: '.$session->opened_at?->format('d/m/Y H:i').' ('.$session->opener?->name.') · Cierre: '.($session->closed_at?->format('d/m/Y H:i') ?? 'Turno abierto').($session->closer ? ' ('.$session->closer->name.')' : '')"
        >
            <x-slot:actions>
                <a href="{{ route('app.billing.cash.export-session', $session) }}" class="vetco-btn vetco-btn-outline text-xs">Exportar CSV</a>
                <a href="{{ route('app.billing.cash.print', $session) }}" target="_blank" class="vetco-btn vetco-btn-primary text-xs">Imprimir Corte</a>
            </x-slot:actions>
        </x-ui.page-header>

        <!-- Resumen Financiero del Turno -->
        <section class="vetco-card p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b" style="border-color: var(--border-subtle);">
                <div class="flex items-center gap-2">
                    <span class="vetco-badge" style="background: {{ $session->status === 'closed' ? 'var(--surface-elevated)' : 'var(--status-ok-bg)' }}; color: {{ $session->status === 'closed' ? 'var(--text-secondary)' : 'var(--status-ok)' }};">
                        {{ $session->status === 'closed' ? 'Turno Cerrado' : 'Turno Abierto' }}
                    </span>
                    @if($session->status === 'closed')
                        <span class="vetco-badge" style="background: {{ abs((float) $session->difference_amount) < 0.01 ? 'var(--status-ok-bg)' : 'var(--status-danger-bg)' }}; color: {{ abs((float) $session->difference_amount) < 0.01 ? 'var(--status-ok)' : 'var(--status-danger)' }};">
                            Diferencia: {{ (float) $session->difference_amount > 0 ? '+' : '' }}${{ number_format((float) $session->difference_amount, 2) }}
                        </span>
                    @endif
                </div>
                <span class="text-xs font-semibold" style="color: var(--text-secondary);">
                    Total cobrado en el turno: <strong class="text-sm tabular-nums" style="color: var(--brand-primary-light);">${{ number_format($summary['total_sales'], 2) }}</strong>
                </span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5 text-xs">
                <div class="rounded-xl p-3 border" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                    <div style="color: var(--text-muted);">Fondo Inicial</div>
                    <div class="text-base font-extrabold tabular-nums mt-0.5">${{ number_format($summary['opening_amount'], 2) }}</div>
                </div>
                <div class="rounded-xl p-3 border" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                    <div style="color: var(--status-ok);">+ Ventas Efectivo</div>
                    <div class="text-base font-extrabold tabular-nums mt-0.5">${{ number_format($summary['cash_sales'], 2) }}</div>
                </div>
                <div class="rounded-xl p-3 border" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                    <div style="color: var(--status-ok);">+ Ingresos</div>
                    <div class="text-base font-extrabold tabular-nums mt-0.5">${{ number_format($summary['cash_in'], 2) }}</div>
                </div>
                <div class="rounded-xl p-3 border" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                    <div style="color: var(--status-danger);">− Retiros Bóveda</div>
                    <div class="text-base font-extrabold tabular-nums mt-0.5">${{ number_format($summary['cash_out'], 2) }}</div>
                </div>
                <div class="rounded-xl p-3 border" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                    <div style="color: var(--status-danger);">− Gastos Menores</div>
                    <div class="text-base font-extrabold tabular-nums mt-0.5">${{ number_format($summary['expenses'], 2) }}</div>
                </div>
                <div class="rounded-xl p-3 border-2" style="background: var(--surface-subtle); border-color: var(--brand-primary);">
                    <div class="font-bold" style="color: var(--brand-primary-light);">= Efectivo Esperado</div>
                    <div class="text-base font-extrabold tabular-nums mt-0.5">${{ number_format($summary['expected_cash'], 2) }}</div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 border-t text-xs" style="border-color: var(--border-subtle);">
                <div>
                    <span style="color: var(--text-muted);">Efectivo real contado:</span>
                    <strong class="tabular-nums ml-1">{{ $session->actual_closing_amount !== null ? '$'.number_format((float) $session->actual_closing_amount, 2) : 'Pendiente de cierre' }}</strong>
                </div>
                <div>
                    <span style="color: var(--text-muted);">Tarjetas (débito + crédito):</span>
                    <strong class="tabular-nums ml-1">${{ number_format($summary['card_sales'], 2) }}</strong>
                </div>
                <div>
                    <span style="color: var(--text-muted);">Transferencias / SPEI:</span>
                    <strong class="tabular-nums ml-1">${{ number_format($summary['transfer_sales'], 2) }}</strong>
                </div>
            </div>

            @if($session->notes)
                <div class="rounded-xl p-3 border text-xs" style="background: var(--surface-subtle); border-color: var(--border-subtle); color: var(--text-secondary);">
                    <strong>Notas del turno:</strong> {{ $session->notes }}
                </div>
            @endif
        </section>

        <!-- Movimientos Manuales de Efectivo -->
        <section class="vetco-card overflow-hidden">
            <div class="px-5 py-3.5 border-b" style="border-color: var(--border-subtle); background: var(--surface-subtle);">
                <h3 class="text-sm font-bold">Movimientos Manuales de Efectivo ({{ $session->movements->count() }})</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="vetco-table text-xs">
                    <thead>
                        <tr>
                            <th>Fecha / Hora</th>
                            <th>Tipo</th>
                            <th>Concepto</th>
                            <th>Registrado por</th>
                            <th class="text-right">Monto</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($session->movements as $mov)
                            <tr>
                                <td class="tabular-nums whitespace-nowrap">{{ $mov->created_at?->format('d/m/Y H:i') }}</td>
                                <td class="font-semibold">{{ $mov->typeLabel() }}</td>
                                <td>{{ $mov->concept }}</td>
                                <td style="color: var(--text-muted);">{{ $mov->author?->name ?? 'Sistema' }}</td>
                                <td class="text-right font-bold tabular-nums" style="color: {{ $mov->movement_type === 'cash_in' ? 'var(--status-ok)' : 'var(--status-danger)' }};">
                                    {{ $mov->movement_type === 'cash_in' ? '+' : '-' }}${{ number_format((float) $mov->amount, 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-5 text-center" style="color: var(--text-muted);">No hubo movimientos manuales en este turno.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Cobros y Abonos Recibidos en este Turno -->
        <section class="vetco-card overflow-hidden">
            <div class="px-5 py-3.5 border-b" style="border-color: var(--border-subtle); background: var(--surface-subtle);">
                <h3 class="text-sm font-bold">Cobros y Abonos de Ventas del Turno ({{ $payments->count() }})</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="vetco-table text-xs">
                    <thead>
                        <tr>
                            <th>Hora</th>
                            <th>Comprobante</th>
                            <th>Cliente</th>
                            <th>Método</th>
                            <th>Referencia</th>
                            <th class="text-right">Monto</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($payments as $pay)
                            <tr>
                                <td class="tabular-nums whitespace-nowrap">{{ $pay->paid_at?->format('d/m/Y H:i') }}</td>
                                <td>
                                    @if($pay->invoice)
                                        <a href="{{ route('app.billing.invoices.show', $pay->invoice) }}" class="font-mono font-bold hover:underline" style="color: var(--brand-primary-light);">{{ $pay->invoice->invoice_number }}</a>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>{{ $pay->invoice?->owner?->full_name ?? 'Público en General' }}</td>
                                <td>{{ $pay->methodLabel() }}</td>
                                <td style="color: var(--text-muted);">{{ $pay->reference_number ?: '—' }}</td>
                                <td class="text-right font-bold tabular-nums">${{ number_format((float) $pay->amount, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="p-5 text-center" style="color: var(--text-muted);">No se registraron cobros de ventas en este turno.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
