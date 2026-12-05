@extends('layouts.app')

@section('title', 'Compras a Proveedores')
@section('page_title', 'Compras y Recepción de Inventario')

@section('content')
    <div class="space-y-5">
        <x-ui.page-header
            title="Órdenes de Compra y Proveedores"
            subtitle="Registra compras para ingresar lotes y caducidades automáticamente al inventario y kardex."
        >
            <x-slot:actions>
                @can('inventory.products.manage')
                    <button type="button" onclick="document.getElementById('modal-quick-product').showModal()" class="vetco-btn vetco-btn-outline text-xs">+ Nuevo Producto</button>
                @endcan
                <button type="button" onclick="document.getElementById('modal-supplier').showModal()" class="vetco-btn vetco-btn-outline text-xs">+ Proveedor</button>
            </x-slot:actions>
        </x-ui.page-header>

        <form
            id="po-receive-form"
            method="POST"
            action="{{ route('app.inventory.purchases.store') }}"
            data-vetco-autosave="purchase_{{ auth()->id() }}"
            class="vetco-card p-5 space-y-4"
        >
            @csrf
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <h3 class="text-base font-bold">Recibir Nueva Compra</h3>
                    <span data-autosave-status class="hidden text-[11px] font-medium px-2.5 py-0.5 rounded-full border" style="background: var(--surface-subtle); border-color: var(--border-subtle); color: var(--text-muted);"></span>
                </div>
                <span class="text-xs" style="color: var(--text-muted);">¿No aparece un producto? Créalo al instante con <strong>+ Nuevo Producto</strong> arriba.</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-semibold mb-1">Proveedor *</label>
                    <select name="supplier_id" required class="vetco-input">
                        <option value="">Selecciona proveedor...</option>
                        @foreach($suppliers as $sup)
                            <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Fecha de compra *</label>
                    <input type="date" name="ordered_at" value="{{ today()->toDateString() }}" required class="vetco-input">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Factura / Referencia proveedor</label>
                    <input type="text" name="supplier_invoice_ref" class="vetco-input" placeholder="F-90412">
                </div>
            </div>

            <div class="space-y-2.5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase" style="color: var(--brand-primary-light);">Partidas recibidas</span>
                    <button type="button" onclick="addPurchaseRow()" class="vetco-btn vetco-btn-outline text-xs py-1 px-2.5 min-h-[32px]">+ Agregar línea</button>
                </div>

                <!-- Encabezados claros de cada columna en escritorio -->
                <div class="hidden sm:grid sm:grid-cols-12 gap-2 px-1 text-[11px] font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                    <div class="sm:col-span-4">Producto (con control de stock) *</div>
                    <div class="sm:col-span-2">Lote (opcional)</div>
                    <div class="sm:col-span-2">Caducidad</div>
                    <div class="sm:col-span-2">Cantidad *</div>
                    <div class="sm:col-span-2">Costo unit. *</div>
                </div>

                <div id="po-items-container" class="space-y-2">
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center po-row">
                        <select name="items[0][product_id]" required class="vetco-input text-xs sm:col-span-4 po-product-select" onchange="onPurchaseProductChange(this)">
                            <option value="">Selecciona producto...</option>
                            @foreach($products as $prod)
                                <option value="{{ $prod->id }}" data-cost="{{ (float) $prod->cost_price }}">{{ $prod->sku }} — {{ $prod->name }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="items[0][batch_number]" class="vetco-input text-xs sm:col-span-2" placeholder="Lote (ej. LOT-01)">
                        <input type="date" name="items[0][expiration_date]" class="vetco-input text-xs sm:col-span-2" title="Fecha de caducidad del lote">
                        <input type="number" step="any" min="0.001" name="items[0][quantity]" value="1" required class="vetco-input text-xs sm:col-span-2 po-qty" placeholder="Cant." oninput="recalcPurchaseSubtotal()">
                        <div class="flex items-center gap-1 sm:col-span-2">
                            <input type="number" step="any" min="0" name="items[0][unit_cost]" required class="vetco-input text-xs po-cost" placeholder="Costo unit." oninput="recalcPurchaseSubtotal()">
                            <button type="button" onclick="removePurchaseRow(this)" class="vetco-btn vetco-btn-ghost text-xs px-2 min-h-[38px]" title="Quitar línea">✕</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="pt-2 border-t flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3" style="border-color: var(--border-subtle);">
                <div class="text-xs" style="color: var(--text-muted);">
                    Subtotal estimado (sin IVA): <strong id="po-subtotal-preview" class="text-sm tabular-nums" style="color: var(--text-primary);">$0.00</strong>
                </div>
                <button type="submit" class="vetco-btn vetco-btn-primary text-xs">Registrar y Recibir en Inventario</button>
            </div>
        </form>

        <div class="vetco-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="vetco-table">
                    <thead>
                        <tr>
                            <th>Orden</th>
                            <th>Fecha</th>
                            <th>Proveedor</th>
                            <th>Partidas</th>
                            <th class="text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($orders as $order)
                            <tr>
                                <td class="font-mono text-xs font-bold" style="color: var(--brand-primary-light);">{{ $order->order_number }}</td>
                                <td class="text-xs tabular-nums">{{ $order->ordered_at->format('d/m/Y') }}</td>
                                <td class="text-xs">
                                    <div class="font-semibold">{{ $order->supplier?->name }}</div>
                                    <div style="color: var(--text-muted);">{{ $order->supplier_invoice_ref ?: 'Sin ref.' }}</div>
                                </td>
                                <td class="text-xs">{{ $order->items->count() }} producto(s)</td>
                                <td class="text-right font-bold tabular-nums">${{ number_format((float) $order->total, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-6">
                                    <x-ui.empty-state icon="box" title="Sin órdenes de compra registradas" description="Registra tu primera recepción arriba para cargar lotes al inventario." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3 border-t flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs" style="border-color: var(--border-subtle); background: var(--surface-subtle);">
                <span style="color: var(--text-muted);">
                    @if($orders->total() > 0)
                        Mostrando <strong>{{ $orders->firstItem() }}–{{ $orders->lastItem() }}</strong> de <strong>{{ $orders->total() }}</strong> órdenes
                    @else
                        0 órdenes registradas
                    @endif
                </span>
                @if($orders->hasPages())
                    <div>{{ $orders->links() }}</div>
                @endif
            </div>
        </div>
    </div>

    <!-- Modal Nuevo Proveedor -->
    <dialog id="modal-supplier" class="vetco-dialog max-w-md w-[calc(100%-2rem)]">
        <form method="POST" action="{{ route('app.inventory.suppliers.store') }}" class="p-6 space-y-4">
            @csrf
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-bold">Nuevo Proveedor</h3>
                <button type="button" onclick="this.closest('dialog').close()" class="text-sm px-2 py-1" style="color: var(--text-muted);">✕</button>
            </div>
            <div class="space-y-3">
                <input type="text" name="name" required class="vetco-input" placeholder="Nombre del distribuidor / laboratorio *">
                <input type="text" name="tax_id" class="vetco-input" placeholder="RFC">
                <input type="text" name="contact_name" class="vetco-input" placeholder="Nombre de contacto">
                <input type="tel" name="phone" class="vetco-input" placeholder="Teléfono">
                <input type="email" name="email" class="vetco-input" placeholder="Correo electrónico">
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="this.closest('dialog').close()" class="vetco-btn vetco-btn-outline">Cancelar</button>
                <button type="submit" class="vetco-btn vetco-btn-primary">Guardar Proveedor</button>
            </div>
        </form>
    </dialog>

    <!-- Modal Alta Rápida de Producto desde Compras (no recarga la página ni borra tus partidas) -->
    @can('inventory.products.manage')
        <dialog id="modal-quick-product" class="vetco-dialog max-w-lg w-[calc(100%-2rem)]">
            <form id="form-quick-product" class="p-6 space-y-4" onsubmit="submitQuickProduct(event)">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-bold">Alta Rápida de Producto</h3>
                        <p class="text-xs" style="color: var(--text-muted);">Se agrega al catálogo con control de existencias y queda listo para seleccionarlo en tu compra.</p>
                    </div>
                    <button type="button" onclick="this.closest('dialog').close()" class="text-sm px-2 py-1" style="color: var(--text-muted);">✕</button>
                </div>

                <div id="qp-error" class="hidden rounded-xl px-3 py-2 text-xs font-medium border" style="background: var(--status-danger-bg); border-color: var(--status-danger); color: var(--status-danger);"></div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold mb-1">Nombre del producto *</label>
                        <input type="text" name="name" required maxlength="180" class="vetco-input" placeholder="Ej. Amoxicilina 250mg Caja 20 tab">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">SKU *</label>
                        <input type="text" name="sku" required maxlength="60" class="vetco-input" placeholder="MED-050">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Tipo *</label>
                        <select name="item_type" required class="vetco-input">
                            @foreach(\App\Modules\Inventory\Models\Product::TYPES as $tk => $tl)
                                @if($tk !== 'service')
                                    <option value="{{ $tk }}">{{ $tl }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Categoría</label>
                        <select name="category_id" class="vetco-input">
                            <option value="">Sin categoría</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Unidad de medida *</label>
                        <input type="text" name="unit_of_measure" value="pieza" required class="vetco-input" placeholder="pieza, caja, frasco, mL">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Costo unitario *</label>
                        <input type="number" step="any" min="0" name="cost_price" value="0" required class="vetco-input">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Precio venta *</label>
                        <input type="number" step="any" min="0" name="sale_price" value="0" required class="vetco-input">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">IVA % *</label>
                        <input type="number" step="any" min="0" max="50" name="tax_rate" value="16" required class="vetco-input">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Stock mínimo *</label>
                        <input type="number" step="any" min="0" name="min_stock" value="5" required class="vetco-input">
                    </div>
                </div>

                <input type="hidden" name="track_inventory" value="1">
                <input type="hidden" name="track_batches" value="1">
                <input type="hidden" name="is_active" value="1">

                <div class="flex justify-end gap-2">
                    <button type="button" onclick="this.closest('dialog').close()" class="vetco-btn vetco-btn-outline">Cancelar</button>
                    <button type="submit" id="qp-submit" data-no-spinner class="vetco-btn vetco-btn-primary">Crear y usar en compra</button>
                </div>
            </form>
        </dialog>
    @endcan

    <script>
        let poRowIndex = 1;
        const poProductOptions = @js($products->map(fn($p) => ['id' => $p->id, 'label' => "{$p->sku} — {$p->name}", 'cost' => (float) $p->cost_price])->values());
        const poOldItems = @js(old('items', []));

        function escapePurchaseHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function buildProductOptionsHtml(selectedId = '') {
            return ['<option value="">Selecciona producto...</option>', ...poProductOptions.map((p) =>
                `<option value="${p.id}" data-cost="${p.cost}" ${String(p.id) === String(selectedId) ? 'selected' : ''}>${escapePurchaseHtml(p.label)}</option>`
            )].join('');
        }

        function addPurchaseRow(preset = null) {
            const idx = poRowIndex++;
            const row = document.createElement('div');
            row.className = 'grid grid-cols-1 sm:grid-cols-12 gap-2 items-center po-row';
            const prodId = preset?.product_id ?? '';
            const batch = escapePurchaseHtml(preset?.batch_number ?? '');
            const exp = escapePurchaseHtml(preset?.expiration_date ?? '');
            const qty = escapePurchaseHtml(preset?.quantity ?? '1');
            const cost = escapePurchaseHtml(preset?.unit_cost ?? '');
            row.innerHTML = `
                <select name="items[${idx}][product_id]" required class="vetco-input text-xs sm:col-span-4 po-product-select" onchange="onPurchaseProductChange(this)">${buildProductOptionsHtml(prodId)}</select>
                <input type="text" name="items[${idx}][batch_number]" value="${batch}" class="vetco-input text-xs sm:col-span-2" placeholder="Lote (ej. LOT-01)">
                <input type="date" name="items[${idx}][expiration_date]" value="${exp}" class="vetco-input text-xs sm:col-span-2" title="Fecha de caducidad del lote">
                <input type="number" step="any" min="0.001" name="items[${idx}][quantity]" value="${qty}" required class="vetco-input text-xs sm:col-span-2 po-qty" placeholder="Cant." oninput="recalcPurchaseSubtotal()">
                <div class="flex items-center gap-1 sm:col-span-2">
                    <input type="number" step="any" min="0" name="items[${idx}][unit_cost]" value="${cost}" required class="vetco-input text-xs po-cost" placeholder="Costo unit." oninput="recalcPurchaseSubtotal()">
                    <button type="button" onclick="removePurchaseRow(this)" class="vetco-btn vetco-btn-ghost text-xs px-2 min-h-[38px]" title="Quitar línea">✕</button>
                </div>`;
            document.getElementById('po-items-container').appendChild(row);
        }

        // Restaurar filas dinámicas si hubo error de validación en la orden de compra
        if (Array.isArray(poOldItems) && poOldItems.length > 0) {
            const container = document.getElementById('po-items-container');
            if (container) {
                container.innerHTML = '';
                poRowIndex = 0;
                poOldItems.forEach((item) => addPurchaseRow(item));
                setTimeout(() => recalcPurchaseSubtotal(), 0);
            }
        }

        // Restaurar filas dinámicas si el usuario recupera un borrador local de localStorage
        document.getElementById('po-receive-form')?.addEventListener('vetco:autosave-restore', (e) => {
            const data = e.detail?.data || {};
            const rowsByIdx = {};
            Object.entries(data).forEach(([k, v]) => {
                const m = k.match(/^items\[(\d+)\]\[(\w+)\]$/);
                if (!m) return;
                const idx = Number(m[1]);
                if (!rowsByIdx[idx]) rowsByIdx[idx] = {};
                rowsByIdx[idx][m[2]] = v;
            });
            const indices = Object.keys(rowsByIdx).map(Number).sort((a, b) => a - b);
            if (indices.length > 0) {
                const container = document.getElementById('po-items-container');
                if (container) {
                    container.innerHTML = '';
                    poRowIndex = 0;
                    indices.forEach((idx) => addPurchaseRow(rowsByIdx[idx]));
                    setTimeout(() => recalcPurchaseSubtotal(), 0);
                }
            }
        });

        function removePurchaseRow(btn) {
            const rows = document.querySelectorAll('#po-items-container .po-row');
            if (rows.length <= 1) return;
            btn.closest('.po-row')?.remove();
            recalcPurchaseSubtotal();
        }

        function onPurchaseProductChange(select) {
            const opt = select.options[select.selectedIndex];
            const cost = opt?.dataset?.cost;
            const costInput = select.closest('.po-row')?.querySelector('.po-cost');
            if (costInput && cost !== undefined && cost !== '' && Number(cost) > 0 && !costInput.value) {
                costInput.value = Number(cost).toFixed(2);
            }
            recalcPurchaseSubtotal();
        }

        function recalcPurchaseSubtotal() {
            let total = 0;
            document.querySelectorAll('#po-items-container .po-row').forEach((row) => {
                const qty = parseFloat(row.querySelector('.po-qty')?.value || '0') || 0;
                const cost = parseFloat(row.querySelector('.po-cost')?.value || '0') || 0;
                total += qty * cost;
            });
            document.getElementById('po-subtotal-preview').textContent = '$' + total.toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        async function submitQuickProduct(e) {
            e.preventDefault();
            const form = e.target;
            const errBox = document.getElementById('qp-error');
            const submitBtn = document.getElementById('qp-submit');
            errBox.classList.add('hidden');
            submitBtn.disabled = true;

            try {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const doFetch = typeof window.vetcoFetch === 'function' ? window.vetcoFetch : fetch;
                const res = await doFetch(@js(route('app.inventory.products.store')), {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: new FormData(form),
                });

                const isJson = (res.headers.get('content-type') || '').includes('application/json');
                const payload = isJson ? await res.json() : null;
                if (!res.ok) {
                    const firstErr = res.status === 419
                        ? 'Tu sesión expiró por inactividad. Recarga la página e intenta nuevamente.'
                        : (payload?.errors ? Object.values(payload.errors).flat()[0] : (payload?.message || 'No se pudo registrar el producto.'));
                    errBox.textContent = firstErr;
                    errBox.classList.remove('hidden');
                    return;
                }

                const newItem = {
                    id: payload.id,
                    label: `${payload.sku} — ${payload.name}`,
                    cost: Number(payload.cost_price || 0),
                };
                poProductOptions.push(newItem);
                poProductOptions.sort((a, b) => a.label.localeCompare(b.label));

                // Actualizar todos los selects existentes y seleccionar en la primera fila vacía
                let assigned = false;
                document.querySelectorAll('.po-product-select').forEach((sel) => {
                    const prev = sel.value;
                    sel.innerHTML = buildProductOptionsHtml(prev);
                    if (!assigned && !prev) {
                        sel.value = String(newItem.id);
                        onPurchaseProductChange(sel);
                        assigned = true;
                    }
                });

                form.reset();
                document.getElementById('modal-quick-product').close();
            } catch (_) {
                errBox.textContent = 'Error de conexión al guardar el producto.';
                errBox.classList.remove('hidden');
            } finally {
                submitBtn.disabled = false;
            }
        }
    </script>
@endsection
