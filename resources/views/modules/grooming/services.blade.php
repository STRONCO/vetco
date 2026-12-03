@extends('layouts.app')

@section('title', 'Catálogo de Servicios de Estética')
@section('page_title', 'Servicios de Estética')

@section('content')
<div class="space-y-6">
    <x-ui.page-header
        title="Catálogo de Servicios de Estética"
        subtitle="Configura paquetes de baño, corte, deslanado y spa según el tamaño de la mascota."
    />

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        <!-- Crear nuevo servicio -->
        <form method="POST" action="{{ route('app.grooming.services.store') }}" class="xl:col-span-4 vetco-card p-5 space-y-3.5">
            @csrf
            <div>
                <h2 class="text-sm font-extrabold">Nuevo Servicio</h2>
                <p class="text-xs" style="color: var(--text-muted);">Aparecerá al instante al crear órdenes de estética.</p>
            </div>

            <div>
                <label class="vetco-label">Nombre del Servicio *</label>
                <input type="text" name="name" required maxlength="150" class="vetco-input" placeholder="Ej. Baño Completo + Corte de Uñas">
            </div>

            <div>
                <label class="vetco-label">Tamaño de Mascota *</label>
                <select name="pet_size" required class="vetco-input">
                    @foreach(\App\Modules\Grooming\Models\GroomingService::SIZES as $sKey => $sLabel)
                        <option value="{{ $sKey }}">{{ $sLabel }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="vetco-label">Duración (min) *</label>
                    <input type="number" name="estimated_duration_min" min="10" max="480" value="60" required class="vetco-input">
                </div>
                <div>
                    <label class="vetco-label">Precio (MXN) *</label>
                    <input type="number" name="price" step="any" min="0" value="350.00" required class="vetco-input">
                </div>
            </div>

            <x-ui.toggle name="is_active" :checked="true" label="Servicio activo" />

            <button type="submit" class="vetco-btn vetco-btn-primary w-full text-xs" data-loading-text="Guardando...">
                + Agregar Servicio
            </button>
        </form>

        <!-- Listado editable -->
        <section class="xl:col-span-8 vetco-card overflow-hidden">
            <div class="p-4 sm:p-5 border-b flex items-center justify-between" style="border-color: var(--border-subtle);">
                <h2 class="text-sm font-extrabold">Servicios Registrados ({{ $services->count() }})</h2>
            </div>

            @if($services->isEmpty())
                <div class="p-6">
                    <x-ui.empty-state title="Sin servicios configurados" description="Agrega tu primer servicio de estética usando el formulario." icon="scissors" />
                </div>
            @else
                <div class="divide-y" style="border-color: var(--border-subtle);">
                    @foreach($services as $srv)
                        <form method="POST" action="{{ route('app.grooming.services.update', $srv) }}" class="p-4 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                            @csrf
                            @method('PUT')
                            <div class="sm:col-span-4">
                                <label class="vetco-label text-[11px]">Nombre</label>
                                <input type="text" name="name" value="{{ $srv->name }}" required maxlength="150" class="vetco-input text-xs">
                            </div>
                            <div class="sm:col-span-3">
                                <label class="vetco-label text-[11px]">Tamaño</label>
                                <select name="pet_size" class="vetco-input text-xs">
                                    @foreach(\App\Modules\Grooming\Models\GroomingService::SIZES as $sKey => $sLabel)
                                        <option value="{{ $sKey }}" @selected($srv->pet_size === $sKey)>{{ $sLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="vetco-label text-[11px]">Minutos</label>
                                <input type="number" name="estimated_duration_min" value="{{ $srv->estimated_duration_min }}" min="10" max="480" required class="vetco-input text-xs">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="vetco-label text-[11px]">Precio</label>
                                <input type="number" name="price" step="any" min="0" value="{{ number_format((float) $srv->price, 2, '.', '') }}" required class="vetco-input text-xs">
                            </div>
                            <div class="sm:col-span-1 flex items-center justify-end">
                                <input type="hidden" name="is_active" value="{{ $srv->is_active ? '1' : '0' }}">
                                <button type="submit" class="vetco-btn vetco-btn-outline text-xs px-3 min-h-[38px]" title="Guardar cambios">
                                    ✓
                                </button>
                            </div>
                        </form>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</div>
@endsection

