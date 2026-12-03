@extends('layouts.app')

@section('title', 'Historial de Cortes de Caja')
@section('page_title', 'Historial de Cortes de Caja')

@section('content')
    <div class="space-y-5">
        <x-ui.page-header
            title="Cortes de Caja"
            subtitle="Auditoría de arqueos cerrados por rango de fechas, detalle de movimientos, impresión y exportación CSV."
        >
            <x-slot:actions>
                <a
                    href="{{ route('app.billing.cash.export', request()->only(['date_from', 'date_to'])) }}"
                    class="vetco-btn vetco-btn-outline text-xs"
                >
                    Exportar CSV (Excel)
                </a>
                @can('billing.invoices.create')
                    <a href="{{ route('app.billing.pos.index') }}" class="vetco-btn vetco-btn-primary text-xs">+ Nueva Venta POS</a>
                @endcan
            </x-slot:actions>
        </x-ui.page-header>

        <!-- Filtros de fecha -->
        <form method="GET" action="{{ route('app.billing.cash.history') }}" class="vetco-card p-4 flex flex-wrap items-end gap-3">
            <div>
                <label class="block text-[11px] font-semibold mb-1" style="color: var(--text-muted);">Cierre desde</label>
                <input type="date" name="date_from" value="{{ $dateFrom }}" class="vetco-input text-xs min-h-[38px]">
            </div>
            <div>
                <label class="block text-[11px] font-semibold mb-1" style="color: var(--text-muted);">Cierre hasta</label>
                <input type="date" name="date_to" value="{{ $dateTo }}" class="vetco-input text-xs min-h-[38px]">
            </div>
            <div class="flex items-center gap-1.5">
                <button type="submit" class="vetco-btn vetco-btn-primary text-xs min-h-[38px] px-4">Filtrar</button>
                @if($hasFilters)
                    <a href="{{ route('app.billing.cash.history') }}" class="vetco-btn vetco-btn-ghost text-xs min-h-[38px] px-2.5" title="Limpiar filtros">✕</a>
                @endif
            </div>
        </form>

        <!-- Tabla paginada de cortes cerrados -->
        <section class="vetco-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="vetco-table text-xs">
                    <thead>
                        <tr>
                            <th>Caja / Turno</th>
                            <th>Cajero</th>
                            <th class="text-right">Inicial</th>
                            <th class="text-right">Esperado</th>
                            <th class="text-right">Real</th>
                            <th class="text-right">Diferencia</th>
                            <th class="text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($pastSessions as $sess)
                            <tr>
                                <td>
                                    <div class="font-semibold">{{ $sess->cashRegister?->name }} <span class="font-mono text-[11px]" style="color: var(--text-muted);">#{{ $sess->id }}</span></div>
                                    <div style="color: var(--text-muted);">{{ $sess->opened_at?->format('d/m/Y H:i') }} → {{ $sess->closed_at?->format('d/m/Y H:i') }}</div>
                                </td>
                                <td>
                                    <div>{{ $sess->opener?->name }} / {{ $sess->closer?->name }}</div>
                                    <div style="color: var(--text-muted);">{{ $sess->movements_count }} mov. manual(es)</div>
                                </td>
                                <td class="text-right tabular-nums">${{ number_format((float) $sess->opening_amount, 2) }}</td>
                                <td class="text-right tabular-nums">${{ number_format((float) $sess->expected_closing_amount, 2) }}</td>
                                <td class="text-right tabular-nums font-semibold">${{ number_format((float) $sess->actual_closing_amount, 2) }}</td>
                                <td class="text-right tabular-nums font-bold" style="color: {{ abs((float) $sess->difference_amount) < 0.01 ? 'var(--status-ok)' : 'var(--status-danger)' }};">
                                    {{ (float) $sess->difference_amount > 0 ? '+' : '' }}${{ number_format((float) $sess->difference_amount, 2) }}
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <div class="inline-flex gap-1.5">
                                        <a href="{{ route('app.billing.cash.show', $sess) }}" class="vetco-btn vetco-btn-outline text-xs py-1 px-2.5 min-h-[32px]">Ver detalle</a>
                                        <a href="{{ route('app.billing.cash.print', $sess) }}" target="_blank" class="vetco-btn vetco-btn-ghost text-xs py-1 px-2 min-h-[32px]">Imprimir</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="p-6">
                                    <x-ui.empty-state icon="cash" title="Sin cortes de caja registrados" description="Cuando cierres un turno aparecerá aquí con su arqueo completo." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-4 py-3 border-t flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs" style="border-color: var(--border-subtle); background: var(--surface-subtle);">
                <span style="color: var(--text-muted);">
                    @if($pastSessions->total() > 0)
                        Mostrando <strong>{{ $pastSessions->firstItem() }}–{{ $pastSessions->lastItem() }}</strong> de <strong>{{ $pastSessions->total() }}</strong> cortes (página {{ $pastSessions->currentPage() }} de {{ $pastSessions->lastPage() }})
                    @else
                        0 cortes cerrados
                    @endif
                </span>
                @if($pastSessions->hasPages())
                    <div>{{ $pastSessions->links() }}</div>
                @endif
            </div>
        </section>
    </div>
@endsection
