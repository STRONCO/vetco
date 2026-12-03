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
            <div class="sm:col-span-6">
                <input type="search" name="q" value="{{ $search }}" class="vetco-input text-xs" placeholder="Buscar por paciente, raza, microchip o propietario...">
            </div>
            <div class="sm:col-span-3">
                <select name="species" class="vetco-input text-xs">
                    <option value="">Todas las especies</option>
                    <option value="Canino" @selected($species === 'Canino')>Canino</option>
                    <option value="Felino" @selected($species === 'Felino')>Felino</option>
                    <option value="Otro" @selected($species === 'Otro')>Otras especies</option>
                </select>
            </div>
            <div class="sm:col-span-3 flex gap-2">
                <button type="submit" class="vetco-btn vetco-btn-primary flex-1 text-xs min-h-[38px]">Filtrar</button>
                @if($search !== '' || $species !== '')
                    <a href="{{ route('app.patients.index') }}" class="vetco-btn vetco-btn-outline text-xs min-h-[38px]">Limpiar</a>
                @endif
            </div>
        </form>

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            @forelse($patients as $patient)
                <article class="vetco-card relative overflow-hidden p-4 sm:p-5 flex flex-col justify-between gap-3.5 transition hover:border-blue-500/40">
                    <x-ui.species-watermark :species="$patient->species" :breed="$patient->breed" size="md" />

                    <div class="relative z-10 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <a href="{{ route('app.patients.show', $patient) }}" class="text-base font-extrabold hover:underline truncate block">{{ $patient->name }}</a>
                                <div class="text-xs" style="color: var(--text-muted);">{{ $patient->species }} {{ $patient->breed ? '· '.$patient->breed : '' }} · {{ $patient->sex }}</div>
                            </div>
                            <span class="vetco-badge shrink-0" style="background: var(--brand-primary-soft); color: var(--brand-primary-light);">
                                {{ $patient->ageLabel() }}
                            </span>
                        </div>

                        <div class="text-xs space-y-1" style="color: var(--text-secondary);">
                            <div class="truncate"><strong>Propietario:</strong> {{ $patient->owner?->full_name }} @if($patient->owner?->phone)<span style="color: var(--text-muted);">· {{ $patient->owner->phone }}</span>@endif</div>
                            <div><strong>Peso actual:</strong> {{ $patient->current_weight_kg ? number_format((float) $patient->current_weight_kg, 2).' kg' : 'Sin registrar' }}</div>
                        </div>

                        @if($patient->allergies)
                            <div class="rounded-lg px-2.5 py-1.5 text-xs border" style="background: var(--status-danger-bg); border-color: var(--status-danger); color: var(--status-danger);">
                                <strong>Alergias:</strong> {{ \Illuminate\Support\Str::limit($patient->allergies, 80) }}
                            </div>
                        @endif
                    </div>

                    <div class="relative z-10 pt-3 border-t flex items-center justify-between gap-2" style="border-color: var(--border-subtle);">
                        <span class="text-[11px] font-medium" style="color: var(--text-muted);">
                            {{ $patient->clinical_records_count }} historias · {{ $patient->appointments_count }} citas
                        </span>
                        <div class="flex gap-1.5">
                            <a href="{{ route('app.patients.show', $patient) }}" class="vetco-btn vetco-btn-outline text-xs py-1 px-2.5 min-h-[32px]">Expediente</a>
                            @can('clinical.records.create')
                                <a href="{{ route('app.clinical.create', ['patient_id' => $patient->id]) }}" class="vetco-btn vetco-btn-primary text-xs py-1 px-2.5 min-h-[32px]">+ Historia</a>
                            @endcan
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
    <dialog id="modal-create-patient" class="vetco-dialog max-w-xl w-[calc(100%-2rem)]">
        <form method="POST" action="{{ route('app.patients.store') }}" class="p-6 space-y-4">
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
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold mb-1">Alergias conocidas</label>
                    <input type="text" name="allergies" maxlength="1500" class="vetco-input" placeholder="Ej. Alergia a penicilina, pollo...">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold mb-1">Condiciones crónicas</label>
                    <input type="text" name="chronic_conditions" maxlength="1500" class="vetco-input">
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="this.closest('dialog').close()" class="vetco-btn vetco-btn-outline">Cancelar</button>
                <button type="submit" class="vetco-btn vetco-btn-primary">Guardar Paciente</button>
            </div>
        </form>
    </dialog>
@endsection
