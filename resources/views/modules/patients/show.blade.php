@extends('layouts.app')

@section('title', $patient->name.' — Expediente')
@section('page_title', 'Expediente de '.$patient->name)

@section('content')
    <div class="space-y-6">
        <div class="vetco-card relative overflow-hidden p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <x-ui.species-watermark
                :species="$patient->species"
                :breed="$patient->breed"
                :avatar-url="$patient->avatarUrl()"
                :visual-mode="$patient->resolvedCardVisualMode()"
                size="lg"
                photo-fit="compact"
            />

            <div class="relative z-10 space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-2xl font-extrabold">{{ $patient->name }}</h2>
                    @if(! $patient->is_active)
                        <x-ui.badge tone="warning">Inactivo</x-ui.badge>
                    @endif
                    @if($patient->is_deceased)
                        <x-ui.badge tone="neutral">Fallecido{{ $patient->deceased_at ? ' · '.$patient->deceased_at->format('d/m/Y') : '' }}</x-ui.badge>
                    @endif
                    <span class="vetco-badge" style="background: var(--brand-primary-soft); color: var(--brand-primary-light);">{{ $patient->species }}</span>
                    <span class="vetco-badge" style="background: var(--surface-elevated); color: var(--text-secondary);">{{ $patient->sex }} · {{ $patient->ageLabel() }}</span>
                    @if($patient->current_weight_kg)
                        <span class="vetco-badge" style="background: var(--status-ok-bg); color: var(--status-ok);">{{ number_format((float) $patient->current_weight_kg, 2) }} kg</span>
                    @endif
                    @if($patient->blood_type)
                        <span class="vetco-badge" style="background: var(--status-info-bg); color: var(--status-info);">Sangre: {{ $patient->blood_type }}</span>
                    @endif
                </div>
                <p class="text-sm" style="color: var(--text-secondary);">
                    <strong>Propietario:</strong> {{ $patient->owner?->full_name }} · {{ $patient->owner?->phone }}
                    @if($patient->breed) · <strong>Raza:</strong> {{ $patient->breed }} @endif
                    @if($patient->color) · <strong>Color:</strong> {{ $patient->color }} @endif
                    @if($patient->microchip_number) · <strong>Microchip:</strong> <span class="font-mono text-xs">{{ $patient->microchip_number }}</span> @endif
                </p>
                @if($patient->allergies || $patient->chronic_conditions)
                    <div class="flex flex-wrap gap-2 pt-1 text-xs">
                        @if($patient->allergies)
                            <span class="vetco-badge" style="background: var(--status-danger-bg); color: var(--status-danger);">Alergias: {{ $patient->allergies }}</span>
                        @endif
                        @if($patient->chronic_conditions)
                            <span class="vetco-badge" style="background: var(--status-warn-bg); color: var(--status-warn);">Crónico: {{ $patient->chronic_conditions }}</span>
                        @endif
                    </div>
                @endif
            </div>

            <div class="relative z-10 flex flex-wrap gap-2">
                @if($patient->is_active)
                    @can('clinical.records.create')
                        <a href="{{ route('app.clinical.create', ['patient_id' => $patient->id]) }}" class="vetco-btn vetco-btn-primary">+ Nueva Historia Clínica</a>
                    @endcan
                    @can('admit', \App\Modules\Hospitalization\Models\Hospitalization::class)
                        <a href="{{ route('app.hospitalization.index', ['admit_patient_id' => $patient->id]) }}" class="vetco-btn vetco-btn-outline">Hospitalizar</a>
                    @endcan
                    @can('appointments.create')
                        <a href="{{ route('app.appointments.index', ['patient_id' => $patient->id]) }}" class="vetco-btn vetco-btn-outline">Ir a Agenda</a>
                    @endcan
                @endif
                @can('update', $patient)
                    @if($patient->hasAvatar())
                        <form method="POST" action="{{ route('app.patients.visual-mode', $patient) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="card_visual_mode" value="{{ $patient->resolvedCardVisualMode() === 'photo' ? 'system' : 'photo' }}">
                            <button type="submit" class="vetco-btn vetco-btn-outline">
                                {{ $patient->resolvedCardVisualMode() === 'photo' ? 'Ver ilustración' : 'Ver foto' }}
                            </button>
                        </form>
                    @endif
                    <button type="button" onclick="document.getElementById('modal-edit-patient').showModal()" class="vetco-btn vetco-btn-outline">Editar Ficha</button>
                    <form
                        method="POST"
                        action="{{ route('app.patients.toggle-status', $patient) }}"
                        data-confirm="{{ $patient->is_active ? '¿Marcar a '.$patient->name.' como paciente inactivo? Su historial seguirá guardado y podrás reactivarlo después.' : '¿Reactivar a '.$patient->name.' para volver a usarlo en citas, consultas y hospitalización?' }}"
                    >
                        @csrf
                        @method('PATCH')
                        <button
                            type="submit"
                            class="vetco-btn {{ $patient->is_active ? 'vetco-btn-outline' : 'vetco-btn-primary' }}"
                            @if($patient->is_active) style="border-color: var(--status-danger); color: var(--status-danger);" @endif
                        >
                            {{ $patient->is_active ? 'Desactivar' : 'Reactivar Paciente' }}
                        </button>
                    </form>
                @endcan
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Historias Clínicas -->
            <section class="lg:col-span-2 vetco-card p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-bold">Historias Clínicas ({{ $patient->clinicalRecords->count() }})</h3>
                    @can('clinical.records.create')
                        <a href="{{ route('app.clinical.create', ['patient_id' => $patient->id]) }}" class="text-xs font-semibold" style="color: var(--brand-primary);">+ Crear nueva</a>
                    @endcan
                </div>

                @forelse($patient->clinicalRecords as $record)
                    <div class="rounded-xl p-4 border flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3" style="background-color: var(--surface-subtle); border-color: var(--border-subtle);">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-bold" style="color: var(--brand-primary);">{{ $record->record_number }}</span>
                                <span class="text-xs" style="color: var(--text-muted);">{{ $record->consultation_date->format('d/m/Y') }}</span>
                                @if($record->is_shared_with_owner)
                                    <span class="vetco-badge" style="background: var(--status-ok-bg); color: var(--status-ok);">Compartida en Portal</span>
                                @endif
                            </div>
                            <div class="text-sm font-semibold">{{ $record->final_diagnosis ?: \Illuminate\Support\Str::limit($record->chief_complaint, 90) }}</div>
                            <div class="text-xs" style="color: var(--text-muted);">Médico: {{ $record->vet_name_snapshot }} ({{ $record->vet_license_snapshot }})</div>
                        </div>
                        <div class="flex gap-2 shrink-0">
                            <a href="{{ route('app.clinical.show', $record) }}" class="vetco-btn vetco-btn-outline text-xs py-1 px-3 min-h-[34px]">Ver</a>
                            @can('print', $record)
                                <a href="{{ route('app.clinical.print', $record) }}" target="_blank" class="vetco-btn vetco-btn-outline text-xs py-1 px-3 min-h-[34px]">Imprimir</a>
                            @endcan
                        </div>
                    </div>
                @empty
                    <p class="text-sm" style="color: var(--text-muted);">Este paciente aún no tiene historias clínicas registradas.</p>
                @endforelse
            </section>

            <!-- Cartilla Preventiva (Vacunas, Desparasitación y Peso) -->
            <section class="vetco-card p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-bold">Cartilla Preventiva</h3>
                    @can('managePreventive', $patient)
                        <button type="button" onclick="document.getElementById('modal-preventive').showModal()" class="vetco-btn vetco-btn-outline text-xs py-1 px-2.5 min-h-[32px]">+ Registrar</button>
                    @endcan
                </div>

                @forelse($patient->preventiveLogs as $log)
                    <div class="rounded-xl p-3 border text-xs space-y-1" style="background-color: var(--surface-subtle); border-color: var(--border-subtle);">
                        <div class="flex items-center justify-between">
                            <span class="vetco-badge" style="background: var(--brand-primary-soft); color: var(--brand-primary);">
                                {{ match($log->log_type) { 'vaccine' => 'Vacuna', 'deworming' => 'Desparasitación', default => 'Peso' } }}
                            </span>
                            <span style="color: var(--text-muted);">{{ $log->applied_at->format('d/m/Y') }}</span>
                        </div>
                        <div class="font-semibold">
                            @if($log->log_type === 'weight')
                                {{ number_format((float) $log->weight_kg, 2) }} kg
                            @else
                                {{ $log->product_name }} {{ $log->brand ? '('.$log->brand.')' : '' }}
                            @endif
                        </div>
                        @if($log->batch_number)
                            <div style="color: var(--text-muted);">Lote: {{ $log->batch_number }}</div>
                        @endif
                        @if($log->next_due_at)
                            <div style="color: var(--status-warn);">Próximo refuerzo: {{ $log->next_due_at->format('d/m/Y') }}</div>
                        @endif
                    </div>
                @empty
                    <p class="text-xs" style="color: var(--text-muted);">Sin vacunas, desparasitaciones ni registros de peso aún.</p>
                @endforelse
            </section>
        </div>
    </div>

    <!-- Modal Registro Preventivo -->
    <dialog id="modal-preventive" class="vetco-dialog max-w-md w-[calc(100%-2rem)]">
        <form method="POST" action="{{ route('app.patients.preventive.store', $patient) }}" class="p-6 space-y-4">
            @csrf
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-bold">Agregar a Cartilla Preventiva</h3>
                <button type="button" onclick="this.closest('dialog').close()" class="text-sm px-2 py-1" style="color: var(--text-muted);">✕</button>
            </div>
            <div class="space-y-3">
                <div>
                    <label class="block text-xs font-semibold mb-1">Tipo *</label>
                    <select name="log_type" required class="vetco-input">
                        <option value="vaccine">Vacuna</option>
                        <option value="deworming">Desparasitación</option>
                        <option value="weight">Control de Peso</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Fecha aplicación *</label>
                        <input type="date" name="applied_at" value="{{ today()->toDateString() }}" required class="vetco-input">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Próximo refuerzo</label>
                        <input type="date" name="next_due_at" class="vetco-input">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Producto / Vacuna</label>
                    <input type="text" name="product_name" maxlength="150" class="vetco-input" placeholder="Ej. Nobivac DHPPi+RL, Drontal Plus">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Marca / Lab</label>
                        <input type="text" name="brand" maxlength="100" class="vetco-input">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Lote</label>
                        <input type="text" name="batch_number" maxlength="80" class="vetco-input">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Peso (kg) (si aplica)</label>
                    <input type="number" step="any" min="0.05" name="weight_kg" class="vetco-input">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Notas</label>
                    <input type="text" name="notes" maxlength="255" class="vetco-input">
                </div>
                <label class="flex items-center gap-2 text-xs cursor-pointer">
                    <input type="checkbox" name="is_shared_with_owner" value="1" checked class="h-4 w-4 accent-blue-500">
                    <span>Visible en el Portal del Propietario</span>
                </label>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="this.closest('dialog').close()" class="vetco-btn vetco-btn-outline">Cancelar</button>
                <button type="submit" class="vetco-btn vetco-btn-primary">Guardar</button>
            </div>
        </form>
    </dialog>

    <!-- Modal Editar Paciente -->
    <dialog id="modal-edit-patient" class="vetco-dialog max-w-2xl w-[calc(100%-2rem)]">
        <form method="POST" action="{{ route('app.patients.update', $patient) }}" enctype="multipart/form-data" class="p-6 space-y-4">
            @csrf
            @method('PUT')
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-bold">Editar Ficha de {{ $patient->name }}</h3>
                <button type="button" onclick="this.closest('dialog').close()" class="text-sm px-2 py-1" style="color: var(--text-muted);">✕</button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="sm:col-span-2">
                    <label for="edit-patient-owner-search" class="block text-xs font-semibold mb-1">Propietario *</label>
                    <x-ui.searchable-select
                        id="edit-patient-owner"
                        name="owner_id"
                        :remote-url="route('app.owners.search')"
                        :selected="old('owner_id', $patient->owner_id)"
                        :selected-label="$selectedOwnerLabel"
                        placeholder="Escribe nombre, teléfono, documento o correo del propietario..."
                        empty-text="No se encontraron propietarios con esa búsqueda."
                        :required="true"
                    />
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Nombre *</label>
                    <input type="text" name="name" value="{{ $patient->name }}" required class="vetco-input">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Especie *</label>
                    <input type="text" name="species" value="{{ $patient->species }}" required class="vetco-input">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Raza</label>
                    <input type="text" name="breed" value="{{ $patient->breed }}" class="vetco-input">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Sexo *</label>
                    <select name="sex" required class="vetco-input">
                        @foreach(['Macho', 'Hembra', 'Sin especificar'] as $sx)
                            <option value="{{ $sx }}" @selected($patient->sex === $sx)>{{ $sx }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Fecha nacimiento</label>
                    <input type="date" name="birth_date" value="{{ $patient->birth_date?->toDateString() }}" max="{{ today()->toDateString() }}" class="vetco-input">
                    <label class="mt-1.5 inline-flex items-center gap-1.5 text-[11px] cursor-pointer" style="color: var(--text-muted);">
                        <input type="checkbox" name="is_birth_date_estimated" value="1" @checked($patient->is_birth_date_estimated) class="rounded accent-blue-500">
                        <span>Fecha aproximada / estimada</span>
                    </label>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Peso actual (kg)</label>
                    <input type="number" step="any" name="current_weight_kg" value="{{ $patient->current_weight_kg }}" class="vetco-input">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Color / Capa</label>
                    <input type="text" name="color" value="{{ $patient->color }}" class="vetco-input">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Estado reproductivo *</label>
                    <select name="reproductive_status" required class="vetco-input">
                        @foreach(['Sin especificar', 'Entero', 'Esterilizado'] as $rep)
                            <option value="{{ $rep }}" @selected($patient->reproductive_status === $rep)>{{ $rep }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Número de microchip</label>
                    <input type="text" name="microchip_number" value="{{ $patient->microchip_number }}" maxlength="60" class="vetco-input uppercase" placeholder="Ej. 900118001234567">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Tipo sanguíneo</label>
                    <input type="text" name="blood_type" value="{{ $patient->blood_type }}" maxlength="30" class="vetco-input" placeholder="Ej. DEA 1.1+, Tipo A, B...">
                </div>
                <div class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-3 items-start rounded-xl border p-3" style="background: var(--surface-subtle); border-color: var(--border-subtle);" data-image-preview-root>
                    <div class="flex items-start gap-3">
                        <div class="h-14 w-14 rounded-xl border overflow-hidden shrink-0 flex items-center justify-center text-[10px] font-semibold" style="background: var(--surface-card); border-color: var(--border-subtle); color: var(--text-muted);">
                            <img
                                data-image-preview-img
                                data-original-src="{{ $patient->avatarUrl() ?? '' }}"
                                src="{{ $patient->avatarUrl() ?? '' }}"
                                alt="Foto de {{ $patient->name }}"
                                class="{{ $patient->hasAvatar() ? '' : 'hidden' }} h-full w-full object-cover transition"
                            >
                            <span data-image-preview-placeholder class="{{ $patient->hasAvatar() ? 'hidden' : '' }}">Sin foto</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <label class="block text-xs font-semibold mb-1">Foto de la mascota</label>
                            <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" data-image-preview-input class="vetco-input text-xs py-1.5">
                            <p data-image-preview-meta class="text-[11px] mt-1" style="color: var(--text-muted);">
                                {{ $patient->hasAvatar() ? 'Si subes otra, la anterior se elimina físicamente.' : 'Se optimizará automáticamente a WebP al guardar.' }}
                            </p>
                            @if($patient->hasAvatar())
                                <label class="mt-1.5 inline-flex items-center gap-1.5 text-[11px] cursor-pointer" style="color: var(--status-danger);">
                                    <input type="checkbox" name="remove_avatar" value="1" data-image-preview-remove class="rounded accent-red-500">
                                    <span>Quitar foto actual</span>
                                </label>
                            @endif
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Imagen en tarjetas</label>
                        <select name="card_visual_mode" class="vetco-input text-xs">
                            <option value="photo" @selected($patient->card_visual_mode === 'photo')>Foto de la mascota</option>
                            <option value="system" @selected(($patient->card_visual_mode ?? 'system') === 'system')>Ilustración del sistema (especie/raza)</option>
                        </select>
                    </div>
                </div>
                <div class="sm:col-span-2 rounded-xl border p-3 grid grid-cols-1 sm:grid-cols-2 gap-3 items-center" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold cursor-pointer">
                        <input type="checkbox" name="is_deceased" value="1" @checked($patient->is_deceased) class="rounded accent-blue-500">
                        <span>Marcar paciente como fallecido</span>
                    </label>
                    <div>
                        <label class="block text-[11px] font-semibold mb-1" style="color: var(--text-muted);">Fecha de defunción (si aplica)</label>
                        <input type="date" name="deceased_at" value="{{ $patient->deceased_at?->toDateString() }}" max="{{ today()->toDateString() }}" class="vetco-input text-xs">
                    </div>
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold mb-1">Alergias</label>
                    <input type="text" name="allergies" value="{{ $patient->allergies }}" class="vetco-input">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold mb-1">Condiciones crónicas</label>
                    <input type="text" name="chronic_conditions" value="{{ $patient->chronic_conditions }}" class="vetco-input">
                </div>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="this.closest('dialog').close()" class="vetco-btn vetco-btn-outline">Cancelar</button>
                <button type="submit" class="vetco-btn vetco-btn-primary">Guardar Cambios</button>
            </div>
        </form>
    </dialog>
@endsection
