@extends('layouts.app')

@section('title', 'Orden de Estética '.$order->order_number)
@section('page_title', 'Estética · '.$order->order_number)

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
    $beforePhotos = $order->attachments->where('category', 'grooming_before');
    $afterPhotos = $order->attachments->where('category', 'grooming_after');
    $pipelineSteps = [
        'scheduled' => '1. Agendada',
        'checked_in' => '2. Recibida',
        'in_progress' => '3. En Proceso',
        'ready_for_pickup' => '4. Lista',
        'delivered' => '5. Entregada',
    ];
    $stepKeys = array_keys($pipelineSteps);
    $currentIdx = array_search($order->status, $stepKeys, true);
@endphp

<div class="space-y-6">
    <x-ui.page-header
        :title="$order->patient?->name.' — '.$order->order_number"
        :subtitle="'Propietario: '.$order->owner?->full_name.' · Programada: '.$order->scheduled_at?->format('d/m/Y H:i')"
    >
        <x-slot:actions>
            @can('billing.invoices.create')
                <a href="{{ route('app.billing.pos.index', ['grooming_order_id' => $order->id]) }}" class="vetco-btn vetco-btn-primary text-xs">
                    Cobrar en POS
                </a>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Pipeline visual de progreso -->
    <section class="vetco-card p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <x-ui.badge :tone="$statusTone[$order->status] ?? 'neutral'">{{ $order->statusLabel() }}</x-ui.badge>
                <span class="text-xs font-extrabold tabular-nums" style="color: var(--brand-primary-light);">
                    Total estimado: ${{ number_format((float) $order->total_estimated, 2) }} MXN
                </span>
            </div>
            <div class="text-xs" style="color: var(--text-muted);">
                Estilista: <strong style="color: var(--text-primary);">{{ $order->groomer?->name ?? 'Sin asignar' }}</strong>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
            @foreach($pipelineSteps as $stepKey => $stepLabel)
                @php
                    $idx = array_search($stepKey, $stepKeys, true);
                    $done = $currentIdx !== false && $idx <= $currentIdx;
                @endphp
                <div
                    class="rounded-xl border px-3 py-2 text-center text-xs font-bold transition"
                    style="{{ $done
                        ? 'background: var(--brand-primary-soft); border-color: var(--brand-primary); color: var(--brand-primary-light);'
                        : 'background: var(--surface-subtle); border-color: var(--border-subtle); color: var(--text-muted);' }}"
                >
                    {{ $stepLabel }}
                </div>
            @endforeach
        </div>

        @if($order->skin_findings)
            <div class="rounded-xl border p-3.5" style="background: var(--status-warn-bg); border-color: var(--status-warn);">
                <p class="text-[11px] font-bold uppercase tracking-wider" style="color: var(--status-warn);">Hallazgos en Piel / Oídos / Parásitos</p>
                <p class="text-xs mt-1 whitespace-pre-line">{{ $order->skin_findings }}</p>
            </div>
        @endif
    </section>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        <!-- COLUMNA IZQUIERDA (7 cols): SERVICIOS + ACTUALIZACIÓN DE ORDEN -->
        <div class="xl:col-span-7 space-y-5">
            <!-- Desglose de Servicios -->
            <section class="vetco-card overflow-hidden">
                <div class="p-4 sm:p-5 border-b flex items-center justify-between" style="border-color: var(--border-subtle);">
                    <h2 class="text-sm font-extrabold">Servicios Contratados</h2>
                    <span class="text-xs font-extrabold tabular-nums">${{ number_format((float) $order->total_estimated, 2) }}</span>
                </div>
                <table class="vetco-table">
                    <thead>
                        <tr>
                            <th>Servicio</th>
                            <th class="text-right">Precio</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($order->items as $item)
                            <tr>
                                <td class="text-sm font-semibold">{{ $item->service_name }}</td>
                                <td class="text-right text-sm font-bold tabular-nums">${{ number_format((float) $item->price, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>

            <!-- Formulario de Seguimiento, Estado y Hallazgos -->
            @can('manageOrders', $order)
                <form method="POST" action="{{ route('app.grooming.update', $order) }}" class="vetco-card p-5 space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <h2 class="text-sm font-extrabold">Actualizar Estado y Notas de Estética</h2>
                        <p class="text-xs" style="color: var(--text-muted);">Registra hallazgos dermatológicos para alertar al médico veterinario o al propietario.</p>
                    </div>

                    <div>
                        <label class="vetco-label">Estado de la Orden *</label>
                        <select name="status" required class="vetco-input">
                            @foreach(\App\Modules\Grooming\Models\GroomingOrder::STATUSES as $stKey => $stLabel)
                                <option value="{{ $stKey }}" @selected($order->status === $stKey)>{{ $stLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="vetco-label">Condición del Pelaje</label>
                        <input type="text" name="coat_condition" value="{{ old('coat_condition', $order->coat_condition) }}" maxlength="255" class="vetco-input" placeholder="Ej. Pelaje enredado en zona lumbar, limpio sin nudos...">
                    </div>

                    <div>
                        <label class="vetco-label">Hallazgos en Piel, Oídos o Uñas (alerta clínica)</label>
                        <textarea name="skin_findings" rows="3" class="vetco-input" placeholder="Ej. Enrojecimiento interdigital, otitis leve en oído derecho, presencia de pulgas...">{{ old('skin_findings', $order->skin_findings) }}</textarea>
                    </div>

                    <div>
                        <label class="vetco-label">Instrucciones de Corte / Estilo</label>
                        <textarea name="style_instructions" rows="2" class="vetco-input">{{ old('style_instructions', $order->style_instructions) }}</textarea>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                        <x-ui.toggle
                            name="is_shared_with_owner"
                            :checked="$order->is_shared_with_owner"
                            label="Visible para el propietario"
                        />
                        <button type="submit" class="vetco-btn vetco-btn-primary text-xs" data-loading-text="Actualizando...">
                            Guardar Cambios
                        </button>
                    </div>
                </form>
            @endcan
        </div>

        <!-- COLUMNA DERECHA (5 cols): FOTOS ANTES / DESPUÉS (ALMACENAMIENTO PRIVADO) -->
        <div class="xl:col-span-5 space-y-5">
            @can('manageOrders', $order)
                <form method="POST" action="{{ route('app.grooming.photos.store', $order) }}" enctype="multipart/form-data" class="vetco-card p-5 space-y-3.5">
                    @csrf
                    <div>
                        <h2 class="text-sm font-extrabold">Subir Fotografía Antes / Después</h2>
                        <p class="text-xs" style="color: var(--text-muted);">Almacenadas de forma privada; protegidas por políticas de clínica y propietario.</p>
                    </div>

                    <div>
                        <label class="vetco-label">Momento *</label>
                        <select name="category" required class="vetco-input text-xs">
                            <option value="grooming_before">Antes del servicio</option>
                            <option value="grooming_after">Después del servicio</option>
                        </select>
                    </div>

                    <div>
                        <label class="vetco-label">Título breve (opcional)</label>
                        <input type="text" name="title" maxlength="120" class="vetco-input text-xs" placeholder="Ej. Resultado corte cachorro">
                    </div>

                    <div>
                        <label class="vetco-label">Imagen (JPG, PNG, WEBP máx. 8MB) *</label>
                        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required class="vetco-input text-xs">
                    </div>

                    <x-ui.toggle name="is_shared_with_owner" :checked="true" label="Permitir ver al propietario" />

                    <button type="submit" class="vetco-btn vetco-btn-primary w-full text-xs" data-loading-text="Subiendo foto...">
                        Subir Fotografía
                    </button>
                </form>
            @endcan

            <!-- Galería Antes / Después -->
            <section class="vetco-card p-5 space-y-4">
                <h2 class="text-sm font-extrabold">Evidencia Fotográfica ({{ $order->attachments->count() }})</h2>

                @if($order->attachments->isEmpty())
                    <p class="text-xs text-center py-4" style="color: var(--text-muted);">Aún no hay fotos registradas para esta orden.</p>
                @else
                    @foreach([
                        'Antes del Servicio' => $beforePhotos,
                        'Después del Servicio' => $afterPhotos,
                    ] as $galleryTitle => $photos)
                        @if($photos->isNotEmpty())
                            <div class="space-y-2">
                                <p class="text-[11px] font-bold uppercase tracking-wider" style="color: var(--text-muted);">{{ $galleryTitle }}</p>
                                <div class="grid grid-cols-2 gap-2.5">
                                    @foreach($photos as $att)
                                        <a
                                            href="{{ route('attachments.show', $att->uuid) }}"
                                            target="_blank"
                                            class="group block rounded-xl overflow-hidden border"
                                            style="background: var(--surface-subtle); border-color: var(--border-subtle);"
                                        >
                                            <img
                                                src="{{ route('attachments.show', $att->uuid) }}"
                                                alt="{{ $att->title }}"
                                                class="w-full h-32 object-cover group-hover:scale-105 transition duration-200"
                                                loading="lazy"
                                            >
                                            <div class="p-2 flex items-center justify-between gap-1">
                                                <span class="text-[11px] font-semibold truncate">{{ $att->title }}</span>
                                                @if($att->is_shared_with_owner)
                                                    <x-ui.badge tone="primary" class="text-[9px] py-0 px-1.5">Portal</x-ui.badge>
                                                @endif
                                            </div>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endforeach
                @endif
            </section>
        </div>
    </div>
</div>
@endsection

