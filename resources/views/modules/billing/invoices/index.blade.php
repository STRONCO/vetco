@extends('layouts.app')

@section('title', 'Historial de Ventas')
@section('page_title', 'Historial de Ventas')

@section('content')
    <div class="space-y-5">
        <x-ui.page-header
            title="Historial de Ventas"
            subtitle="Consulta comprobantes emitidos, métodos de pago, cobros de saldos pendientes y exportaciones CSV."
        >
            <x-slot:actions>
                <a
                    href="{{ route('app.billing.invoices.export', request()->only(['q', 'status', 'date_from', 'date_to', 'payment_method'])) }}"
                    class="vetco-btn vetco-btn-outline text-xs"
                >
                    Exportar CSV (Excel)
                </a>
                @can('billing.invoices.create')
                    <a href="{{ route('app.billing.pos.index') }}" class="vetco-btn vetco-btn-primary text-xs">+ Nueva Venta POS</a>
                @endcan
            </x-slot:actions>
        </x-ui.page-header>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <article class="vetco-card p-4">
                <div class="text-xs font-semibold uppercase" style="color: var(--brand-primary);">Ventas de Hoy</div>
                <div class="mt-1 text-2xl font-extrabold tabular-nums">${{ number_format($kpis['today_total'], 2) }}</div>
                <div class="text-[11px]" style="color: var(--text-muted);">{{ $kpis['today_count'] }} comprobante(s)</div>
            </article>
            <article class="vetco-card p-4">
                <div class="text-xs font-semibold uppercase" style="color: var(--status-ok);">Acumulado del Mes</div>
                <div class="mt-1 text-2xl font-extrabold tabular-nums">${{ number_format($kpis['month_total'], 2) }}</div>
                <div class="text-[11px]" style="color: var(--text-muted);">Sucursal actual</div>
            </article>
            <article class="vetco-card p-4">
                <div class="text-xs font-semibold uppercase" style="color: var(--status-warn);">Saldo Pendiente</div>
                <div class="mt-1 text-2xl font-extrabold tabular-nums">${{ number_format($kpis['pending_balance'], 2) }}</div>
                <div class="text-[11px]" style="color: var(--text-muted);">{{ $kpis['pending_count'] }} cuenta(s) por cobrar</div>
            </article>
            <article class="vetco-card p-4">
                <div class="text-xs font-semibold uppercase" style="color: var(--status-info);">Ticket Promedio Hoy</div>
                <div class="mt-1 text-2xl font-extrabold tabular-nums">${{ number_format($kpis['today_avg'], 2) }}</div>
                <div class="text-[11px]" style="color: var(--text-muted);">{{ $currentClinic?->currency ?? 'MXN' }}</div>
            </article>
        </div>

        <form method="GET" action="{{ route('app.billing.invoices.index') }}" class="vetco-card p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-semibold mb-1" style="color: var(--text-muted);">Buscar</label>
                <input type="search" name="q" value="{{ $search }}" class="vetco-input text-xs min-h-[38px]" placeholder="Folio o nombre del cliente...">
            </div>
            <div>
                <label class="block text-[11px] font-semibold mb-1" style="color: var(--text-muted);">Estado</label>
                <select name="status" class="vetco-input text-xs min-h-[38px]">
                    <option value="">Todos</option>
                    @foreach($statuses as $sk => $sl)
                        <option value="{{ $sk }}" @selected($status === $sk)>{{ $sl }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold mb-1" style="color: var(--text-muted);">Método de pago</label>
                <select name="payment_method" class="vetco-input text-xs min-h-[38px]">
                    <option value="">Todos</option>
                    @foreach($paymentMethods as $mk => $ml)
                        <option value="{{ $mk }}" @selected($paymentMethod === $mk)>{{ $ml }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold mb-1" style="color: var(--text-muted);">Desde</label>
                <input type="date" name="date_from" value="{{ $dateFrom }}" class="vetco-input text-xs min-h-[38px]">
            </div>
            <div class="flex items-end gap-1.5">
                <div class="flex-1 min-w-0">
                    <label class="block text-[11px] font-semibold mb-1" style="color: var(--text-muted);">Hasta</label>
                    <input type="date" name="date_to" value="{{ $dateTo }}" class="vetco-input text-xs min-h-[38px]">
                </div>
                <button type="submit" class="vetco-btn vetco-btn-primary text-xs min-h-[38px] px-3.5 shrink-0">Filtrar</button>
                @if($hasFilters)
                    <a href="{{ route('app.billing.invoices.index') }}" class="vetco-btn vetco-btn-ghost text-xs min-h-[38px] px-2.5 shrink-0" title="Limpiar filtros">✕</a>
                @endif
            </div>
        </form>

        <div class="vetco-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="vetco-table text-xs">
                    <thead>
                        <tr>
                            <th>Folio / Fecha</th>
                            <th>Cliente / Paciente</th>
                            <th>Método(s) de Pago</th>
                            <th>Estado</th>
                            <th class="text-right">Total / Saldo</th>
                            <th class="text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($invoices as $inv)
                            <tr>
                                <td class="whitespace-nowrap">
                                    <a href="{{ route('app.billing.invoices.show', $inv) }}" class="font-mono font-bold hover:underline" style="color: var(--brand-primary-light);">{{ $inv->invoice_number }}</a>
                                    <div style="color: var(--text-muted);">{{ $inv->issued_at->format('d/m/Y H:i') }}</div>
                                </td>
                                <td>
                                    <div class="font-semibold">{{ $inv->owner?->full_name ?? 'Público en General' }}</div>
                                    <div style="color: var(--text-muted);">{{ $inv->patient?->name ?? 'Venta mostrador' }}</div>
                                </td>
                                <td>
                                    @if($inv->payments->isNotEmpty())
                                        <div class="flex flex-wrap gap-1">
                                            @foreach($inv->payments as $pay)
                                                <span class="vetco-badge text-[10px]" style="background: var(--surface-subtle); color: var(--text-secondary);">
                                                    {{ $pay->methodLabel() }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        <span style="color: var(--text-muted);">Sin pago</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="vetco-badge" style="background: {{ $inv->status === 'paid' ? 'var(--status-ok-bg)' : ($inv->status === 'voided' ? 'var(--status-danger-bg)' : 'var(--status-warn-bg)') }}; color: {{ $inv->status === 'paid' ? 'var(--status-ok)' : ($inv->status === 'voided' ? 'var(--status-danger)' : 'var(--status-warn)') }};">
                                        {{ $inv->statusLabel() }}
                                    </span>
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <div class="font-bold tabular-nums">${{ number_format((float) $inv->total, 2) }}</div>
                                    @if($inv->status !== 'voided' && $inv->balanceDue() > 0.009)
                                        <div class="text-[11px] font-semibold tabular-nums" style="color: var(--status-warn);">
                                            Saldo: ${{ number_format($inv->balanceDue(), 2) }}
                                        </div>
                                    @endif
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <div class="inline-flex gap-1.5">
                                        <a href="{{ route('app.billing.invoices.show', $inv) }}" class="vetco-btn vetco-btn-outline text-xs py-1 px-2.5 min-h-[32px]">Ver</a>
                                        <a href="{{ route('billing.invoices.print', $inv) }}" target="_blank" class="vetco-btn vetco-btn-ghost text-xs py-1 px-2 min-h-[32px]">Ticket</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="p-6">
                                    <x-ui.empty-state icon="billing" title="Sin ventas coincidentes" description="Ajusta los filtros o registra una nueva venta desde el Punto de Venta (POS)." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($invoices->hasPages())
                <div class="px-4 py-3 border-t" style="border-color: var(--border-subtle);">{{ $invoices->links() }}</div>
            @endif
        </div>
    </div>
@endsection
