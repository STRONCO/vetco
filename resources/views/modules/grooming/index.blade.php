@extends('layouts.app')

@section('title', 'Estética y Peluquería')
@section('page_title', 'Estética y Peluquería')

@section('content')
@php
    $statusTone = [
        'scheduled' => 'info',
        'checked_in' => 'primary',
        'in_progress' => 'warning',
        'ready_for_pickup' => 'success',
        'delivered' => 'neutral',
        'cancelled' => 'danger',
    ];
@endphp

<div class="space-y-6">
    <x-ui.page-header
        title="Estética y Peluquería"
        subtitle="Gestión de órdenes de baño y corte, seguimiento de estados, notas de piel/pelaje y fotos antes y después."
    >
        <x-slot:actions>
            @can('manageServices', \App\Modules\Grooming\Models\GroomingService::class)
                <a href="{{ route('app.grooming.services.index') }}" class="vetco-btn vetco-btn-outline text-xs">
                    Catálogo de Servicios
                </a>
            @endcan
            @can('manageOrders', \App\Modules\Grooming\Models\GroomingOrder::class)
                <button type="button" onclick="document.getElementById('modal-grooming-order').showModal()" class="vetco-btn vetco-btn-primary text-xs">
                    + Nueva Orden de Estética
                </button>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Tira compacta de estados rápidos y contadores -->
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-1.5" role="navigation" aria-label="Filtros rápidos de estética">
            <a
                href="{{ route('app.grooming.index', ['status' => 'active']) }}"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold border transition"
                style="{{ $status === 'active' && $search === '' && $date === '' ? 'background: var(--brand-primary-soft); border-color: var(--brand-primary); color: var(--brand-primary-light);' : 'background: var(--surface-card); border-color: var(--border-subtle); color: var(--text-secondary);' }}"
            >
                <span>Activas</span>
                <span class="px-1.5 py-0.5 rounded-full text-[11px] tabular-nums" style="background: var(--surface-subtle);">{{ $counts['scheduled'] + $counts['in_progress'] + $counts['ready'] }}</span>
            </a>

            <a
                href="{{ route('app.grooming.index', ['status' => 'scheduled']) }}"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold border transition"
                style="{{ $status === 'scheduled' ? 'background: var(--status-info-bg); border-color: var(--status-info); color: var(--status-info);' : 'background: var(--surface-card); border-color: var(--border-subtle); color: var(--text-secondary);' }}"
            >
                <span>Agendadas</span>
                <span class="px-1.5 py-0.5 rounded-full text-[11px] tabular-nums" style="background: var(--surface-subtle);">{{ $counts['scheduled'] }}</span>
            </a>

            <a
                href="{{ route('app.grooming.index', ['status' => 'in_progress']) }}"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold border transition"
                style="{{ $status === 'in_progress' ? 'background: var(--status-warn-bg); border-color: var(--status-warn); color: var(--status-warn);' : 'background: var(--surface-card); border-color: var(--border-subtle); color: var(--text-secondary);' }}"
            >
                <span>En Proceso</span>
                <span class="px-1.5 py-0.5 rounded-full text-[11px] tabular-nums" style="background: var(--surface-subtle);">{{ $counts['in_progress'] }}</span>
            </a>

            <a
                href="{{ route('app.grooming.index', ['status' => 'ready_for_pickup']) }}"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold border transition"
                style="{{ $status === 'ready_for_pickup' ? 'background: var(--status-ok-bg); border-color: var(--status-ok); color: var(--status-ok);' : 'background: var(--surface-card); border-color: var(--border-subtle); color: var(--text-secondary);' }}"
            >
                <span>Listas para Entrega</span>
                <span class="px-1.5 py-0.5 rounded-full text-[11px] tabular-nums" style="background: var(--surface-subtle);">{{ $counts['ready'] }}</span>
            </a>

            <a
                href="{{ route('app.grooming.index', ['status' => 'delivered', 'date' => today()->toDateString()]) }}"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold border transition"
                style="{{ $status === 'delivered' && $date === today()->toDateString() ? 'background: var(--brand-primary-soft); border-color: var(--brand-primary); color: var(--brand-primary-light);' : 'background: var(--surface-card); border-color: var(--border-subtle); color: var(--text-secondary);' }}"
            >
                <span>Entregadas Hoy</span>
                <span class="px-1.5 py-0.5 rounded-full text-[11px] tabular-nums" style="background: var(--surface-subtle);">{{ $counts['delivered_today'] }}</span>
            </a>
        </div>

        <span class="text-xs font-medium tabular-nums" style="color: var(--text-muted);">
            {{ $orders->total() }} {{ $orders->total() === 1 ? 'orden' : 'órdenes' }}
        </span>
    </div>

    <!-- Filtros -->
    <section class="vetco-card p-4 space-y-3">
        <form method="GET" action="{{ route('app.grooming.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
            <div class="lg:col-span-4">
                <label class="vetco-label text-[11px]">Buscar orden, paciente o propietario</label>
                <input type="text" name="q" value="{{ $search }}" class="vetco-input text-xs" placeholder="EST-2026..., Luna, Carlos...">
            </div>
            <div class="lg:col-span-3">
                <label class="vetco-label text-[11px]">Estado</label>
                <select name="status" class="vetco-input text-xs">
                    <option value="active" @selected($status === 'active')>Activas (en curso)</option>
                    <option value="all" @selected($status === 'all')>Todas las órdenes</option>
                    @foreach(\App\Modules\Grooming\Models\GroomingOrder::STATUSES as $stKey => $stLabel)
                        <option value="{{ $stKey }}" @selected($status === $stKey)>{{ $stLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-3">
                <label class="vetco-label text-[11px]">Fecha programada</label>
                <input type="date" name="date" value="{{ $date }}" class="vetco-input text-xs">
            </div>
            <div class="lg:col-span-2 flex items-center gap-2">
                <button type="submit" class="vetco-btn vetco-btn-primary text-xs flex-1">Filtrar</button>
                @if($search !== '' || $date !== '' || $status !== 'active')
                    <a href="{{ route('app.grooming.index') }}" class="vetco-btn vetco-btn-outline text-xs px-3" title="Limpiar filtros">↺</a>
                @endif
            </div>
        </form>
    </section>

    <!-- Tabla / Tarjetas de Órdenes -->
    <section class="vetco-card overflow-hidden">
        @if($orders->isEmpty())
            <div class="p-6">
                <x-ui.empty-state
                    title="No hay órdenes de estética en este filtro"
                    description="Crea una nueva orden seleccionando los servicios del catálogo."
                    icon="scissors"
                />
            </div>
        @else
            <div class="hidden lg:block overflow-x-auto">
                <table class="vetco-table">
                    <thead>
                        <tr>
                            <th>Orden / Fecha</th>
                            <th>Paciente / Propietario</th>
                            <th>Servicios</th>
                            <th>Estilista</th>
                            <th>Total Est.</th>
                            <th>Estado</th>
                            <th class="text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($orders as $order)
                            <tr>
                                <td class="whitespace-nowrap">
                                    <div class="text-xs font-extrabold" style="color: var(--brand-primary-light);">{{ $order->order_number }}</div>
                                    <div class="text-[11px]" style="color: var(--text-muted);">{{ $order->scheduled_at?->format('d/m/Y H:i') }}</div>
                                </td>
                                <td>
                                    <div class="text-sm font-bold">{{ $order->patient?->name }}</div>
                                    <div class="text-[11px]" style="color: var(--text-muted);">{{ $order->owner?->full_name }}</div>
                                </td>
                                <td class="max-w-xs">
                                    <div class="flex flex-wrap gap-1">
                                        @foreach($order->items as $item)
                                            <span class="text-[11px] px-2 py-0.5 rounded-md border" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                                                {{ $item->service_name }}
                                            </span>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="text-xs">{{ $order->groomer?->name ?? 'Sin asignar' }}</td>
                                <td class="text-xs font-extrabold tabular-nums">${{ number_format((float) $order->total_estimated, 2) }}</td>
                                <td>
                                    <x-ui.badge :tone="$statusTone[$order->status] ?? 'neutral'">
                                        {{ $order->statusLabel() }}
                                    </x-ui.badge>
                                </td>
                                <td class="text-right">
                                    <a href="{{ route('app.grooming.show', $order) }}" class="vetco-btn vetco-btn-primary text-xs py-1.5 px-3 min-h-[34px]">
                                        Atender
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Móvil / Tablet -->
            <div class="lg:hidden divide-y" style="border-color: var(--border-subtle);">
                @foreach($orders as $order)
                    <div class="p-4 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="text-[11px] font-bold" style="color: var(--brand-primary-light);">{{ $order->order_number }} · {{ $order->scheduled_at?->format('d/m H:i') }}</div>
                                <h3 class="text-sm font-extrabold">{{ $order->patient?->name }}</h3>
                                <p class="text-xs" style="color: var(--text-muted);">{{ $order->owner?->full_name }}</p>
                            </div>
                            <x-ui.badge :tone="$statusTone[$order->status] ?? 'neutral'">{{ $order->statusLabel() }}</x-ui.badge>
                        </div>
                        <div class="flex flex-wrap gap-1">
                            @foreach($order->items as $item)
                                <span class="text-[11px] px-2 py-0.5 rounded-md border" style="background: var(--surface-subtle); border-color: var(--border-subtle);">{{ $item->service_name }}</span>
                            @endforeach
                        </div>
                        <div class="flex items-center justify-between text-xs pt-1">
                            <span style="color: var(--text-muted);">{{ $order->groomer?->name ?? 'Sin estilista' }}</span>
                            <span class="font-extrabold tabular-nums">${{ number_format((float) $order->total_estimated, 2) }}</span>
                        </div>
                        <div class="flex gap-2">
                            <a href="{{ route('app.grooming.show', $order) }}" class="vetco-btn vetco-btn-primary flex-1 text-xs">
                                Abrir Orden
                            </a>
                            @can('billing.invoices.create')
                                <a href="{{ route('app.billing.pos.index', ['grooming_order_id' => $order->id]) }}" class="vetco-btn vetco-btn-outline text-xs px-3" title="Cobrar orden en Punto de Venta">
                                    Cobrar
                                </a>
                            @endcan
                        </div>
                    </div>
                @endforeach
            </div>

            @if($orders->hasPages())
                <div class="p-4 border-t" style="border-color: var(--border-subtle);">
                    {{ $orders->links() }}
                </div>
            @endif
        @endif
    </section>
</div>

<!-- MODAL: NUEVA ORDEN DE ESTÉTICA -->
@can('manageOrders', \App\Modules\Grooming\Models\GroomingOrder::class)
<dialog id="modal-grooming-order" class="vetco-dialog max-w-2xl w-[calc(100%-2rem)]">
    <form method="POST" action="{{ route('app.grooming.orders.store') }}" class="p-5 sm:p-6 space-y-4">
        @csrf
        <div class="flex items-center justify-between gap-2 pb-3 border-b" style="border-color: var(--border-subtle);">
            <div>
                <h3 class="text-base font-extrabold">Nueva Orden de Estética</h3>
                <p class="text-xs" style="color: var(--text-muted);">Selecciona uno o más servicios para calcular el total estimado automáticamente.</p>
            </div>
            <button type="button" onclick="document.getElementById('modal-grooming-order').close()" class="h-8 w-8 rounded-lg border text-xs" style="border-color: var(--border-subtle);">✕</button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            <div class="sm:col-span-2">
                <label for="grooming-patient-select-search" class="vetco-label">Paciente *</label>
                <x-ui.searchable-select
                    id="grooming-patient-select"
                    name="patient_id"
                    :remote-url="route('app.patients.search')"
                    :selected="$selectedPatientId"
                    :selected-label="$selectedPatientLabel"
                    placeholder="Escribe nombre del paciente, especie, raza o propietario..."
                    empty-text="No se encontraron pacientes con esa búsqueda."
                    :required="true"
                />
            </div>

            <div>
                <label class="vetco-label">Fecha y Hora Programada *</label>
                <input type="datetime-local" name="scheduled_at" required value="{{ now()->addHour()->format('Y-m-d\TH:i') }}" class="vetco-input">
            </div>

            <div>
                <label class="vetco-label">Estilista / Responsable</label>
                <select name="groomer_id" class="vetco-input">
                    <option value="">Por asignar</option>
                    @foreach($groomers as $g)
                        <option value="{{ $g->id }}">{{ $g->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2 space-y-2">
                <div class="flex items-center justify-between">
                    <label class="vetco-label mb-0">Servicios a realizar *</label>
                    <span class="text-xs font-extrabold tabular-nums" style="color: var(--brand-primary-light);">
                        Estimado: $<span id="grooming-live-total">0.00</span>
                    </span>
                </div>
                @if($services->isEmpty())
                    <p class="text-xs rounded-xl p-3 border" style="background: var(--status-warn-bg); border-color: var(--status-warn);">
                        No hay servicios activos en el catálogo. Crea servicios primero en "Catálogo de Servicios".
                    </p>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-48 overflow-y-auto pr-1">
                        @foreach($services as $srv)
                            <label class="flex items-center justify-between gap-2 rounded-xl border p-2.5 cursor-pointer transition hover:border-blue-400" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                                <span class="flex items-center gap-2 min-w-0">
                                    <input
                                        type="checkbox"
                                        name="service_ids[]"
                                        value="{{ $srv->id }}"
                                        data-grooming-price="{{ (float) $srv->price }}"
                                        class="rounded"
                                    >
                                    <span class="min-w-0">
                                        <span class="block text-xs font-bold truncate">{{ $srv->name }}</span>
                                        <span class="block text-[10.5px]" style="color: var(--text-muted);">{{ $srv->sizeLabel() }} · {{ $srv->estimated_duration_min }} min</span>
                                    </span>
                                </span>
                                <span class="text-xs font-extrabold tabular-nums shrink-0">${{ number_format((float) $srv->price, 2) }}</span>
                            </label>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="sm:col-span-2">
                <label class="vetco-label">Estado del Pelaje al Ingreso</label>
                <input type="text" name="coat_condition" maxlength="255" class="vetco-input" placeholder="Ej. Nudos moderados en orejas y patas, muda abundante...">
            </div>

            <div class="sm:col-span-2">
                <label class="vetco-label">Instrucciones de Corte / Estilo</label>
                <textarea name="style_instructions" rows="2" class="vetco-input" placeholder="Ej. Corte cachorro, dejar carita redonda, shampoo hipoalergénico..."></textarea>
            </div>

            <div class="sm:col-span-2">
                <x-ui.toggle name="is_shared_with_owner" label="Compartir resumen y fotos autorizadas con el propietario" />
            </div>
        </div>

        <div class="flex items-center justify-end gap-2 pt-3 border-t" style="border-color: var(--border-subtle);">
            <button type="button" onclick="document.getElementById('modal-grooming-order').close()" class="vetco-btn vetco-btn-outline text-xs">Cancelar</button>
            <button type="submit" class="vetco-btn vetco-btn-primary text-xs" data-loading-text="Creando orden..." @disabled($services->isEmpty())>Crear Orden</button>
        </div>
    </form>
</dialog>

<script>
    document.addEventListener('change', function (event) {
        if (!event.target.matches('[data-grooming-price]')) return;
        let sum = 0;
        document.querySelectorAll('[data-grooming-price]:checked').forEach(function (el) {
            sum += parseFloat(el.getAttribute('data-grooming-price') || '0');
        });
        const target = document.getElementById('grooming-live-total');
        if (target) target.textContent = sum.toFixed(2);
    });
</script>
@endcan
@endsection

