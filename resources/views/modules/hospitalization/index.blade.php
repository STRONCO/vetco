@extends('layouts.app')

@section('title', 'Hospitalización y Jaulas')
@section('page_title', 'Hospitalización y Monitoreo')

@section('content')
<div class="space-y-6">
    <x-ui.page-header
        title="Hospitalización y Jaulas"
        subtitle="Control de camas por área, triage clínico, hojas de evolución horaria y administración de medicamentos."
    >
        <x-slot:actions>
            @can('manageKennels', \App\Modules\Hospitalization\Models\Hospitalization::class)
                <button type="button" onclick="document.getElementById('modal-kennel').showModal()" class="vetco-btn vetco-btn-outline text-xs">
                    + Nueva Jaula / Cama
                </button>
            @endcan
            @can('admit', \App\Modules\Hospitalization\Models\Hospitalization::class)
                <button type="button" onclick="openAdmitModalWithKennel('')" class="vetco-btn vetco-btn-primary text-xs">
                    + Registrar Ingreso
                </button>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Tira compacta de indicadores operativos -->
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-1.5" role="region" aria-label="Indicadores de hospitalización">
            <a
                href="{{ route('app.hospitalization.index', ['status' => 'admitted']) }}"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold border transition"
                style="{{ $statusFilter === 'admitted' ? 'background: var(--brand-primary-soft); border-color: var(--brand-primary); color: var(--brand-primary-light);' : 'background: var(--surface-card); border-color: var(--border-subtle); color: var(--text-secondary);' }}"
            >
                <span>Pacientes en Vista</span>
                <span class="px-1.5 py-0.5 rounded-full text-[11px] tabular-nums" style="background: var(--surface-subtle);">{{ $hospitalizations->total() }}</span>
            </a>

            <span
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold border"
                style="{{ $criticalOrGuarded > 0 ? 'background: var(--status-danger-bg); border-color: var(--status-danger); color: var(--status-danger);' : 'background: var(--surface-card); border-color: var(--border-subtle); color: var(--text-secondary);' }}"
            >
                <span>Triage Crítico / Reservado</span>
                <span class="px-1.5 py-0.5 rounded-full text-[11px] tabular-nums" style="background: var(--surface-subtle);">{{ $criticalOrGuarded }}</span>
            </span>

            <span
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold border"
                style="background: var(--status-ok-bg); border-color: var(--status-ok); color: var(--status-ok);"
            >
                <span>Jaulas Disponibles</span>
                <span class="px-1.5 py-0.5 rounded-full text-[11px] tabular-nums" style="background: var(--surface-subtle);">{{ $availableKennels->count() }}/{{ $kennels->count() }}</span>
            </span>

            <span
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold border"
                style="{{ $cleaningKennelsCount > 0 ? 'background: var(--status-warn-bg); border-color: var(--status-warn); color: var(--status-warn);' : 'background: var(--surface-card); border-color: var(--border-subtle); color: var(--text-secondary);' }}"
            >
                <span>En Desinfección</span>
                <span class="px-1.5 py-0.5 rounded-full text-[11px] tabular-nums" style="background: var(--surface-subtle);">{{ $cleaningKennelsCount }}</span>
            </span>
        </div>
    </div>

    <!-- Tablero Visual de Jaulas por Área -->
    <section class="vetco-card p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-extrabold">Mapa de Jaulas y Camas</h2>
                <p class="text-xs" style="color: var(--text-muted);">
                    Asigna pacientes desde una jaula disponible, cambia estado de limpieza o edita y reordena tu mapa por área.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-[11px]">
                <span id="kennel-reorder-feedback" class="hidden font-semibold px-2 py-0.5 rounded-md" style="background: var(--status-ok-bg); color: var(--status-ok);"></span>
                <x-ui.badge tone="success">Disponible</x-ui.badge>
                <x-ui.badge tone="primary">Ocupada</x-ui.badge>
                <x-ui.badge tone="warning">Desinfección</x-ui.badge>
                <x-ui.badge tone="neutral">Mantenimiento</x-ui.badge>
            </div>
        </div>

        @if($kennels->isEmpty())
            <x-ui.empty-state
                title="Aún no hay jaulas registradas"
                description="Registra las jaulas o camas de tu clínica (General, UCI, Felina, Aislamiento) para asignar pacientes."
                icon="hospital"
            >
                @can('manageKennels', \App\Modules\Hospitalization\Models\Hospitalization::class)
                    <x-slot:actions>
                        <button type="button" onclick="document.getElementById('modal-kennel').showModal()" class="vetco-btn vetco-btn-primary text-xs">
                            + Crear primera jaula
                        </button>
                    </x-slot:actions>
                @endcan
            </x-ui.empty-state>
        @else
            <div class="space-y-5">
                @foreach($kennelsByWard as $ward => $wardKennels)
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="text-[11px] font-bold uppercase tracking-wider" style="color: var(--text-muted);">
                                    {{ $wardLabels[$ward] ?? ucfirst($ward) }}
                                </span>
                                <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full" style="background: var(--surface-subtle); color: var(--text-secondary);">
                                    {{ $wardKennels->count() }}
                                </span>
                            </div>
                            @can('manageKennels', \App\Modules\Hospitalization\Models\Hospitalization::class)
                                @if($wardKennels->count() > 1)
                                    <span class="text-[11px]" style="color: var(--text-muted);">Arrastra o usa ← → para reordenar</span>
                                @endif
                            @endcan
                        </div>

                        <div
                            class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3"
                            data-kennel-ward-grid="{{ $ward }}"
                            data-reorder-url="{{ route('app.hospitalization.kennels.reorder') }}"
                        >
                            @foreach($wardKennels as $kennel)
                                <div
                                    class="rounded-xl border p-3.5 flex flex-col justify-between gap-3 transition"
                                    style="background: var(--surface-subtle); border-color: var(--border-subtle);"
                                    data-kennel-card
                                    data-kennel-id="{{ $kennel->id }}"
                                    @can('manageKennels', \App\Modules\Hospitalization\Models\Hospitalization::class)
                                        draggable="true"
                                    @endcan
                                >
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5">
                                                <span class="text-xs font-extrabold px-1.5 py-0.5 rounded-md shrink-0" style="background: var(--surface-card); color: var(--text-primary);">{{ $kennel->code }}</span>
                                                <span class="text-xs font-bold truncate" title="{{ $kennel->name }}">{{ $kennel->name }}</span>
                                            </div>
                                            <p class="text-[11px] mt-1" style="color: var(--text-muted);">
                                                Tamaño: <strong class="uppercase">{{ $kennel->size }}</strong> · ${{ number_format((float) $kennel->daily_rate, 2) }}/día
                                            </p>
                                        </div>
                                        <x-ui.badge :tone="$kennelTone[$kennel->status] ?? 'neutral'">
                                            {{ $kennel->statusLabel() }}
                                        </x-ui.badge>
                                    </div>

                                    @if($kennel->status === 'occupied')
                                        <div class="rounded-lg border px-2.5 py-2 space-y-1" style="background: var(--surface-card); border-color: var(--border-subtle);">
                                            @if($kennel->activeHospitalization)
                                                <div class="flex items-center justify-between gap-2">
                                                    <div class="min-w-0">
                                                        <p class="text-xs font-bold truncate">{{ $kennel->activeHospitalization->patient?->name ?? 'Paciente internado' }}</p>
                                                        <p class="text-[10.5px]" style="color: var(--text-muted);">{{ $kennel->activeHospitalization->admission_number }}</p>
                                                    </div>
                                                    <a
                                                        href="{{ route('app.hospitalization.show', $kennel->activeHospitalization) }}"
                                                        class="text-[11px] font-bold shrink-0 hover:underline"
                                                        style="color: var(--brand-primary-light);"
                                                    >
                                                        Monitorear →
                                                    </a>
                                                </div>
                                            @else
                                                <p class="text-[11px] font-medium" style="color: var(--brand-primary-light);">
                                                    Ocupada por paciente internado
                                                </p>
                                            @endif
                                        </div>
                                    @else
                                        <div class="space-y-2">
                                            @if($kennel->status === 'available')
                                                @can('admit', \App\Modules\Hospitalization\Models\Hospitalization::class)
                                                    <button
                                                        type="button"
                                                        onclick="openAdmitModalWithKennel('{{ $kennel->id }}')"
                                                        class="vetco-btn vetco-btn-primary w-full text-[11px] py-1.5 min-h-[32px]"
                                                    >
                                                        + Ingresar paciente aquí
                                                    </button>
                                                @endcan
                                            @endif

                                            @can('changeKennelStatus', \App\Modules\Hospitalization\Models\Hospitalization::class)
                                                <form method="POST" action="{{ route('app.hospitalization.kennels.status', $kennel) }}" class="flex items-center gap-1.5">
                                                    @csrf
                                                    @method('PATCH')
                                                    <select name="status" class="vetco-input py-1 text-[11px] min-h-[30px]" aria-label="Cambiar estado de {{ $kennel->name }}">
                                                        <option value="available" @selected($kennel->status === 'available')>Disponible</option>
                                                        <option value="cleaning" @selected($kennel->status === 'cleaning')>En Desinfección</option>
                                                        <option value="maintenance" @selected($kennel->status === 'maintenance')>Mantenimiento</option>
                                                    </select>
                                                    <button type="submit" class="vetco-btn vetco-btn-outline text-[11px] py-1 px-2.5 min-h-[30px]">
                                                        Guardar
                                                    </button>
                                                </form>
                                            @endcan
                                        </div>
                                    @endif

                                    @can('manageKennels', \App\Modules\Hospitalization\Models\Hospitalization::class)
                                        <div class="pt-2 border-t flex items-center justify-between gap-1.5" style="border-color: var(--border-subtle);">
                                            <div class="flex items-center gap-1">
                                                <button
                                                    type="button"
                                                    onclick="moveKennelCard(this, -1)"
                                                    class="h-7 w-7 rounded-lg border text-xs font-bold transition hover:opacity-80"
                                                    style="border-color: var(--border-subtle); background: var(--surface-card); color: var(--text-secondary);"
                                                    title="Mover antes"
                                                    aria-label="Mover {{ $kennel->name }} antes"
                                                >←</button>
                                                <button
                                                    type="button"
                                                    onclick="moveKennelCard(this, 1)"
                                                    class="h-7 w-7 rounded-lg border text-xs font-bold transition hover:opacity-80"
                                                    style="border-color: var(--border-subtle); background: var(--surface-card); color: var(--text-secondary);"
                                                    title="Mover después"
                                                    aria-label="Mover {{ $kennel->name }} después"
                                                >→</button>
                                            </div>

                                            <div class="flex items-center gap-1.5">
                                                <button
                                                    type="button"
                                                    onclick="openEditKennelModal(this)"
                                                    data-action="{{ route('app.hospitalization.kennels.update', $kennel) }}"
                                                    data-code="{{ $kennel->code }}"
                                                    data-name="{{ $kennel->name }}"
                                                    data-ward="{{ $kennel->ward }}"
                                                    data-size="{{ $kennel->size }}"
                                                    data-daily-rate="{{ number_format((float) $kennel->daily_rate, 2, '.', '') }}"
                                                    class="text-[11px] font-semibold px-2 py-1 rounded-lg border transition hover:opacity-80"
                                                    style="border-color: var(--border-subtle); background: var(--surface-card); color: var(--text-primary);"
                                                >
                                                    Editar
                                                </button>

                                                @if($kennel->status !== 'occupied')
                                                    <form
                                                        method="POST"
                                                        action="{{ route('app.hospitalization.kennels.destroy', $kennel) }}"
                                                        data-confirm="¿Eliminar la jaula {{ $kennel->code }} ({{ $kennel->name }}) del mapa? Podrás volver a usar ese código más adelante."
                                                    >
                                                        @csrf
                                                        @method('DELETE')
                                                        <button
                                                            type="submit"
                                                            class="text-[11px] font-semibold px-2 py-1 rounded-lg border transition hover:opacity-80"
                                                            style="border-color: var(--status-danger); color: var(--status-danger); background: var(--status-danger-bg);"
                                                        >
                                                            Eliminar
                                                        </button>
                                                    </form>
                                                @else
                                                    <button
                                                        type="button"
                                                        disabled
                                                        class="text-[11px] font-semibold px-2 py-1 rounded-lg border opacity-40 cursor-not-allowed"
                                                        style="border-color: var(--border-subtle); color: var(--text-muted);"
                                                        title="Libera o egresa al paciente antes de eliminar esta jaula"
                                                    >
                                                        Eliminar
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    @endcan
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <!-- Listado Tabulado de Hospitalizaciones -->
    <section class="vetco-card overflow-hidden">
        <div class="p-4 sm:p-5 border-b flex flex-wrap items-center justify-between gap-3" style="border-color: var(--border-subtle);">
            <div>
                <h2 class="text-sm font-extrabold">Expedientes de Hospitalización</h2>
                <p class="text-xs" style="color: var(--text-muted);">Ordenados automáticamente por nivel de triage (Crítico → Reservado → Estable).</p>
            </div>
            <div class="flex flex-wrap items-center gap-1.5">
                @foreach($filterOptions as $stKey => $stLabel)
                    <a
                        href="{{ route('app.hospitalization.index', ['status' => $stKey]) }}"
                        class="px-3 py-1.5 rounded-lg text-xs font-semibold transition border"
                        style="{{ $statusFilter === $stKey
                            ? 'background: var(--brand-primary); color: #fff; border-color: var(--brand-primary);'
                            : 'background: var(--surface-subtle); color: var(--text-secondary); border-color: var(--border-subtle);' }}"
                    >
                        {{ $stLabel }}
                    </a>
                @endforeach
            </div>
        </div>

        @if($hospitalizations->isEmpty())
            <div class="p-6">
                <x-ui.empty-state
                    title="No hay pacientes en este filtro"
                    description="Registra un nuevo ingreso hospitalario o cambia el filtro de estado."
                    icon="hospital"
                />
            </div>
        @else
            <!-- Tabla Desktop -->
            <div class="hidden lg:block overflow-x-auto">
                <table class="vetco-table">
                    <thead>
                        <tr>
                            <th>Ingreso / Paciente</th>
                            <th>Triage</th>
                            <th>Jaula / Área</th>
                            <th>Motivo y Médico</th>
                            <th>Dosis Pend.</th>
                            <th>Estado</th>
                            <th class="text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($hospitalizations as $hosp)
                            <tr>
                                <td>
                                    <div class="font-bold text-xs" style="color: var(--brand-primary-light);">{{ $hosp->admission_number }}</div>
                                    <div class="font-bold text-sm">{{ $hosp->patient?->name }}</div>
                                    <div class="text-[11px]" style="color: var(--text-muted);">
                                        {{ $hosp->owner?->full_name }} · {{ $hosp->admitted_at?->format('d/m/Y H:i') }}
                                    </div>
                                </td>
                                <td>
                                    <x-ui.badge :tone="$triageTone[$hosp->triage_level] ?? 'neutral'">
                                        {{ $hosp->triageLabel() }}
                                    </x-ui.badge>
                                </td>
                                <td>
                                    @if($hosp->kennel)
                                        <div class="text-xs font-bold">{{ $hosp->kennel->code }} — {{ $hosp->kennel->name }}</div>
                                        <div class="text-[11px]" style="color: var(--text-muted);">{{ $hosp->kennel->wardLabel() }}</div>
                                    @else
                                        <span class="text-xs" style="color: var(--text-muted);">Sin jaula</span>
                                    @endif
                                </td>
                                <td class="max-w-xs">
                                    <div class="text-xs truncate" title="{{ $hosp->admission_reason }}">{{ $hosp->admission_reason }}</div>
                                    <div class="text-[11px]" style="color: var(--text-muted);">MVZ: {{ $hosp->attendingVet?->name ?? '—' }}</div>
                                </td>
                                <td>
                                    @if($hosp->pending_meds_count > 0)
                                        <x-ui.badge tone="warning">{{ $hosp->pending_meds_count }} por aplicar</x-ui.badge>
                                    @else
                                        <span class="text-xs" style="color: var(--text-muted);">Al día</span>
                                    @endif
                                </td>
                                <td>
                                    <x-ui.badge :tone="$statusTone[$hosp->status] ?? 'neutral'">
                                        {{ $hosp->statusLabel() }}
                                    </x-ui.badge>
                                </td>
                                <td class="text-right">
                                    <a href="{{ route('app.hospitalization.show', $hosp) }}" class="vetco-btn vetco-btn-primary text-xs py-1.5 px-3 min-h-[34px]">
                                        Monitorear
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Tarjetas Móvil / Tablet -->
            <div class="lg:hidden divide-y" style="border-color: var(--border-subtle);">
                @foreach($hospitalizations as $hosp)
                    <div class="p-4 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <span class="text-[11px] font-bold" style="color: var(--brand-primary-light);">{{ $hosp->admission_number }}</span>
                                <h3 class="text-sm font-extrabold">{{ $hosp->patient?->name }}</h3>
                                <p class="text-xs" style="color: var(--text-muted);">{{ $hosp->owner?->full_name }}</p>
                            </div>
                            <div class="flex flex-col items-end gap-1">
                                <x-ui.badge :tone="$triageTone[$hosp->triage_level] ?? 'neutral'">{{ $hosp->triageLabel() }}</x-ui.badge>
                                <x-ui.badge :tone="$statusTone[$hosp->status] ?? 'neutral'">{{ $hosp->statusLabel() }}</x-ui.badge>
                            </div>
                        </div>
                        <p class="text-xs" style="color: var(--text-secondary);">{{ \Illuminate\Support\Str::limit($hosp->admission_reason, 120) }}</p>
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1 text-[11px]" style="color: var(--text-muted);">
                            <span>Jaula: <strong style="color: var(--text-primary);">{{ $hosp->kennel ? $hosp->kennel->code : 'N/A' }}</strong> · MVZ {{ $hosp->attendingVet?->name }}</span>
                            @if($hosp->pending_meds_count > 0)
                                <x-ui.badge tone="warning">{{ $hosp->pending_meds_count }} dosis pend.</x-ui.badge>
                            @endif
                        </div>
                        <a href="{{ route('app.hospitalization.show', $hosp) }}" class="vetco-btn vetco-btn-primary w-full text-xs">
                            Abrir Hoja de Evolución
                        </a>
                    </div>
                @endforeach
            </div>

            @if($hospitalizations->hasPages())
                <div class="p-4 border-t" style="border-color: var(--border-subtle);">
                    {{ $hospitalizations->links() }}
                </div>
            @endif
        @endif
    </section>
</div>

<!-- MODAL: NUEVO INGRESO HOSPITALARIO -->
@can('admit', \App\Modules\Hospitalization\Models\Hospitalization::class)
<dialog id="modal-admit" class="vetco-dialog max-w-2xl w-[calc(100%-2rem)]">
    <form method="POST" action="{{ route('app.hospitalization.store') }}" class="p-5 sm:p-6 space-y-4">
        @csrf
        <div class="flex items-center justify-between gap-2 pb-3 border-b" style="border-color: var(--border-subtle);">
            <div>
                <h3 class="text-base font-extrabold">Registrar Ingreso Hospitalario</h3>
                <p class="text-xs" style="color: var(--text-muted);">La jaula seleccionada se marcará como ocupada automáticamente.</p>
            </div>
            <button type="button" onclick="document.getElementById('modal-admit').close()" class="h-8 w-8 rounded-lg border text-xs" style="border-color: var(--border-subtle);">✕</button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            <div class="sm:col-span-2">
                <label for="admit-patient-select-search" class="vetco-label">Paciente *</label>
                <x-ui.searchable-select
                    id="admit-patient-select"
                    name="patient_id"
                    :remote-url="route('app.patients.search')"
                    :selected="$preselectedPatientId"
                    :selected-label="$preselectedPatientLabel"
                    placeholder="Escribe nombre del paciente, especie, raza o propietario..."
                    empty-text="No se encontraron pacientes con esa búsqueda."
                    :required="true"
                />
            </div>

            <div>
                <label class="vetco-label">Jaula / Cama disponible</label>
                <select id="admit-kennel-select" name="kennel_id" class="vetco-input">
                    <option value="">Sin asignar por ahora</option>
                    @foreach($availableKennels as $k)
                        <option value="{{ $k->id }}">{{ $k->code }} — {{ $k->name }} ({{ $k->wardLabel() }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="vetco-label">Nivel de Triage *</label>
                <select name="triage_level" required class="vetco-input">
                    @foreach($triageOptions as $tKey => $tLabel)
                        <option value="{{ $tKey }}">{{ $tLabel }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="vetco-label">Médico Responsable *</label>
                <select name="attending_vet_id" required class="vetco-input">
                    @foreach($veterinarians as $vet)
                        <option value="{{ $vet->id }}" @selected(auth()->id() === $vet->id)>{{ $vet->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="vetco-label">Alta Estimada (opcional)</label>
                <input type="datetime-local" name="expected_discharge_at" class="vetco-input">
            </div>

            <div class="sm:col-span-2">
                <label class="vetco-label">Motivo de Ingreso y Diagnóstico Presuntivo *</label>
                <textarea name="admission_reason" rows="3" required minlength="3" class="vetco-input" placeholder="Ej. Deshidratación moderada por gastroenteritis, requiere fluidoterapia IV y observación 24h..."></textarea>
            </div>

            <div class="sm:col-span-2">
                <label class="vetco-label">Indicaciones de Dieta / Manejo Especial</label>
                <textarea name="diet_instructions" rows="2" class="vetco-input" placeholder="Ej. Ayuno 12h, luego dieta blanda gastrointestinal en tomas pequeñas..."></textarea>
            </div>

            <div class="sm:col-span-2 pt-1">
                <x-ui.toggle
                    name="is_shared_with_owner"
                    label="Permitir compartir avances autorizados con el propietario"
                    hint="Solo las hojas de evolución marcadas explícitamente se mostrarán en el portal."
                />
            </div>
        </div>

        <div class="flex items-center justify-end gap-2 pt-3 border-t" style="border-color: var(--border-subtle);">
            <button type="button" onclick="document.getElementById('modal-admit').close()" class="vetco-btn vetco-btn-outline text-xs">Cancelar</button>
            <button type="submit" class="vetco-btn vetco-btn-primary text-xs" data-loading-text="Registrando ingreso...">Confirmar Ingreso</button>
        </div>
    </form>
</dialog>
@endcan

<!-- MODALES: GESTIÓN DE MAPA DE JAULAS -->
@can('manageKennels', \App\Modules\Hospitalization\Models\Hospitalization::class)
<dialog id="modal-kennel" class="vetco-dialog max-w-lg w-[calc(100%-2rem)]">
    <form method="POST" action="{{ route('app.hospitalization.kennels.store') }}" class="p-5 sm:p-6 space-y-4">
        @csrf
        <div class="flex items-center justify-between gap-2 pb-3 border-b" style="border-color: var(--border-subtle);">
            <div>
                <h3 class="text-base font-extrabold">Nueva Jaula / Cama</h3>
                <p class="text-xs" style="color: var(--text-muted);">Disponible de inmediato en la sucursal activa.</p>
            </div>
            <button type="button" onclick="document.getElementById('modal-kennel').close()" class="h-8 w-8 rounded-lg border text-xs" style="border-color: var(--border-subtle);">✕</button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            <div>
                <label class="vetco-label">Código *</label>
                <input type="text" name="code" required maxlength="30" class="vetco-input uppercase" placeholder="Ej. UCI-01">
            </div>
            <div>
                <label class="vetco-label">Nombre *</label>
                <input type="text" name="name" required maxlength="100" class="vetco-input" placeholder="Ej. Cuna Térmica 1">
            </div>
            <div>
                <label class="vetco-label">Área / Pabellón *</label>
                <select name="ward" required class="vetco-input">
                    @foreach($wardLabels as $wKey => $wLabel)
                        <option value="{{ $wKey }}">{{ $wLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="vetco-label">Tamaño *</label>
                <select name="size" required class="vetco-input">
                    @foreach($kennelSizes as $sKey => $sLabel)
                        <option value="{{ $sKey }}" @selected($sKey === 'medium')>{{ $sLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="vetco-label">Tarifa diaria sugerida (MXN) *</label>
                <input type="number" name="daily_rate" step="any" min="0" value="450.00" required class="vetco-input">
            </div>
        </div>

        <div class="flex items-center justify-end gap-2 pt-3 border-t" style="border-color: var(--border-subtle);">
            <button type="button" onclick="document.getElementById('modal-kennel').close()" class="vetco-btn vetco-btn-outline text-xs">Cancelar</button>
            <button type="submit" class="vetco-btn vetco-btn-primary text-xs" data-loading-text="Guardando...">Crear Jaula</button>
        </div>
    </form>
</dialog>

<dialog id="modal-edit-kennel" class="vetco-dialog max-w-lg w-[calc(100%-2rem)]">
    <form id="form-edit-kennel" method="POST" action="" class="p-5 sm:p-6 space-y-4">
        @csrf
        @method('PUT')
        <div class="flex items-center justify-between gap-2 pb-3 border-b" style="border-color: var(--border-subtle);">
            <div>
                <h3 class="text-base font-extrabold">Editar Jaula / Cama</h3>
                <p class="text-xs" style="color: var(--text-muted);">Actualiza el código, nombre, pabellón, tamaño o tarifa.</p>
            </div>
            <button type="button" onclick="document.getElementById('modal-edit-kennel').close()" class="h-8 w-8 rounded-lg border text-xs" style="border-color: var(--border-subtle);">✕</button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            <div>
                <label class="vetco-label">Código *</label>
                <input id="edit-kennel-code" type="text" name="code" required maxlength="30" class="vetco-input uppercase">
            </div>
            <div>
                <label class="vetco-label">Nombre *</label>
                <input id="edit-kennel-name" type="text" name="name" required maxlength="100" class="vetco-input">
            </div>
            <div>
                <label class="vetco-label">Área / Pabellón *</label>
                <select id="edit-kennel-ward" name="ward" required class="vetco-input">
                    @foreach($wardLabels as $wKey => $wLabel)
                        <option value="{{ $wKey }}">{{ $wLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="vetco-label">Tamaño *</label>
                <select id="edit-kennel-size" name="size" required class="vetco-input">
                    @foreach($kennelSizes as $sKey => $sLabel)
                        <option value="{{ $sKey }}">{{ $sLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="vetco-label">Tarifa diaria sugerida (MXN) *</label>
                <input id="edit-kennel-rate" type="number" name="daily_rate" step="any" min="0" required class="vetco-input">
            </div>
        </div>

        <div class="flex items-center justify-end gap-2 pt-3 border-t" style="border-color: var(--border-subtle);">
            <button type="button" onclick="document.getElementById('modal-edit-kennel').close()" class="vetco-btn vetco-btn-outline text-xs">Cancelar</button>
            <button type="submit" class="vetco-btn vetco-btn-primary text-xs" data-loading-text="Actualizando...">Guardar Cambios</button>
        </div>
    </form>
</dialog>
@endcan

<script>
    function openAdmitModalWithKennel(kennelId) {
        const dialog = document.getElementById('modal-admit');
        const kennelSelect = document.getElementById('admit-kennel-select');
        if (kennelSelect) {
            kennelSelect.value = kennelId || '';
        }
        dialog?.showModal();
    }

    function openEditKennelModal(btn) {
        const form = document.getElementById('form-edit-kennel');
        const dialog = document.getElementById('modal-edit-kennel');
        if (!form || !dialog) return;

        form.action = btn.dataset.action || '';
        document.getElementById('edit-kennel-code').value = btn.dataset.code || '';
        document.getElementById('edit-kennel-name').value = btn.dataset.name || '';
        document.getElementById('edit-kennel-ward').value = btn.dataset.ward || 'general';
        document.getElementById('edit-kennel-size').value = btn.dataset.size || 'medium';
        document.getElementById('edit-kennel-rate').value = btn.dataset.dailyRate || '0.00';

        dialog.showModal();
    }

    async function persistKennelOrder(grid) {
        const ward = grid.dataset.kennelWardGrid;
        const url = grid.dataset.reorderUrl;
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        const order = Array.from(grid.querySelectorAll('[data-kennel-card]'))
            .map((card) => Number(card.dataset.kennelId))
            .filter((id) => Number.isInteger(id) && id > 0);

        if (!ward || !url || !csrf || order.length === 0) return;

        const feedback = document.getElementById('kennel-reorder-feedback');
        try {
            const response = await fetch(url, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({ ward, order }),
            });

            if (response.ok && feedback) {
                feedback.style.background = 'var(--status-ok-bg)';
                feedback.style.color = 'var(--status-ok)';
                feedback.textContent = 'Orden guardado';
                feedback.classList.remove('hidden');
                clearTimeout(window.__kennelOrderTimer);
                window.__kennelOrderTimer = setTimeout(() => feedback.classList.add('hidden'), 2200);
            } else if (feedback) {
                feedback.style.background = 'var(--status-danger-bg)';
                feedback.style.color = 'var(--status-danger)';
                feedback.textContent = response.status === 419 ? 'Sesión expirada; recarga la página.' : 'No se pudo guardar el orden.';
                feedback.classList.remove('hidden');
            }
        } catch (_) {
            if (feedback) {
                feedback.style.background = 'var(--status-danger-bg)';
                feedback.style.color = 'var(--status-danger)';
                feedback.textContent = 'Error de conexión al guardar el orden.';
                feedback.classList.remove('hidden');
            }
        }
    }

    function moveKennelCard(btn, delta) {
        const card = btn.closest('[data-kennel-card]');
        const grid = card?.closest('[data-kennel-ward-grid]');
        if (!card || !grid) return;

        const cards = Array.from(grid.querySelectorAll('[data-kennel-card]'));
        const idx = cards.indexOf(card);
        const targetIdx = idx + delta;
        if (targetIdx < 0 || targetIdx >= cards.length) return;

        if (delta < 0) {
            grid.insertBefore(card, cards[targetIdx]);
        } else {
            grid.insertBefore(cards[targetIdx], card);
        }

        persistKennelOrder(grid);
    }

    document.addEventListener('DOMContentLoaded', () => {
        @if($preselectedPatientId)
            @can('admit', \App\Modules\Hospitalization\Models\Hospitalization::class)
                document.getElementById('modal-admit')?.showModal();
            @endcan
        @endif

        let draggedCard = null;
        let sourceGrid = null;

        document.querySelectorAll('[data-kennel-ward-grid]').forEach((grid) => {
            grid.querySelectorAll('[data-kennel-card][draggable="true"]').forEach((card) => {
                card.addEventListener('dragstart', (e) => {
                    draggedCard = card;
                    sourceGrid = grid;
                    card.classList.add('opacity-50');
                    if (e.dataTransfer) {
                        e.dataTransfer.effectAllowed = 'move';
                        e.dataTransfer.setData('text/plain', card.dataset.kennelId || '');
                    }
                });

                card.addEventListener('dragend', () => {
                    card.classList.remove('opacity-50');
                    draggedCard = null;
                    sourceGrid = null;
                });

                card.addEventListener('dragover', (e) => {
                    if (!draggedCard || draggedCard === card || sourceGrid !== grid) return;
                    e.preventDefault();
                });

                card.addEventListener('drop', (e) => {
                    if (!draggedCard || draggedCard === card || sourceGrid !== grid) return;
                    e.preventDefault();

                    const cards = Array.from(grid.querySelectorAll('[data-kennel-card]'));
                    const fromIdx = cards.indexOf(draggedCard);
                    const toIdx = cards.indexOf(card);
                    if (fromIdx < toIdx) {
                        grid.insertBefore(draggedCard, card.nextSibling);
                    } else {
                        grid.insertBefore(draggedCard, card);
                    }
                    persistKennelOrder(grid);
                });
            });
        });
    });
</script>
@endsection
