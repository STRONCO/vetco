@extends('layouts.app')

@section('title', 'Kardex de Inventario')
@section('page_title', 'Kardex de Inventario')

@section('content')
    <div class="space-y-4">
        <x-ui.page-header
            title="Kardex Inmutable de Movimientos"
            subtitle="Historial auditable de entradas, ventas POS, ajustes, compras y devoluciones."
        >
            <x-slot:actions>
                <a
                    href="{{ route('app.inventory.kardex.export', request()->only(['product_id', 'type', 'date_from', 'date_to'])) }}"
                    class="vetco-btn vetco-btn-outline text-xs"
                >
                    Exportar CSV (Excel)
                </a>
            </x-slot:actions>
        </x-ui.page-header>

        <form method="GET" action="{{ route('app.inventory.kardex') }}" class="vetco-card p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 items-end">
            <div class="lg:col-span-3">
                <label class="block text-[11px] font-semibold mb-1" style="color: var(--text-muted);">Producto</label>
                <select name="product_id" class="vetco-input text-xs">
                    <option value="">Todos los productos</option>
                    @foreach($products as $prod)
                        <option value="{{ $prod->id }}" @selected($productId === $prod->id)>{{ $prod->sku }} — {{ $prod->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-3">
                <label class="block text-[11px] font-semibold mb-1" style="color: var(--text-muted);">Tipo de movimiento</label>
                <select name="type" class="vetco-input text-xs">
                    <option value="">Todos los movimientos</option>
                    @foreach(\App\Modules\Inventory\Models\InventoryMovement::TYPES as $mk => $ml)
                        <option value="{{ $mk }}" @selected($type === $mk)>{{ $ml }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-semibold mb-1" style="color: var(--text-muted);">Desde</label>
                <input type="date" name="date_from" value="{{ $dateFrom }}" class="vetco-input text-xs">
            </div>
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-semibold mb-1" style="color: var(--text-muted);">Hasta</label>
                <input type="date" name="date_to" value="{{ $dateTo }}" class="vetco-input text-xs">
            </div>
            <div class="flex gap-1.5 lg:col-span-2">
                <button type="submit" class="vetco-btn vetco-btn-primary text-xs flex-1">Filtrar</button>
                @if($hasFilters)
                    <a href="{{ route('app.inventory.kardex') }}" class="vetco-btn vetco-btn-ghost text-xs px-2.5" title="Limpiar filtros">✕</a>
                @endif
            </div>
        </form>

        <div class="vetco-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="vetco-table">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Producto / Lote</th>
                            <th>Movimiento</th>
                            <th class="text-right">Variación (±)</th>
                            <th class="text-right">Stock Final</th>
                            <th>Usuario / Nota</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($movements as $mov)
                            @php $positive = (float) $mov->quantity_delta >= 0; @endphp
                            <tr>
                                <td class="text-xs tabular-nums whitespace-nowrap">{{ $mov->created_at?->format('d/m/Y H:i') }}</td>
                                <td class="text-xs">
                                    <div class="font-semibold">{{ $mov->product?->name }}</div>
                                    <div style="color: var(--text-muted);">{{ $mov->batch ? 'Lote '.$mov->batch->batch_number : '—' }}</div>
                                </td>
                                <td class="text-xs">
                                    <span class="vetco-badge" style="background: {{ $positive ? 'var(--status-ok-bg)' : 'var(--status-warn-bg)' }}; color: {{ $positive ? 'var(--status-ok)' : 'var(--status-warn)' }};">{{ $mov->typeLabel() }}</span>
                                </td>
                                <td class="text-right font-bold tabular-nums text-xs" style="color: {{ $positive ? 'var(--status-ok)' : 'var(--status-danger)' }};">
                                    {{ $positive ? '+' : '' }}{{ (float) $mov->quantity_delta }}
                                </td>
                                <td class="text-right font-semibold tabular-nums text-xs">{{ (float) $mov->stock_after }} {{ $mov->product?->unit_of_measure }}</td>
                                <td class="text-xs">
                                    <div>{{ $mov->author?->name ?? 'Sistema' }}</div>
                                    <div style="color: var(--text-muted);">{{ $mov->notes }}</div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="p-6">
                                    <x-ui.empty-state icon="activity" title="Sin movimientos registrados en Kardex" description="Cada compra, venta POS o ajuste de inventario aparecerá aquí automáticamente." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-4 py-3 border-t flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs" style="border-color: var(--border-subtle); background: var(--surface-subtle);">
                <span style="color: var(--text-muted);">
                    @if($movements->total() > 0)
                        Mostrando <strong>{{ $movements->firstItem() }}–{{ $movements->lastItem() }}</strong> de <strong>{{ $movements->total() }}</strong> movimientos (página {{ $movements->currentPage() }} de {{ $movements->lastPage() }})
                    @else
                        0 movimientos registrados
                    @endif
                </span>
                @if($movements->hasPages())
                    <div>{{ $movements->links() }}</div>
                @endif
            </div>
        </div>
    </div>
@endsection
