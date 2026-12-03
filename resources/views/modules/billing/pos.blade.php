@extends('layouts.app')

@section('title', 'Punto de Venta (POS)')
@section('page_title', 'Punto de Venta (POS)')

@section('content')
    <div id="pos-app" class="space-y-4">
        @if($activeSession === null)
            <div class="rounded-xl p-4 border flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3" style="background: var(--status-warn-bg); border-color: var(--status-warn);">
                <div class="text-sm">
                    <strong>No hay un turno de caja abierto en esta sucursal.</strong>
                    <span class="block text-xs" style="color: var(--text-secondary);">Puedes cobrar con tarjeta o transferencia, o abrir tu caja para recibir efectivo.</span>
                </div>
                <a href="{{ route('app.billing.cash.index') }}" class="vetco-btn vetco-btn-primary text-xs shrink-0">Abrir Caja Ahora</a>
            </div>
        @else
            <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl px-4 py-2.5 border text-xs" style="background: var(--surface-card); border-color: var(--border-subtle);">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="vetco-badge text-[11px]" style="background: var(--status-ok-bg); color: var(--status-ok);">Caja Abierta</span>
                    <span class="font-semibold">{{ $activeSession->cashRegister?->name ?? 'Caja' }}</span>
                    <span style="color: var(--text-muted);">· Turno #{{ $activeSession->id }} · {{ $activeSession->opener?->name }}</span>
                </div>
                <div class="hidden md:flex items-center gap-2 text-[11px]" style="color: var(--text-muted);">
                    <span><kbd class="px-1.5 py-0.5 rounded border font-mono text-[10px]" style="border-color: var(--border-strong); background: var(--surface-subtle);">F2</kbd> Buscar</span>
                    <span><kbd class="px-1.5 py-0.5 rounded border font-mono text-[10px]" style="border-color: var(--border-strong); background: var(--surface-subtle);">F4</kbd> Cliente</span>
                    <span><kbd class="px-1.5 py-0.5 rounded border font-mono text-[10px]" style="border-color: var(--border-strong); background: var(--surface-subtle);">F8</kbd> Ir a pago</span>
                </div>
            </div>
        @endif

        @if(! empty($prefillLabel))
            <div class="rounded-xl px-4 py-2.5 border text-xs flex items-center justify-between gap-2" style="background: var(--brand-primary-soft); border-color: var(--brand-primary); color: var(--brand-primary-light);">
                <span><strong>Precargado en POS:</strong> {{ $prefillLabel }}. Revisa los conceptos y completa el cobro.</span>
                <a href="{{ route('app.billing.pos.index') }}" class="underline font-semibold shrink-0">Limpiar precarga</a>
            </div>
        @endif

        <div id="pos-inline-alert" class="hidden rounded-xl px-4 py-2.5 border text-xs font-semibold" style="background: var(--status-warn-bg); border-color: var(--status-warn); color: var(--status-warn);"></div>
        <div id="pos-inline-success" class="hidden rounded-xl px-4 py-3 border text-xs font-semibold flex items-center justify-between gap-3" style="background: var(--status-ok-bg); border-color: var(--status-ok); color: var(--status-ok);"></div>

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
            <!-- COLUMNA PRINCIPAL (IZQUIERDA · 7 cols): TICKET / VENTA ACTUAL Y COBRO -->
            <section class="xl:col-span-7 vetco-card p-5 space-y-4">
                <form id="pos-form" method="POST" action="{{ route('app.billing.pos.checkout') }}" class="space-y-4" novalidate>
                    @csrf
                    <input type="hidden" name="appointment_id" id="pos-appointment-id" value="{{ $oldState['appointment_id'] ?? '' }}">

                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b" style="border-color: var(--border-subtle);">
                        <div class="flex items-center gap-2 min-w-0">
                            <h2 class="text-lg font-extrabold tracking-tight truncate">Ticket / Venta Actual</h2>
                            <span id="pos-cart-count-badge" class="vetco-badge text-[11px] tabular-nums" style="background: var(--brand-primary-soft); color: var(--brand-primary-light);">0 artículos</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                            <!-- Ventas en espera (Pausar / Retomar) -->
                            <div id="pos-parked-wrap" class="relative">
                                <button type="button" id="pos-parked-toggle" class="vetco-btn vetco-btn-outline text-[11px] py-1 px-2.5 min-h-[32px] hidden">
                                    En espera (<span id="pos-parked-count" class="tabular-nums">0</span>)
                                </button>
                                <div id="pos-parked-popover" class="hidden absolute right-0 z-40 mt-1.5 w-72 vetco-popover p-2 space-y-1.5">
                                    <div class="px-2 py-1 text-[11px] font-bold uppercase tracking-wider" style="color: var(--text-muted);">Tickets en espera</div>
                                    <div id="pos-parked-list" class="space-y-1 max-h-60 overflow-y-auto"></div>
                                </div>
                            </div>
                            <button type="button" id="pos-park-btn" class="hidden vetco-btn vetco-btn-ghost text-[11px] py-1 px-2 min-h-[32px]" title="Guardar este carrito en espera para atender otro cliente">Pausar</button>
                            <button type="button" id="pos-cart-clear-btn" class="hidden text-xs font-semibold hover:underline cursor-pointer px-1" style="color: var(--status-danger);">Vaciar</button>
                            <select name="document_type" id="pos-document-type" class="vetco-input text-xs min-h-[34px] py-1 px-2.5 w-auto">
                                <option value="ticket" @selected($oldState['document_type'] === 'ticket')>Ticket de Venta</option>
                                <option value="invoice" @selected($oldState['document_type'] === 'invoice')>Factura (CFDI)</option>
                            </select>
                        </div>
                    </div>

                    <!-- Campos CFDI (solo visibles si elige Factura) -->
                    <div id="pos-cfdi-fields" class="hidden grid grid-cols-1 sm:grid-cols-2 gap-2.5 rounded-xl p-3 border" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--text-muted);">Uso CFDI</label>
                            <select name="cfdi_use" class="vetco-input text-xs min-h-[36px] py-1.5">
                                <option value="">Seleccionar...</option>
                                <option value="G03" @selected($oldState['cfdi_use'] === 'G03')>G03 - Gastos en general</option>
                                <option value="S01" @selected($oldState['cfdi_use'] === 'S01')>S01 - Sin efectos fiscales</option>
                                <option value="D01" @selected($oldState['cfdi_use'] === 'D01')>D01 - Honorarios médicos</option>
                                <option value="CP01" @selected($oldState['cfdi_use'] === 'CP01')>CP01 - Pagos</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--text-muted);">Forma de Pago SAT</label>
                            <select name="payment_form_code" class="vetco-input text-xs min-h-[36px] py-1.5">
                                <option value="">Seleccionar...</option>
                                <option value="01" @selected($oldState['payment_form_code'] === '01')>01 - Efectivo</option>
                                <option value="28" @selected($oldState['payment_form_code'] === '28')>28 - Tarjeta de débito</option>
                                <option value="04" @selected($oldState['payment_form_code'] === '04')>04 - Tarjeta de crédito</option>
                                <option value="03" @selected($oldState['payment_form_code'] === '03')>03 - Transferencia</option>
                                <option value="99" @selected($oldState['payment_form_code'] === '99')>99 - Por definir</option>
                            </select>
                        </div>
                    </div>

                    <!-- Propietario (búsqueda remota + alta rápida) y Paciente dependiente -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div id="pos-owner-picker" class="relative">
                            <div class="flex items-center justify-between mb-1">
                                <label for="pos-owner-search" class="block text-[11px] font-semibold" style="color: var(--text-muted);">Propietario / Cliente</label>
                                <button type="button" id="pos-quick-owner-open" class="text-[11px] font-semibold hover:underline cursor-pointer" style="color: var(--brand-primary-light);">+ Nuevo cliente</button>
                            </div>
                            <input type="hidden" name="owner_id" id="pos-owner-id" value="{{ $oldState['owner_id'] ?? '' }}">
                            <div class="relative">
                                <input
                                    type="text"
                                    id="pos-owner-search"
                                    class="vetco-input text-xs min-h-[38px] py-1.5 pr-8"
                                    placeholder="Público en General (F4 para buscar...)"
                                    autocomplete="off"
                                >
                                <button
                                    type="button"
                                    id="pos-owner-clear"
                                    class="hidden absolute right-2 top-1/2 -translate-y-1/2 h-5 w-5 rounded inline-flex items-center justify-center text-[11px] hover:bg-blue-500/15 cursor-pointer"
                                    style="color: var(--text-muted);"
                                    title="Volver a Público en General"
                                >✕</button>
                            </div>
                            <div id="pos-owner-list" class="hidden absolute z-40 mt-1 w-full max-h-52 overflow-y-auto vetco-popover p-1.5 space-y-0.5"></div>
                        </div>
                        <div>
                            <label for="pos-patient-id" class="block text-[11px] font-semibold mb-1" style="color: var(--text-muted);">Paciente (opcional)</label>
                            <select name="patient_id" id="pos-patient-id" class="vetco-input text-xs min-h-[38px] py-1.5" disabled>
                                <option value="">Selecciona un propietario primero</option>
                            </select>
                        </div>
                    </div>

                    <!-- Barra de acciones rápidas del carrito: Concepto libre y Notas -->
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <button type="button" id="pos-custom-toggle" class="vetco-btn vetco-btn-outline text-[11px] py-1 px-2.5 min-h-[30px]">+ Concepto libre</button>
                            <button type="button" id="pos-notes-toggle" class="vetco-btn vetco-btn-ghost text-[11px] py-1 px-2.5 min-h-[30px]">
                                {{ ! empty($oldState['notes']) ? 'Editar nota' : '+ Nota del ticket' }}
                            </button>
                        </div>
                    </div>

                    <!-- Panel Concepto Libre -->
                    <div id="pos-custom-panel" class="hidden rounded-xl p-3 border space-y-2.5" style="background: var(--surface-subtle); border-color: var(--border-strong);">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold">Agregar concepto / cargo manual</span>
                            <button type="button" id="pos-custom-close" class="text-xs cursor-pointer" style="color: var(--text-muted);">✕</button>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2">
                            <div class="sm:col-span-5">
                                <input type="text" id="pos-custom-desc" maxlength="255" placeholder="Ej. Curación especial, hospedaje..." class="vetco-input text-xs min-h-[36px] py-1.5">
                            </div>
                            <div class="sm:col-span-3">
                                <input type="text" inputmode="decimal" data-strict-numeric data-decimals="2" id="pos-custom-price" placeholder="Precio base ($)" class="vetco-input text-xs min-h-[36px] py-1.5 tabular-nums">
                            </div>
                            <div class="sm:col-span-2">
                                <select id="pos-custom-tax" class="vetco-input text-xs min-h-[36px] py-1.5">
                                    <option value="16">IVA 16%</option>
                                    <option value="0">IVA 0%</option>
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <button type="button" id="pos-custom-add-btn" class="vetco-btn vetco-btn-primary w-full text-xs min-h-[36px] py-1.5">Agregar</button>
                            </div>
                        </div>
                    </div>

                    <!-- Campo Notas del ticket -->
                    <div id="pos-notes-wrap" class="{{ ! empty($oldState['notes']) ? '' : 'hidden' }}">
                        <label for="pos-notes" class="block text-[11px] font-semibold mb-1" style="color: var(--text-muted);">Notas internas / observaciones del ticket</label>
                        <input
                            type="text"
                            name="notes"
                            id="pos-notes"
                            value="{{ $oldState['notes'] ?? '' }}"
                            maxlength="1000"
                            class="vetco-input text-xs min-h-[36px] py-1.5"
                            placeholder="Ej. Indicaciones de entrega, referencia de consulta..."
                        >
                    </div>

                    <!-- Partidas del Ticket -->
                    <div id="pos-cart-items" class="space-y-2.5 max-h-[340px] overflow-y-auto pr-0.5"></div>
                    <p id="pos-cart-empty" class="text-xs text-center py-8 px-4 rounded-xl border border-dashed" style="border-color: var(--border-strong); color: var(--text-muted);">
                        Selecciona un producto del catálogo derecho, agrega un concepto libre o escanea un código de barras.
                    </p>

                    <!-- Modalidad: Contado por defecto + opción de Abono -->
                    <div class="space-y-2">
                        <x-ui.toggle
                            id="pos-allow-partial"
                            name="allow_partial"
                            :checked="$oldState['allow_partial']"
                            :send-unchecked="true"
                            label="Permitir abono / dejar saldo pendiente"
                            hint="Actívalo para cobrar solo un anticipo hoy y dejar el resto pendiente."
                        />
                        <div id="pos-partial-banner" class="hidden rounded-xl px-3.5 py-2.5 border text-xs" style="background: var(--status-warn-bg); border-color: var(--status-warn); color: var(--status-warn);">
                            <strong>Modo Abono activo:</strong> indica cuánto abona hoy el cliente (puede ser $0 o parcial). El saldo restante quedará pendiente en su cuenta.
                        </div>
                    </div>

                    <!-- Formas de Pago dinámicas -->
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold uppercase tracking-wider" style="color: var(--brand-primary-light);">Formas de Pago</span>
                            <button type="button" id="pos-add-payment-btn" class="text-xs font-semibold underline cursor-pointer" style="color: var(--brand-primary-light);">+ Agregar otra forma</button>
                        </div>

                        <div id="pos-payments-list" class="space-y-2.5"></div>

                        <div id="pos-payment-summary" class="hidden rounded-xl px-3.5 py-2.5 border text-xs"></div>
                    </div>

                    <!-- Resumen financiero y botón de cobro (sticky en pantallas con scroll) -->
                    <div class="sticky bottom-2 z-20 rounded-2xl p-4 border space-y-3 shadow-sm" style="background: var(--surface-card); border-color: var(--border-strong);">
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 text-xs">
                            <div class="flex sm:flex-col justify-between">
                                <span style="color: var(--text-muted);">Subtotal</span>
                                <span id="pos-subtotal" class="tabular-nums font-bold text-sm">$0.00</span>
                            </div>
                            <div id="pos-discount-row" class="hidden flex sm:flex-col justify-between" style="color: var(--status-ok);">
                                <span>Descuentos</span>
                                <span id="pos-discount-total" class="tabular-nums font-bold text-sm">-$0.00</span>
                            </div>
                            <div class="flex sm:flex-col justify-between">
                                <span style="color: var(--text-muted);">IVA</span>
                                <span id="pos-tax" class="tabular-nums font-bold text-sm">$0.00</span>
                            </div>
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-2.5 border-t" style="border-color: var(--border-subtle);">
                            <div>
                                <div class="text-[11px] font-bold uppercase tracking-wider" style="color: var(--text-secondary);">Total a Cobrar</div>
                                <div id="pos-total" class="text-2xl font-extrabold tabular-nums leading-tight" style="color: var(--brand-primary-light);">$0.00</div>
                            </div>

                            <button type="submit" id="pos-submit-btn" disabled data-no-spinner class="vetco-btn vetco-btn-primary sm:min-w-[240px] min-h-[44px]">
                                Cobrar y Emitir Comprobante
                            </button>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t text-xs" style="border-color: var(--border-subtle);">
                            <x-ui.toggle
                                name="is_shared_with_owner"
                                :checked="$oldState['is_shared_with_owner']"
                                :send-unchecked="true"
                                label="Visible en Portal"
                            />
                            <label class="inline-flex items-center gap-2 cursor-pointer select-none" style="color: var(--text-secondary);">
                                <input type="checkbox" id="pos-auto-print" class="rounded border-gray-400">
                                <span>Abrir impresión al cobrar</span>
                            </label>
                        </div>
                    </div>
                </form>
            </section>

            <!-- COLUMNA SECUNDARIA (DERECHA · 5 cols): BUSCADOR + CATEGORÍAS EN PILLS + CATÁLOGO -->
            <section class="xl:col-span-5 vetco-card p-4 sm:p-5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-sm font-extrabold uppercase tracking-wider" style="color: var(--text-secondary);">Catálogo Rápido</h3>
                    <span class="text-[11px]" style="color: var(--text-muted);">Enter = agregar por código</span>
                </div>

                <div class="relative">
                    <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2" style="color: var(--text-muted);">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    </span>
                    <input
                        type="text"
                        id="pos-search"
                        class="vetco-input pl-9 pr-9 text-xs"
                        placeholder="Buscar producto, servicio, SKU o código (F2)..."
                        autocomplete="off"
                    >
                    <button
                        type="button"
                        id="pos-search-clear"
                        class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 h-6 w-6 rounded-md inline-flex items-center justify-center text-xs hover:bg-blue-500/15 cursor-pointer"
                        style="color: var(--text-muted);"
                        aria-label="Limpiar búsqueda"
                    >✕</button>
                </div>

                <!-- Pills de categoría rápidas -->
                <div id="pos-type-pills" class="flex flex-wrap gap-1.5">
                    <button type="button" data-type-pill="" class="px-2.5 py-1 rounded-full text-[11px] font-semibold border transition cursor-pointer" style="background: var(--brand-primary); border-color: var(--brand-primary); color: #fff;">
                        Todos
                    </button>
                    @foreach($productTypes as $tk => $tl)
                        <button type="button" data-type-pill="{{ $tk }}" class="px-2.5 py-1 rounded-full text-[11px] font-semibold border transition cursor-pointer" style="background: var(--surface-subtle); border-color: var(--border-subtle); color: var(--text-secondary);">
                            {{ $tl }}
                        </button>
                    @endforeach
                </div>

                <div class="text-[11px]" style="color: var(--text-muted);">
                    <span id="pos-catalog-meta">Cargando productos principales...</span>
                </div>

                <div id="pos-catalog" class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-[620px] overflow-y-auto pr-1"></div>

                <div id="pos-catalog-empty" class="hidden rounded-xl border border-dashed py-8 px-4 text-center space-y-2" style="border-color: var(--border-strong);">
                    <p class="text-sm font-semibold">Sin coincidencias en el catálogo</p>
                    <p class="text-xs" style="color: var(--text-muted);">Verifica el nombre, SKU, código de barras o cambia el filtro de tipo.</p>
                    <button type="button" id="pos-catalog-reset" class="vetco-btn vetco-btn-outline text-xs py-1.5 px-3 min-h-[34px]">Ver principales</button>
                </div>
            </section>
        </div>

        <!-- COMPROBANTE EMITIDO EN LA MISMA VISTA (SIN CAMBIAR DE PESTAÑA) -->
        <section id="pos-emitted-section" class="hidden vetco-card p-5 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3 border-b" style="border-color: var(--border-subtle);">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider" style="color: var(--text-muted);">Comprobante emitido</span>
                        <span id="pos-emitted-number" class="font-mono text-base font-extrabold" style="color: var(--brand-primary-light);"></span>
                        <span id="pos-emitted-status" class="vetco-badge text-[11px]"></span>
                    </div>
                    <p id="pos-emitted-meta" class="text-xs" style="color: var(--text-secondary);"></p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a id="pos-emitted-print-btn" href="#" target="_blank" class="vetco-btn vetco-btn-primary text-xs">Imprimir Ticket</a>
                    <a id="pos-emitted-whatsapp-btn" href="#" target="_blank" rel="noopener" class="hidden vetco-btn vetco-btn-outline text-xs">Enviar WhatsApp</a>
                    <a id="pos-emitted-show-btn" href="#" class="vetco-btn vetco-btn-outline text-xs">Ver Detalle / Abonos</a>
                    <button type="button" id="pos-emitted-hide-btn" class="vetco-btn vetco-btn-ghost text-xs px-2.5" title="Ocultar comprobante">✕</button>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                <div class="lg:col-span-8 overflow-x-auto">
                    <table class="vetco-table text-xs">
                        <thead>
                            <tr>
                                <th>Concepto</th>
                                <th class="text-right">Cant.</th>
                                <th class="text-right">P. Unit.</th>
                                <th class="text-right">Desc.</th>
                                <th class="text-right">IVA</th>
                                <th class="text-right">Importe</th>
                            </tr>
                        </thead>
                        <tbody id="pos-emitted-items"></tbody>
                    </table>
                </div>

                <div class="lg:col-span-4 space-y-3">
                    <div id="pos-emitted-totals" class="rounded-xl p-3.5 border space-y-1.5 text-xs" style="background: var(--surface-subtle); border-color: var(--border-subtle);"></div>
                    <div class="space-y-1.5">
                        <div class="text-[11px] font-bold uppercase tracking-wider" style="color: var(--text-muted);">Pagos registrados</div>
                        <div id="pos-emitted-payments" class="space-y-1.5 text-xs"></div>
                    </div>
                </div>
            </div>
        </section>

        <!-- MODAL ALTA RÁPIDA DE PROPIETARIO -->
        <div id="pos-quick-owner-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4" style="background: rgba(15, 23, 42, 0.55);">
            <div class="vetco-card w-full max-w-md p-5 space-y-4 shadow-2xl">
                <div class="flex items-center justify-between pb-2 border-b" style="border-color: var(--border-subtle);">
                    <h3 class="text-base font-bold">Nuevo Propietario / Cliente</h3>
                    <button type="button" id="pos-quick-owner-close" class="h-7 w-7 rounded-lg inline-flex items-center justify-center text-xs hover:bg-blue-500/15 cursor-pointer" style="color: var(--text-muted);">✕</button>
                </div>
                <div id="pos-quick-owner-error" class="hidden rounded-lg px-3 py-2 text-xs font-semibold border" style="background: var(--status-danger-bg); border-color: var(--status-danger); color: var(--status-danger);"></div>
                <form id="pos-quick-owner-form" class="space-y-3">
                    <div>
                        <label for="pos-qo-name" class="block text-xs font-semibold mb-1">Nombre completo *</label>
                        <input type="text" id="pos-qo-name" required minlength="3" maxlength="160" class="vetco-input text-xs" placeholder="Ej. María López Hernández">
                    </div>
                    <div>
                        <label for="pos-qo-phone" class="block text-xs font-semibold mb-1">Teléfono / WhatsApp *</label>
                        <input type="text" id="pos-qo-phone" required minlength="7" maxlength="40" class="vetco-input text-xs" placeholder="Ej. 5512345678">
                    </div>
                    <div>
                        <label for="pos-qo-email" class="block text-xs font-semibold mb-1">Correo electrónico (opcional)</label>
                        <input type="email" id="pos-qo-email" maxlength="160" class="vetco-input text-xs" placeholder="cliente@correo.com">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" id="pos-quick-owner-cancel" class="vetco-btn vetco-btn-outline text-xs">Cancelar</button>
                        <button type="submit" id="pos-quick-owner-submit" class="vetco-btn vetco-btn-primary text-xs">Guardar y Seleccionar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script type="application/json" id="pos-bootstrap-data">@json($posBootstrap)</script>
@endsection
