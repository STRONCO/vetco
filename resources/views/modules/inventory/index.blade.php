@extends('layouts.app')

@section('title', 'Inventario y Farmacia')
@section('page_title', 'Inventario y Farmacia')

@section('content')
    <div class="space-y-4">
        <x-ui.page-header
            title="Catálogo, Farmacia y Lotes (FEFO)"
            subtitle="Control de existencias por sucursal, caducidades y servicios facturables en POS."
        >
            <x-slot:actions>
                @can('inventory.kardex.view')
                    <a href="{{ route('app.inventory.kardex') }}" class="vetco-btn vetco-btn-outline text-xs">Kardex</a>
                @endcan
                @can('inventory.purchases.manage')
                    <a href="{{ route('app.inventory.purchases') }}" class="vetco-btn vetco-btn-outline text-xs">Compras</a>
                @endcan
                @can('inventory.products.manage')
                    <button type="button" onclick="openProductModal(null)" class="vetco-btn vetco-btn-primary text-xs">+ Nuevo Producto / Servicio</button>
                @endcan
            </x-slot:actions>
        </x-ui.page-header>

        <!-- Tira compacta de accesos rápidos y alertas -->
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-1.5" role="navigation" aria-label="Alertas rápidas de inventario">
                <a
                    href="{{ route('app.inventory.index') }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold border transition"
                    style="{{ $alertFilter === '' ? 'background: var(--brand-primary-soft); border-color: var(--brand-primary); color: var(--brand-primary-light);' : 'background: var(--surface-card); border-color: var(--border-subtle); color: var(--text-secondary);' }}"
                >
                    <span>Activos</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[11px] tabular-nums" style="background: var(--surface-subtle);">{{ $kpis['total_products'] }}</span>
                </a>

                <a
                    href="{{ route('app.inventory.index', ['alert' => 'low_stock']) }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold border transition"
                    style="{{ $alertFilter === 'low_stock' ? 'background: var(--status-warn-bg); border-color: var(--status-warn); color: var(--status-warn);' : 'background: var(--surface-card); border-color: var(--border-subtle); color: var(--text-secondary);' }}"
                >
                    <span>Stock Bajo</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[11px] tabular-nums" style="background: var(--surface-subtle);">{{ $kpis['low_stock'] }}</span>
                </a>

                <a
                    href="{{ route('app.inventory.index', ['alert' => 'expiring']) }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold border transition"
                    style="{{ $alertFilter === 'expiring' ? 'background: var(--status-info-bg); border-color: var(--status-info); color: var(--status-info);' : 'background: var(--surface-card); border-color: var(--border-subtle); color: var(--text-secondary);' }}"
                >
                    <span>Caducan ≤ 60 días</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[11px] tabular-nums" style="background: var(--surface-subtle);">{{ $kpis['expiring_soon'] }}</span>
                </a>

                <a
                    href="{{ route('app.inventory.index', ['alert' => 'expired']) }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold border transition"
                    style="{{ $alertFilter === 'expired' ? 'background: var(--status-danger-bg); border-color: var(--status-danger); color: var(--status-danger);' : 'background: var(--surface-card); border-color: var(--border-subtle); color: var(--text-secondary);' }}"
                >
                    <span>Lotes Caducados</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[11px] tabular-nums" style="background: var(--surface-subtle);">{{ $kpis['expired'] }}</span>
                </a>
            </div>

            <span class="text-xs font-medium tabular-nums" style="color: var(--text-muted);">
                {{ $products->total() }} {{ $products->total() === 1 ? 'producto' : 'productos' }}
            </span>
        </div>

        <!-- Barra de filtros con búsqueda, tipo, categoría y tamaño de página -->
        <form method="GET" action="{{ route('app.inventory.index') }}" class="vetco-card p-3.5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 items-center">
            @if($alertFilter !== '')
                <input type="hidden" name="alert" value="{{ $alertFilter }}">
            @endif
            <input
                type="search"
                name="q"
                value="{{ $search }}"
                class="vetco-input lg:col-span-4"
                placeholder="Buscar por nombre, SKU, código de barras o principio activo..."
            >
            <select name="type" class="vetco-input text-xs lg:col-span-2" aria-label="Filtrar por tipo">
                <option value="">Todos los tipos</option>
                @foreach(\App\Modules\Inventory\Models\Product::TYPES as $tk => $tl)
                    <option value="{{ $tk }}" @selected($typeFilter === $tk)>{{ $tl }}</option>
                @endforeach
            </select>
            <select name="category_id" class="vetco-input text-xs lg:col-span-2" aria-label="Filtrar por categoría">
                <option value="">Todas las categorías</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" @selected($categoryId === $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>
            <select name="per_page" class="vetco-input text-xs lg:col-span-2" aria-label="Productos por página" onchange="this.form.submit()">
                @foreach([10, 15, 25, 50] as $size)
                    <option value="{{ $size }}" @selected($perPage === $size)>Mostrar {{ $size }}</option>
                @endforeach
            </select>
            <div class="flex gap-1.5 lg:col-span-2">
                <button type="submit" class="vetco-btn vetco-btn-primary text-xs flex-1">Filtrar</button>
                @if($hasFilters)
                    <a href="{{ route('app.inventory.index') }}" class="vetco-btn vetco-btn-ghost text-xs px-2.5" title="Limpiar filtros">✕</a>
                @endif
            </div>
        </form>

        <!-- Catálogo tabulado + tarjetas móviles -->
        <div class="vetco-card overflow-hidden">
            <div class="hidden md:block overflow-x-auto">
                <table class="vetco-table">
                    <thead>
                        <tr>
                            <th>Producto / SKU</th>
                            <th>Tipo / Categoría</th>
                            <th>Existencia y Lotes (FEFO)</th>
                            <th class="text-right">Precio Venta</th>
                            <th class="text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($products as $product)
                            @php
                                $stock = (float) ($product->branch_stock ?? 0);
                                $isLow = $product->track_inventory && $stock <= (float) $product->min_stock;
                            @endphp
                            <tr>
                                <td>
                                    <div class="font-semibold">{{ $product->name }}</div>
                                    <div class="text-xs font-mono" style="color: var(--text-muted);">
                                        {{ $product->sku }}
                                        @if($product->barcode) · BAR: {{ $product->barcode }} @endif
                                        @if($product->active_ingredient) · {{ $product->active_ingredient }} @endif
                                    </div>
                                </td>
                                <td class="text-xs">
                                    <span class="vetco-badge" style="background: var(--brand-primary-soft); color: var(--brand-primary-light);">{{ $product->typeLabel() }}</span>
                                    @if($product->category)<div class="mt-1" style="color: var(--text-muted);">{{ $product->category->name }}</div>@endif
                                </td>
                                <td class="text-xs">
                                    @if(! $product->track_inventory)
                                        <span style="color: var(--text-muted);">Servicio (sin stock)</span>
                                    @else
                                        <div class="font-bold tabular-nums" style="color: {{ $isLow ? 'var(--status-danger)' : 'var(--status-ok)' }};">
                                            {{ rtrim(rtrim(number_format($stock, 3, '.', ''), '0'), '.') }} {{ $product->unit_of_measure }}
                                            @if($isLow) <span class="vetco-badge text-[10px]" style="background: var(--status-danger-bg); color: var(--status-danger);">Mín {{ (float) $product->min_stock }}</span> @endif
                                        </div>
                                        <div class="flex flex-wrap gap-1 mt-1">
                                            @foreach($product->batches->take(3) as $batch)
                                                <span class="vetco-badge text-[10px]" style="background: {{ $batch->isExpired() ? 'var(--status-danger-bg)' : ($batch->isExpiringSoon() ? 'var(--status-warn-bg)' : 'var(--surface-elevated)') }}; color: {{ $batch->isExpired() ? 'var(--status-danger)' : ($batch->isExpiringSoon() ? 'var(--status-warn)' : 'var(--text-secondary)') }};">
                                                    Lote {{ $batch->batch_number }} ({{ (float) $batch->quantity_on_hand }}){{ $batch->expiration_date ? ' · Cad '.$batch->expiration_date->format('m/y') : '' }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td class="text-right tabular-nums">
                                    <div class="font-bold">${{ number_format((float) $product->sale_price, 2) }}</div>
                                    <div class="text-[11px]" style="color: var(--text-muted);">IVA {{ (float) $product->tax_rate }}%</div>
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <div class="inline-flex gap-1.5">
                                        @if($product->track_inventory && auth()->user()->can('adjustStock', $product))
                                            <button type="button" onclick="openAdjustModal({{ Js::from(['url' => route('app.inventory.products.adjust', $product), 'name' => $product->name, 'stock' => $stock, 'unit' => $product->unit_of_measure]) }})" class="vetco-btn vetco-btn-outline text-xs py-1 px-2.5 min-h-[34px]">Ajustar</button>
                                        @endif
                                        @can('update', $product)
                                            <button type="button" onclick="openProductModal({{ Js::from([
                                                'url' => route('app.inventory.products.update', $product),
                                                'sku' => $product->sku,
                                                'barcode' => $product->barcode,
                                                'name' => $product->name,
                                                'category_id' => $product->category_id,
                                                'item_type' => $product->item_type,
                                                'active_ingredient' => $product->active_ingredient,
                                                'presentation' => $product->presentation,
                                                'unit_of_measure' => $product->unit_of_measure,
                                                'cost_price' => $product->cost_price,
                                                'sale_price' => $product->sale_price,
                                                'tax_rate' => $product->tax_rate,
                                                'min_stock' => $product->min_stock,
                                                'track_inventory' => $product->track_inventory,
                                                'track_batches' => $product->track_batches,
                                                'requires_prescription' => $product->requires_prescription,
                                            ]) }})" class="vetco-btn vetco-btn-outline text-xs py-1 px-2.5 min-h-[34px]">Editar</button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-6">
                                    <x-ui.empty-state icon="box" title="No hay productos que coincidan" description="Ajusta los filtros o registra un nuevo producto o servicio en el catálogo." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Tarjetas móviles con acciones completas -->
            <div class="md:hidden divide-y" style="border-color: var(--border-subtle);">
                @forelse($products as $product)
                    @php $stock = (float) ($product->branch_stock ?? 0); @endphp
                    <div class="p-4 space-y-2.5">
                        <div class="flex justify-between gap-2">
                            <div>
                                <div class="font-semibold">{{ $product->name }}</div>
                                <div class="text-xs font-mono" style="color: var(--text-muted);">{{ $product->sku }} · {{ $product->typeLabel() }}</div>
                            </div>
                            <div class="text-right tabular-nums">
                                <div class="font-bold">${{ number_format((float) $product->sale_price, 2) }}</div>
                                <div class="text-[11px]" style="color: var(--text-muted);">IVA {{ (float) $product->tax_rate }}%</div>
                            </div>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs" style="color: var(--text-secondary);">
                                {{ $product->track_inventory ? "Stock: {$stock} {$product->unit_of_measure}" : 'Servicio clínico' }}
                            </span>
                            <div class="flex gap-1.5">
                                @if($product->track_inventory && auth()->user()->can('adjustStock', $product))
                                    <button type="button" onclick="openAdjustModal({{ Js::from(['url' => route('app.inventory.products.adjust', $product), 'name' => $product->name, 'stock' => $stock, 'unit' => $product->unit_of_measure]) }})" class="vetco-btn vetco-btn-outline text-xs py-1 px-2.5 min-h-[34px]">Ajustar</button>
                                @endif
                                @can('update', $product)
                                    <button type="button" onclick="openProductModal({{ Js::from([
                                        'url' => route('app.inventory.products.update', $product),
                                        'sku' => $product->sku,
                                        'barcode' => $product->barcode,
                                        'name' => $product->name,
                                        'category_id' => $product->category_id,
                                        'item_type' => $product->item_type,
                                        'active_ingredient' => $product->active_ingredient,
                                        'presentation' => $product->presentation,
                                        'unit_of_measure' => $product->unit_of_measure,
                                        'cost_price' => $product->cost_price,
                                        'sale_price' => $product->sale_price,
                                        'tax_rate' => $product->tax_rate,
                                        'min_stock' => $product->min_stock,
                                        'track_inventory' => $product->track_inventory,
                                        'track_batches' => $product->track_batches,
                                        'requires_prescription' => $product->requires_prescription,
                                    ]) }})" class="vetco-btn vetco-btn-outline text-xs py-1 px-2.5 min-h-[34px]">Editar</button>
                                @endcan
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="p-5"><x-ui.empty-state icon="box" title="Sin productos registrados" /></div>
                @endforelse
            </div>

            <!-- Pie de paginación siempre visible con resumen -->
            <div class="px-4 py-3 border-t flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs" style="border-color: var(--border-subtle); background: var(--surface-subtle);">
                <span style="color: var(--text-muted);">
                    @if($products->total() > 0)
                        Mostrando <strong>{{ $products->firstItem() }}–{{ $products->lastItem() }}</strong> de <strong>{{ $products->total() }}</strong> productos (página {{ $products->currentPage() }} de {{ $products->lastPage() }})
                    @else
                        0 productos en esta vista
                    @endif
                </span>
                @if($products->hasPages())
                    <div>{{ $products->links() }}</div>
                @endif
            </div>
        </div>
    </div>

    <!-- Modal Crear / Editar Producto -->
    <dialog id="modal-product" class="vetco-dialog max-w-xl w-[calc(100%-2rem)]">
        <form id="form-product" method="POST" action="{{ route('app.inventory.products.store') }}" class="p-6 space-y-4">
            @csrf
            <input type="hidden" id="prod-method" name="_method" value="PUT" disabled>
            <div class="flex items-center justify-between">
                <h3 id="modal-product-title" class="text-lg font-bold">Nuevo Producto o Servicio</h3>
                <button type="button" onclick="this.closest('dialog').close()" class="text-sm px-2 py-1" style="color: var(--text-muted);">✕</button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold mb-1">Nombre *</label>
                    <input type="text" id="pr-name" name="name" required maxlength="180" class="vetco-input">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">SKU *</label>
                    <input type="text" id="pr-sku" name="sku" required maxlength="60" class="vetco-input" placeholder="MED-001">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Código de barras</label>
                    <input type="text" id="pr-barcode" name="barcode" maxlength="80" class="vetco-input">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Tipo *</label>
                    <select id="pr-type" name="item_type" required class="vetco-input">
                        @foreach(\App\Modules\Inventory\Models\Product::TYPES as $tk => $tl)
                            <option value="{{ $tk }}">{{ $tl }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Categoría</label>
                    <select id="pr-category" name="category_id" class="vetco-input">
                        <option value="">Sin categoría</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Principio activo</label>
                    <input type="text" id="pr-ingredient" name="active_ingredient" class="vetco-input">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Presentación / Unidad *</label>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="text" id="pr-presentation" name="presentation" class="vetco-input" placeholder="Caja 10 tab">
                        <input type="text" id="pr-unit" name="unit_of_measure" value="pieza" required class="vetco-input" placeholder="pieza, mL">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Precio costo *</label>
                    <input type="number" step="any" min="0" id="pr-cost" name="cost_price" value="0" required class="vetco-input">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Precio venta *</label>
                    <input type="number" step="any" min="0" id="pr-sale" name="sale_price" value="0" required class="vetco-input">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">IVA % *</label>
                    <input type="number" step="any" min="0" max="50" id="pr-tax" name="tax_rate" value="16" required class="vetco-input">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Stock mínimo *</label>
                    <input type="number" step="any" min="0" id="pr-min" name="min_stock" value="5" required class="vetco-input">
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:flex-wrap gap-3 pt-1">
                <x-ui.toggle id="pr-track" name="track_inventory" :checked="true" label="Controlar existencias" onchange="syncProductStockFields()" />
                <x-ui.toggle id="pr-batches" name="track_batches" :checked="true" label="Lotes y caducidad (FEFO)" onchange="syncProductStockFields()" />
                <x-ui.toggle id="pr-rx" name="requires_prescription" label="Requiere receta" />
            </div>

            <div id="initial-stock-block" class="rounded-xl p-3.5 border grid grid-cols-1 sm:grid-cols-3 gap-2.5" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                <div>
                    <label class="block text-[11px] font-semibold mb-1">Stock inicial</label>
                    <input type="number" step="any" min="0" name="initial_stock" value="0" class="vetco-input text-xs min-h-[36px]">
                </div>
                <div class="pr-batch-field">
                    <label class="block text-[11px] font-semibold mb-1">Lote inicial</label>
                    <input type="text" name="initial_batch_number" class="vetco-input text-xs min-h-[36px]" placeholder="LOT-001">
                </div>
                <div class="pr-batch-field">
                    <label class="block text-[11px] font-semibold mb-1">Caducidad</label>
                    <input type="date" name="initial_expiration_date" class="vetco-input text-xs min-h-[36px]">
                </div>
            </div>

            <input type="hidden" name="is_active" value="1">

            <div class="flex justify-end gap-2">
                <button type="button" onclick="this.closest('dialog').close()" class="vetco-btn vetco-btn-outline">Cancelar</button>
                <button type="submit" class="vetco-btn vetco-btn-primary">Guardar</button>
            </div>
        </form>
    </dialog>

    <!-- Modal Ajuste de Stock -->
    <dialog id="modal-adjust" class="vetco-dialog max-w-md w-[calc(100%-2rem)]">
        <form id="form-adjust" method="POST" action="" class="p-6 space-y-4">
            @csrf
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-bold">Ajuste de Inventario</h3>
                    <p id="adj-subtitle" class="text-xs" style="color: var(--text-muted);"></p>
                </div>
                <button type="button" onclick="this.closest('dialog').close()" class="text-sm px-2 py-1" style="color: var(--text-muted);">✕</button>
            </div>
            <div class="space-y-3">
                <div>
                    <label class="block text-xs font-semibold mb-1">Tipo de movimiento *</label>
                    <select id="adj-movement-type" name="movement_type" required class="vetco-input" onchange="syncAdjustFields()">
                        <option value="adjustment_in">Entrada por ajuste / conteo (+)</option>
                        <option value="adjustment_out">Salida por ajuste / merma (-)</option>
                        <option value="clinical_dispense">Consumo clínico interno (-)</option>
                        <option value="expired">Baja por caducidad (-)</option>
                        <option value="return">Devolución a inventario (+)</option>
                    </select>
                    <p id="adj-help" class="text-[11px] mt-1.5" style="color: var(--text-muted);">Suma unidades al inventario (por ejemplo, al encontrar sobrantes en conteo físico).</p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Cantidad *</label>
                        <input type="number" step="any" min="0.001" name="quantity" value="1" required class="vetco-input">
                    </div>
                    <div class="adj-inbound-only">
                        <label class="block text-xs font-semibold mb-1">Lote (opcional)</label>
                        <input type="text" name="batch_number" class="vetco-input" placeholder="GENERAL">
                    </div>
                </div>
                <div class="adj-inbound-only">
                    <label class="block text-xs font-semibold mb-1">Fecha caducidad (opcional)</label>
                    <input type="date" name="expiration_date" class="vetco-input">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Motivo / Justificación *</label>
                    <input type="text" name="notes" required minlength="3" maxlength="255" class="vetco-input" placeholder="Ej. Conteo físico mensual, merma, baja de lote vencido...">
                </div>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="this.closest('dialog').close()" class="vetco-btn vetco-btn-outline">Cancelar</button>
                <button type="submit" class="vetco-btn vetco-btn-primary">Registrar Movimiento</button>
            </div>
        </form>
    </dialog>

    <script>
        let isEditingProduct = false;

        function syncProductStockFields() {
            const track = document.getElementById('pr-track').checked;
            const batches = document.getElementById('pr-batches').checked;
            const initBlock = document.getElementById('initial-stock-block');
            initBlock.classList.toggle('hidden', isEditingProduct || !track);
            document.querySelectorAll('.pr-batch-field').forEach((el) => {
                el.classList.toggle('hidden', !batches);
            });
        }

        function openProductModal(p) {
            const form = document.getElementById('form-product');
            const method = document.getElementById('prod-method');
            if (p) {
                isEditingProduct = true;
                document.getElementById('modal-product-title').textContent = 'Editar Producto';
                form.action = p.url;
                method.disabled = false;
                document.getElementById('pr-name').value = p.name || '';
                document.getElementById('pr-sku').value = p.sku || '';
                document.getElementById('pr-barcode').value = p.barcode || '';
                document.getElementById('pr-type').value = p.item_type || 'medication';
                document.getElementById('pr-category').value = p.category_id || '';
                document.getElementById('pr-ingredient').value = p.active_ingredient || '';
                document.getElementById('pr-presentation').value = p.presentation || '';
                document.getElementById('pr-unit').value = p.unit_of_measure || 'pieza';
                document.getElementById('pr-cost').value = p.cost_price ?? 0;
                document.getElementById('pr-sale').value = p.sale_price ?? 0;
                document.getElementById('pr-tax').value = p.tax_rate ?? 16;
                document.getElementById('pr-min').value = p.min_stock ?? 0;
                document.getElementById('pr-track').checked = Boolean(p.track_inventory);
                document.getElementById('pr-batches').checked = Boolean(p.track_batches);
                document.getElementById('pr-rx').checked = Boolean(p.requires_prescription);
            } else {
                isEditingProduct = false;
                document.getElementById('modal-product-title').textContent = 'Nuevo Producto o Servicio';
                form.action = @js(route('app.inventory.products.store'));
                method.disabled = true;
                form.reset();
                document.getElementById('pr-tax').value = 16;
                document.getElementById('pr-track').checked = true;
                document.getElementById('pr-batches').checked = true;
            }
            syncProductStockFields();
            document.getElementById('modal-product').showModal();
        }

        const adjustHelpMap = {
            adjustment_in: 'Suma unidades al inventario (ej. sobrante encontrado en conteo físico).',
            adjustment_out: 'Descuenta unidades por merma, rotura o faltante en conteo físico (aplica FEFO).',
            clinical_dispense: 'Descuenta insumos/medicamentos usados internamente en consulta o cirugía sin venta directa en POS.',
            expired: 'Da de baja piezas de un lote ya caducado (descuenta primero el lote más próximo o vencido por FEFO).',
            return: 'Reingresa piezas devueltas al inventario disponible.',
        };

        function syncAdjustFields() {
            const type = document.getElementById('adj-movement-type').value;
            const isInbound = type === 'adjustment_in' || type === 'return';
            document.querySelectorAll('.adj-inbound-only').forEach((el) => {
                el.classList.toggle('hidden', !isInbound);
            });
            document.getElementById('adj-help').textContent = adjustHelpMap[type] || '';
        }

        function openAdjustModal(data) {
            const form = document.getElementById('form-adjust');
            form.reset();
            form.action = data.url;
            document.getElementById('adj-subtitle').textContent = `${data.name} · Stock actual: ${data.stock} ${data.unit}`;
            syncAdjustFields();
            document.getElementById('modal-adjust').showModal();
        }
    </script>
@endsection
