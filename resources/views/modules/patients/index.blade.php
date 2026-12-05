@extends('layouts.app')

@section('title', 'Pacientes')
@section('page_title', 'Pacientes')

@section('content')
    <div class="space-y-4">
        <x-ui.page-header
            title="Expedientes de Pacientes"
            subtitle="Consulta mascotas, historial clínico, cartilla preventiva, alergias y próximas citas."
        >
            <x-slot:actions>
                @can('patients.owners.view')
                    <nav class="inline-flex items-center gap-1 p-1 rounded-xl border" style="background: var(--surface-card); border-color: var(--border-subtle);" aria-label="Cambiar vista entre Pacientes y Propietarios">
                        <a
                            href="{{ route('app.patients.index') }}"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition"
                            style="background: var(--brand-primary); color: #fff;"
                            aria-current="page"
                        >
                            <x-ui.icon name="heart" class="h-3.5 w-3.5" />
                            <span>Pacientes</span>
                            <span class="px-1.5 py-0.2 rounded-full text-[10.5px] tabular-nums bg-white/20 text-white">{{ $patients->total() }}</span>
                        </a>
                        <a
                            href="{{ route('app.owners.index') }}"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition hover:opacity-85"
                            style="color: var(--text-secondary);"
                        >
                            <x-ui.icon name="users" class="h-3.5 w-3.5" />
                            <span>Propietarios</span>
                        </a>
                    </nav>
                @endcan
                @can('patients.patients.manage')
                    <button type="button" onclick="document.getElementById('modal-create-patient').showModal()" class="vetco-btn vetco-btn-primary text-xs min-h-[38px]">
                        + Nuevo Paciente
                    </button>
                @endcan
            </x-slot:actions>
        </x-ui.page-header>

        <form method="GET" action="{{ route('app.patients.index') }}" class="vetco-card p-3 grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-center">
            <input type="hidden" name="view" value="{{ $viewMode }}">
            <div class="sm:col-span-4">
                <input type="search" name="q" value="{{ $search }}" class="vetco-input text-xs" placeholder="Buscar por paciente, raza, microchip o propietario...">
            </div>
            <div class="sm:col-span-2">
                <select name="species" class="vetco-input text-xs">
                    <option value="">Todas las especies</option>
                    <option value="Canino" @selected($species === 'Canino')>Canino</option>
                    <option value="Felino" @selected($species === 'Felino')>Felino</option>
                    <option value="Otro" @selected($species === 'Otro')>Otras especies</option>
                </select>
            </div>
            <div class="sm:col-span-2">
                <select name="status" class="vetco-input text-xs" aria-label="Estado de pacientes">
                    <option value="active" @selected($statusFilter === 'active')>Activos</option>
                    <option value="inactive" @selected($statusFilter === 'inactive')>Inactivos</option>
                    <option value="all" @selected($statusFilter === 'all')>Todos</option>
                </select>
            </div>
            <div class="sm:col-span-2">
                <select name="per_page" class="vetco-input text-xs" aria-label="Resultados por página">
                    @foreach([6, 12, 24] as $pp)
                        <option value="{{ $pp }}" @selected($perPage === $pp)>{{ $pp }} / pág.</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2 flex items-center justify-end gap-1.5">
                <div class="hidden md:inline-flex items-center p-0.5 rounded-xl border" style="background: var(--surface-subtle); border-color: var(--border-subtle);" role="group" aria-label="Modo de visualización">
                    <a
                        href="{{ route('app.patients.index', array_merge(request()->query(), ['view' => 'cards'])) }}"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg transition"
                        style="{{ $viewMode === 'cards' ? 'background: var(--brand-primary); color: #fff;' : 'color: var(--text-muted);' }}"
                        title="Vista en tarjetas"
                        aria-label="Vista en tarjetas"
                        @if($viewMode === 'cards') aria-current="page" @endif
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>
                        </svg>
                    </a>
                    <a
                        href="{{ route('app.patients.index', array_merge(request()->query(), ['view' => 'table'])) }}"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg transition"
                        style="{{ $viewMode === 'table' ? 'background: var(--brand-primary); color: #fff;' : 'color: var(--text-muted);' }}"
                        title="Vista en tabla compacta"
                        aria-label="Vista en tabla compacta"
                        @if($viewMode === 'table') aria-current="page" @endif
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/>
                        </svg>
                    </a>
                </div>
               
            </div>
        </form>

        @if($viewMode === 'table')
            <!-- Vista Tabla Compacta (Escritorio/Tablet 100% ancho sin scroll horizontal) -->
            <div class="hidden md:block vetco-card overflow-hidden">
                <table class="vetco-table w-full table-fixed">
                    <thead>
                        <tr>
                            <th class="w-[27%]">Paciente</th>
                            <th class="w-[23%]">Propietario</th>
                            <th class="w-[15%]">Edad / Peso</th>
                            <th class="w-[14%]">Actividad</th>
                            <th class="w-[21%] text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($patients as $patient)
                            @php $thumb = $patient->tableThumbnail(); @endphp
                            <tr class="{{ $patient->is_active ? '' : 'opacity-75' }}">
                                <td class="align-middle">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <a
                                            href="{{ route('app.patients.show', $patient) }}"
                                            class="h-10 w-10 rounded-xl border overflow-hidden shrink-0 flex items-center justify-center relative"
                                            style="background: color-mix(in srgb, {{ $thumb['accent'] }} 14%, var(--surface-subtle)); border-color: var(--border-subtle);"
                                            title="Ver expediente de {{ $patient->name }}"
                                        >
                                            @if($thumb['type'] === 'photo')
                                                <img src="{{ $thumb['url'] }}" alt="{{ $patient->name }}" loading="lazy" decoding="async" class="h-full w-full object-cover">
                                            @elseif($thumb['type'] === 'engraving')
                                                <img src="{{ $thumb['url'] }}" alt="{{ $patient->species }}" loading="lazy" decoding="async" class="vetco-species-engraving h-full w-full object-contain p-0.5">
                                            @else
                                                <span class="text-xs font-extrabold" style="color: {{ $thumb['accent'] }};">{{ $thumb['initial'] }}</span>
                                            @endif
                                        </a>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center gap-1.5 min-w-0">
                                                <a href="{{ route('app.patients.show', $patient) }}" class="font-bold text-sm hover:underline truncate" title="{{ $patient->name }}">{{ $patient->name }}</a>
                                                @if($patient->is_deceased)
                                                    <x-ui.badge tone="neutral" class="text-[10px] py-0 px-1.5 shrink-0">Fallecido</x-ui.badge>
                                                @endif
                                                @if(! $patient->is_active)
                                                    <x-ui.badge tone="warning" class="text-[10px] py-0 px-1.5 shrink-0">Inactivo</x-ui.badge>
                                                @endif
                                            </div>
                                            <div class="text-[11px] truncate" style="color: var(--text-muted);" title="{{ $patient->species }} {{ $patient->breed ? '· '.$patient->breed : '' }} · {{ $patient->sex }}">
                                                {{ $patient->species }}{{ $patient->breed ? ' · '.$patient->breed : '' }} · {{ $patient->sex }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="align-middle text-xs">
                                    <div class="font-semibold truncate" title="{{ $patient->owner?->full_name }}">
                                        {{ $patient->owner?->full_name }}
                                        @if($patient->owner && ! $patient->owner->is_active)
                                            <span class="text-[10px]" style="color: var(--status-warn);">(Inactivo)</span>
                                        @endif
                                    </div>
                                    <div class="text-[11px] truncate" style="color: var(--text-muted);">{{ $patient->owner?->phone ?: 'Sin teléfono' }}</div>
                                </td>
                                <td class="align-middle text-xs">
                                    <div class="font-semibold truncate">{{ $patient->ageLabel() }}</div>
                                    <div class="text-[11px] tabular-nums" style="color: var(--text-muted);">
                                        {{ $patient->current_weight_kg ? number_format((float) $patient->current_weight_kg, 2).' kg' : 'Sin peso' }}
                                    </div>
                                </td>
                                <td class="align-middle text-xs">
                                    <div class="truncate" style="color: var(--text-secondary);">
                                        {{ $patient->clinical_records_count }} hist. · {{ $patient->appointments_count }} citas
                                    </div>
                                    @if($patient->microchip_number)
                                        <div class="text-[10.5px] font-mono truncate" style="color: var(--text-muted);" title="Microchip {{ $patient->microchip_number }}">{{ $patient->microchip_number }}</div>
                                    @endif
                                </td>
                                <td class="align-middle text-right">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <a href="{{ route('app.patients.show', $patient) }}" class="vetco-btn vetco-btn-outline text-xs py-1 px-2.5 min-h-[32px]">
                                            Expediente
                                        </a>
                                        @if($patient->is_active)
                                            @can('clinical.records.create')
                                                <a href="{{ route('app.clinical.create', ['patient_id' => $patient->id]) }}" class="vetco-btn vetco-btn-primary text-xs py-1 px-2.5 min-h-[32px]">
                                                    + Historia
                                                </a>
                                            @endcan
                                        @else
                                            @can('update', $patient)
                                                <form method="POST" action="{{ route('app.patients.toggle-status', $patient) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="vetco-btn vetco-btn-primary text-xs py-1 px-2.5 min-h-[32px]">Reactivar</button>
                                                </form>
                                            @endcan
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-6">
                                    <x-ui.empty-state
                                        title="No se encontraron pacientes"
                                        description="Ajusta los filtros de búsqueda o registra un nuevo paciente."
                                        icon="heart"
                                    />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif

        <div class="{{ $viewMode === 'table' ? 'md:hidden ' : '' }}grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            @forelse($patients as $patient)
                <article class="vetco-card relative overflow-hidden p-4 sm:p-5 flex flex-col justify-between gap-3.5 transition hover:border-blue-500/40 {{ $patient->is_active ? '' : 'opacity-80' }}">
                    <x-ui.species-watermark
                        :species="$patient->species"
                        :breed="$patient->breed"
                        :avatar-url="$patient->avatarUrl()"
                        :visual-mode="$patient->resolvedCardVisualMode()"
                        size="md"
                    />

                    <div class="relative z-10 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <a href="{{ route('app.patients.show', $patient) }}" class="text-base font-extrabold hover:underline truncate">{{ $patient->name }}</a>
                                    @if($patient->is_deceased)
                                        <x-ui.badge tone="neutral">Fallecido</x-ui.badge>
                                    @endif
                                    @if(! $patient->is_active)
                                        <x-ui.badge tone="warning">Inactivo</x-ui.badge>
                                    @endif
                                </div>
                                <div
                                    class="text-xs {{ $patient->resolvedCardVisualMode() === 'photo' ? 'font-semibold' : '' }}"
                                    style="color: {{ $patient->resolvedCardVisualMode() === 'photo' ? 'var(--text-primary)' : 'var(--text-muted)' }};"
                                >{{ $patient->species }} {{ $patient->breed ? '· '.$patient->breed : '' }} · {{ $patient->sex }}</div>
                            </div>
                            <span
                                class="vetco-badge shrink-0 {{ $patient->resolvedCardVisualMode() === 'photo' ? 'border shadow-sm font-bold' : '' }}"
                                style="{{ $patient->resolvedCardVisualMode() === 'photo'
                                    ? 'background: var(--surface-card); border-color: var(--border-strong); color: var(--brand-primary);'
                                    : 'background: var(--brand-primary-soft); color: var(--brand-primary-light);' }}"
                            >
                                {{ $patient->ageLabel() }}
                            </span>
                        </div>

                        <div class="text-xs space-y-1">
                            <div class="truncate">
                                <strong class="font-extrabold" style="color: var(--text-primary);">Propietario:</strong>
                                <span class="font-medium" style="color: {{ $patient->resolvedCardVisualMode() === 'photo' ? 'var(--text-primary)' : 'var(--text-secondary)' }};">{{ $patient->owner?->full_name }}</span>
                                @if($patient->owner && ! $patient->owner->is_active)
                                    <span class="text-[10.5px] font-semibold" style="color: var(--status-warn);">(Inactivo)</span>
                                @elseif($patient->owner?->phone)
                                    <span class="font-medium" style="color: {{ $patient->resolvedCardVisualMode() === 'photo' ? 'var(--text-primary)' : 'var(--text-muted)' }};">· {{ $patient->owner->phone }}</span>
                                @endif
                            </div>
                            <div>
                                <strong class="font-extrabold" style="color: var(--text-primary);">Peso actual:</strong>
                                <span class="font-medium" style="color: {{ $patient->resolvedCardVisualMode() === 'photo' ? 'var(--text-primary)' : 'var(--text-secondary)' }};">{{ $patient->current_weight_kg ? number_format((float) $patient->current_weight_kg, 2).' kg' : 'Sin registrar' }}</span>
                            </div>
                        </div>

                        @if($patient->allergies)
                            <div class="rounded-lg px-2.5 py-1.5 text-xs border" style="background: var(--status-danger-bg); border-color: var(--status-danger); color: var(--status-danger);">
                                <strong>Alergias:</strong> {{ \Illuminate\Support\Str::limit($patient->allergies, 80) }}
                            </div>
                        @endif
                    </div>

                    <div class="relative z-10 pt-3 border-t flex flex-wrap items-center justify-between gap-2" style="border-color: var(--border-subtle);">
                        <span
                            class="text-[11px] {{ $patient->resolvedCardVisualMode() === 'photo' ? 'font-bold' : 'font-medium' }}"
                            style="color: {{ $patient->resolvedCardVisualMode() === 'photo' ? 'var(--text-primary)' : 'var(--text-muted)' }};"
                        >
                            {{ $patient->clinical_records_count }} historias · {{ $patient->appointments_count }} citas
                        </span>
                        <div class="flex flex-wrap gap-1.5">
                            @if($patient->hasAvatar())
                                @can('update', $patient)
                                    <form method="POST" action="{{ route('app.patients.visual-mode', $patient) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="card_visual_mode" value="{{ $patient->resolvedCardVisualMode() === 'photo' ? 'system' : 'photo' }}">
                                        <button
                                            type="submit"
                                            class="vetco-btn vetco-btn-outline text-[11px] py-1 px-2 min-h-[32px]"
                                            title="Alternar entre foto real de la mascota e ilustración del sistema"
                                        >
                                            {{ $patient->resolvedCardVisualMode() === 'photo' ? 'Ilustración' : 'Foto' }}
                                        </button>
                                    </form>
                                @endcan
                            @endif
                            <a href="{{ route('app.patients.show', $patient) }}" class="vetco-btn vetco-btn-outline text-xs py-1 px-2.5 min-h-[32px]">Expediente</a>
                            @if($patient->is_active)
                                @can('clinical.records.create')
                                    <a href="{{ route('app.clinical.create', ['patient_id' => $patient->id]) }}" class="vetco-btn vetco-btn-primary text-xs py-1 px-2.5 min-h-[32px]">+ Historia</a>
                                @endcan
                            @else
                                @can('update', $patient)
                                    <form method="POST" action="{{ route('app.patients.toggle-status', $patient) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="vetco-btn vetco-btn-primary text-xs py-1 px-2.5 min-h-[32px]">Reactivar</button>
                                    </form>
                                @endcan
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="md:col-span-2 xl:col-span-3">
                    <x-ui.empty-state
                        title="No se encontraron pacientes"
                        description="Ajusta los filtros de búsqueda o registra un nuevo paciente."
                        icon="heart"
                    />
                </div>
            @endforelse
        </div>

        @if($patients->hasPages())
            <div>{{ $patients->links() }}</div>
        @endif
    </div>

    <!-- Modal Crear Paciente -->
    <dialog id="modal-create-patient" class="vetco-dialog max-w-2xl w-[calc(100%-2rem)]">
        <form method="POST" action="{{ route('app.patients.store') }}" enctype="multipart/form-data" class="p-6 space-y-4">
            @csrf
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-bold">Registrar Nuevo Paciente</h3>
                <button type="button" onclick="this.closest('dialog').close()" class="text-sm px-2 py-1" style="color: var(--text-muted);">✕</button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="sm:col-span-2">
                    <label for="create-patient-owner-search" class="block text-xs font-semibold mb-1">Propietario *</label>
                    <x-ui.searchable-select
                        id="create-patient-owner"
                        name="owner_id"
                        :remote-url="route('app.owners.search')"
                        :selected="$oldOwnerId"
                        :selected-label="$selectedOwnerLabel"
                        placeholder="Escribe nombre, teléfono, documento o correo del propietario..."
                        empty-text="No se encontraron propietarios con esa búsqueda."
                        :required="true"
                    />
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Nombre del paciente *</label>
                    <input type="text" name="name" required maxlength="120" class="vetco-input" placeholder="Ej. Max, Luna">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Especie *</label>
                    <input type="text" name="species" list="vetco-species-list" required maxlength="60" class="vetco-input" placeholder="Canino, Felino, Conejo, Perico, Gecko...">
                    <datalist id="vetco-species-list">
                        @foreach(\App\Modules\Patients\Support\SpeciesVisualCatalog::suggestedSpecies() as $spOption)
                            <option value="{{ $spOption }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Raza</label>
                    <input type="text" name="breed" list="vetco-breed-list" maxlength="100" class="vetco-input" placeholder="Golden Retriever, Chihuahua, Siamés, Holland Lop...">
                    <datalist id="vetco-breed-list">
                        @foreach(\App\Modules\Patients\Support\SpeciesVisualCatalog::suggestedBreeds() as $breedOption)
                            <option value="{{ $breedOption }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Sexo *</label>
                    <select name="sex" required class="vetco-input">
                        <option value="Macho">Macho</option>
                        <option value="Hembra">Hembra</option>
                        <option value="Sin especificar">Sin especificar</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Fecha de nacimiento</label>
                    <input type="date" name="birth_date" max="{{ today()->toDateString() }}" class="vetco-input">
                    <label class="mt-1.5 inline-flex items-center gap-1.5 text-[11px] cursor-pointer" style="color: var(--text-muted);">
                        <input type="checkbox" name="is_birth_date_estimated" value="1" class="rounded accent-blue-500">
                        <span>Fecha aproximada / estimada</span>
                    </label>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Peso actual (kg)</label>
                    <input type="number" step="any" min="0.01" max="1500" name="current_weight_kg" class="vetco-input" placeholder="12.50">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Color / Capa</label>
                    <input type="text" name="color" maxlength="100" class="vetco-input">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Estado reproductivo *</label>
                    <select name="reproductive_status" required class="vetco-input">
                        <option value="Sin especificar">Sin especificar</option>
                        <option value="Entero">Entero</option>
                        <option value="Esterilizado">Esterilizado</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Número de microchip</label>
                    <input type="text" name="microchip_number" maxlength="60" class="vetco-input uppercase" placeholder="Ej. 985112000123456">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Tipo sanguíneo</label>
                    <input type="text" name="blood_type" maxlength="30" class="vetco-input" placeholder="Ej. DEA 1.1+, Tipo A, B...">
                </div>
                <div class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-3 items-start rounded-xl border p-3" style="background: var(--surface-subtle); border-color: var(--border-subtle);" data-image-preview-root>
                    <div class="flex items-start gap-3">
                        <div class="h-14 w-14 rounded-xl border overflow-hidden shrink-0 flex items-center justify-center text-[10px] font-semibold" style="background: var(--surface-card); border-color: var(--border-subtle); color: var(--text-muted);">
                            <img data-image-preview-img src="" alt="Vista previa" class="hidden h-full w-full object-cover">
                            <span data-image-preview-placeholder>Sin foto</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <label class="block text-xs font-semibold mb-1">Foto de la mascota (opcional)</label>
                            <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" data-image-preview-input class="vetco-input text-xs py-1.5">
                            <p data-image-preview-meta class="text-[11px] mt-1" style="color: var(--text-muted);">Se optimizará automáticamente a WebP al guardar.</p>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Visualización en tarjetas</label>
                        <select name="card_visual_mode" class="vetco-input">
                            <option value="photo">Foto de la mascota (si tiene)</option>
                            <option value="system">Ilustración del sistema</option>
                        </select>
                    </div>
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold mb-1">Alergias conocidas</label>
                    <input type="text" name="allergies" maxlength="1500" class="vetco-input" placeholder="Ej. Alergia a penicilina, pollo...">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold mb-1">Condiciones crónicas</label>
                    <input type="text" name="chronic_conditions" maxlength="1500" class="vetco-input">
                </div>
                <div class="sm:col-span-2 rounded-xl border p-3 flex flex-wrap items-center justify-between gap-3" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold cursor-pointer">
                        <input type="checkbox" name="is_deceased" value="1" class="rounded accent-blue-500">
                        <span>Paciente fallecido</span>
                    </label>
                    <div class="flex items-center gap-2">
                        <label class="text-[11px]" style="color: var(--text-muted);">Fecha defunción:</label>
                        <input type="date" name="deceased_at" max="{{ today()->toDateString() }}" class="vetco-input text-xs py-1 min-h-[32px]">
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="this.closest('dialog').close()" class="vetco-btn vetco-btn-outline">Cancelar</button>
                <button type="submit" class="vetco-btn vetco-btn-primary">Guardar Paciente</button>
            </div>
        </form>
    </dialog>
@endsection
