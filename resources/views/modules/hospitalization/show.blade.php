@extends('layouts.app')

@section('title', 'Hospitalización '.$hospitalization->admission_number)
@section('page_title', 'Hospitalización · '.$hospitalization->admission_number)

@section('content')
<div class="space-y-6">
    <x-ui.page-header
        :title="$hospitalization->patient?->name.' — '.$hospitalization->admission_number"
        :subtitle="'Propietario: '.$hospitalization->owner?->full_name.' · MVZ: '.($hospitalization->attendingVet?->name ?? '—')"
    >
        <x-slot:actions>
            @can('billing.invoices.create')
                <a href="{{ route('app.billing.pos.index', ['hospitalization_id' => $hospitalization->id]) }}" class="vetco-btn vetco-btn-primary text-xs">
                    Cobrar en POS
                </a>
            @endcan
            @if($hospitalization->patient)
                <a href="{{ route('app.patients.show', $hospitalization->patient) }}" class="vetco-btn vetco-btn-outline text-xs">
                    Expediente Paciente
                </a>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Resumen Clínico de Ingreso -->
    <section class="vetco-card p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.badge :tone="$triageTone[$hospitalization->triage_level] ?? 'neutral'">
                    Triage: {{ $hospitalization->triageLabel() }}
                </x-ui.badge>
                <x-ui.badge :tone="$statusTone[$hospitalization->status] ?? 'neutral'">
                    {{ $hospitalization->statusLabel() }}
                </x-ui.badge>
                @if($hospitalization->kennel)
                    <x-ui.badge tone="info">
                        Jaula {{ $hospitalization->kennel->code }} ({{ $hospitalization->kennel->wardLabel() }})
                    </x-ui.badge>
                @else
                    <x-ui.badge tone="warning">
                        Sin jaula asignada
                    </x-ui.badge>
                @endif
                @if($isAdmitted)
                    @can('admit', \App\Modules\Hospitalization\Models\Hospitalization::class)
                        <button
                            type="button"
                            onclick="document.getElementById('modal-assign-kennel').showModal()"
                            class="vetco-btn vetco-btn-outline text-[11px] py-1 px-2.5 min-h-[28px]"
                        >
                            {{ $hospitalization->kennel ? 'Cambiar / Liberar Jaula' : '+ Asignar Jaula' }}
                        </button>
                    @endcan
                @endif
            </div>
            <div class="text-xs" style="color: var(--text-muted);">
                Ingreso: <strong style="color: var(--text-primary);">{{ $hospitalization->admitted_at?->format('d/m/Y H:i') }}</strong>
                @if($hospitalization->expected_discharge_at)
                    · Alta est.: <strong style="color: var(--text-primary);">{{ $hospitalization->expected_discharge_at->format('d/m/Y H:i') }}</strong>
                @endif
                @if($hospitalization->discharged_at)
                    · Egreso: <strong style="color: var(--status-ok);">{{ $hospitalization->discharged_at->format('d/m/Y H:i') }}</strong>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t" style="border-color: var(--border-subtle);">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider mb-1" style="color: var(--text-muted);">Motivo de Ingreso</p>
                <p class="text-sm whitespace-pre-line">{{ $hospitalization->admission_reason }}</p>
            </div>
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider mb-1" style="color: var(--text-muted);">Dieta e Indicaciones</p>
                <p class="text-sm whitespace-pre-line" style="color: var(--text-secondary);">{{ $hospitalization->diet_instructions ?: 'Sin indicaciones especiales de dieta.' }}</p>
            </div>
        </div>

        @if($hospitalization->discharge_summary)
            <div class="rounded-xl border p-3.5" style="background: var(--status-ok-bg); border-color: var(--status-ok);">
                <p class="text-[11px] font-bold uppercase tracking-wider mb-1" style="color: var(--status-ok);">Resumen de Egreso</p>
                <p class="text-sm whitespace-pre-line">{{ $hospitalization->discharge_summary }}</p>
            </div>
        @endif
    </section>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        <!-- COLUMNA IZQUIERDA (7 cols): HOJA DE EVOLUCIÓN / FLOWSHEET -->
        <div class="xl:col-span-7 space-y-5">
            @if($isAdmitted)
                @can('manageFlowsheet', $hospitalization)
                    <form method="POST" action="{{ route('app.hospitalization.flowsheet.store', $hospitalization) }}" class="vetco-card p-5 space-y-4">
                        @csrf
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <h2 class="text-sm font-extrabold">Nuevo Registro de Evolución (Flowsheet)</h2>
                                <p class="text-xs" style="color: var(--text-muted);">Captura constantes vitales, dolor y observaciones del turno.</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            <div>
                                <label class="vetco-label">Temp (°C)</label>
                                <input type="number" step="any" min="30" max="45" name="temperature" class="vetco-input" placeholder="38.5">
                            </div>
                            <div>
                                <label class="vetco-label">FC (lpm)</label>
                                <input type="number" min="10" max="350" name="heart_rate" class="vetco-input" placeholder="100">
                            </div>
                            <div>
                                <label class="vetco-label">FR (rpm)</label>
                                <input type="number" min="4" max="200" name="respiratory_rate" class="vetco-input" placeholder="24">
                            </div>
                            <div>
                                <label class="vetco-label">Dolor (0–10)</label>
                                <input type="number" min="0" max="10" name="pain_score" class="vetco-input" placeholder="0">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-center">
                            <div>
                                <label class="vetco-label">Apetito</label>
                                <select name="appetite" class="vetco-input">
                                    <option value="">Sin dato</option>
                                    @foreach($appetiteLabels as $aKey => $aLabel)
                                        <option value="{{ $aKey }}">{{ $aLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="flex flex-wrap items-center gap-4 pt-2 sm:pt-5">
                                <label class="inline-flex items-center gap-2 text-xs font-semibold cursor-pointer">
                                    <input type="checkbox" name="urination" value="1" class="rounded"> Orinó
                                </label>
                                <label class="inline-flex items-center gap-2 text-xs font-semibold cursor-pointer">
                                    <input type="checkbox" name="defecation" value="1" class="rounded"> Defecó
                                </label>
                                <label class="inline-flex items-center gap-2 text-xs font-semibold cursor-pointer" style="color: var(--status-danger);">
                                    <input type="checkbox" name="vomiting" value="1" class="rounded"> Vómito
                                </label>
                            </div>
                        </div>

                        <div>
                            <label class="vetco-label">Observaciones de Enfermería / Médico</label>
                            <textarea name="observations" rows="2" class="vetco-input" placeholder="Estado de hidratación, respuesta a analgésicos, actitud..."></textarea>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                            <x-ui.toggle name="is_shared_with_owner" label="Compartir este avance en el Portal" />
                            <button type="submit" class="vetco-btn vetco-btn-primary text-xs" data-loading-text="Guardando...">
                                Guardar Monitoreo
                            </button>
                        </div>
                    </form>
                @endcan
            @endif

            <!-- Historial Flowsheet -->
            <section class="vetco-card overflow-hidden">
                <div class="p-4 sm:p-5 border-b flex items-center justify-between" style="border-color: var(--border-subtle);">
                    <h2 class="text-sm font-extrabold">Historial de Evolución ({{ $hospitalization->flowsheets->count() }})</h2>
                </div>

                @if($hospitalization->flowsheets->isEmpty())
                    <div class="p-6">
                        <x-ui.empty-state
                            title="Sin registros de evolución"
                            description="Aún no se han capturado constantes vitales para este paciente."
                            icon="activity"
                        />
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="vetco-table">
                            <thead>
                                <tr>
                                    <th>Fecha / Autor</th>
                                    <th>Vitales</th>
                                    <th>Dolor / Apetito</th>
                                    <th>Signos</th>
                                    <th>Observaciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($hospitalization->flowsheets as $row)
                                    <tr>
                                        <td class="whitespace-nowrap">
                                            <div class="text-xs font-bold">{{ $row->recorded_at?->format('d/m H:i') }}</div>
                                            <div class="text-[11px]" style="color: var(--text-muted);">{{ $row->author?->name ?? 'Sistema' }}</div>
                                        </td>
                                        <td class="whitespace-nowrap text-xs">
                                            <div>T: <strong>{{ $row->temperature ? $row->temperature.'°C' : '—' }}</strong></div>
                                            <div class="text-[11px]" style="color: var(--text-muted);">
                                                FC: {{ $row->heart_rate ?? '—' }} · FR: {{ $row->respiratory_rate ?? '—' }}
                                            </div>
                                        </td>
                                        <td class="whitespace-nowrap text-xs">
                                            <div>Dolor: <strong>{{ $row->pain_score !== null ? $row->pain_score.'/10' : '—' }}</strong></div>
                                            <div class="text-[11px]" style="color: var(--text-muted);">{{ $appetiteLabels[$row->appetite] ?? '—' }}</div>
                                        </td>
                                        <td>
                                            <div class="flex flex-wrap gap-1">
                                                @if($row->urination)<x-ui.badge tone="info">Orina</x-ui.badge>@endif
                                                @if($row->defecation)<x-ui.badge tone="success">Heces</x-ui.badge>@endif
                                                @if($row->vomiting)<x-ui.badge tone="danger">Vómito</x-ui.badge>@endif
                                                @if(! $row->urination && ! $row->defecation && ! $row->vomiting)
                                                    <span class="text-xs" style="color: var(--text-muted);">—</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="text-xs max-w-xs">
                                            {{ $row->observations ?: '—' }}
                                            @if($row->is_shared_with_owner)
                                                <div class="mt-1"><x-ui.badge tone="primary">Visible en Portal</x-ui.badge></div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>

        <!-- COLUMNA DERECHA (5 cols): PLAN DE MEDICACIÓN + EGRESO -->
        <div class="xl:col-span-5 space-y-5">
            <!-- Plan de Medicación -->
            <section class="vetco-card p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-extrabold">Plan de Medicación Hospitalaria</h2>
                        <p class="text-xs" style="color: var(--text-muted);">Dosis programadas y registro de aplicación con sello de hora.</p>
                    </div>
                </div>

                @if($isAdmitted)
                    @can('administerMeds', $hospitalization)
                        <form method="POST" action="{{ route('app.hospitalization.meds.store', $hospitalization) }}" class="rounded-xl border p-3.5 space-y-3" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                            @csrf
                            <p class="text-xs font-bold">Programar Nueva Dosis</p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <div class="sm:col-span-2">
                                    <input type="text" name="medication_name" required maxlength="180" class="vetco-input text-xs" placeholder="Medicamento (ej. Maropitant / Cefalexina)">
                                </div>
                                <div>
                                    <input type="text" name="dosage" required maxlength="100" class="vetco-input text-xs" placeholder="Dosis (ej. 1.2 ml)">
                                </div>
                                <div>
                                    <input type="text" name="route" maxlength="60" class="vetco-input text-xs" placeholder="Vía (IV, SC, IM, PO)">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="vetco-label text-[11px]">Hora programada *</label>
                                    <input type="datetime-local" name="scheduled_at" required value="{{ $defaultScheduledAt }}" class="vetco-input text-xs">
                                </div>
                                <div class="sm:col-span-2">
                                    <input type="text" name="notes" maxlength="255" class="vetco-input text-xs" placeholder="Notas (ej. diluir en 5ml SSF)">
                                </div>
                            </div>
                            <button type="submit" class="vetco-btn vetco-btn-primary w-full text-xs" data-loading-text="Programando...">
                                + Agregar al Plan
                            </button>
                        </form>
                    @endcan
                @endif

                <div class="space-y-2.5">
                    @forelse($hospitalization->medications as $med)
                        <div class="rounded-xl border p-3.5 space-y-2" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="text-xs font-extrabold">{{ $med->medication_name }}</div>
                                    <div class="text-[11px]" style="color: var(--text-secondary);">
                                        {{ $med->dosage }} @if($med->route)· Vía {{ $med->route }}@endif
                                    </div>
                                </div>
                                @if($med->status === 'administered')
                                    <x-ui.badge tone="success">Aplicada</x-ui.badge>
                                @elseif($med->status === 'scheduled')
                                    <x-ui.badge tone="warning">Pendiente</x-ui.badge>
                                @else
                                    <x-ui.badge tone="neutral">{{ ucfirst($med->status) }}</x-ui.badge>
                                @endif
                            </div>

                            <div class="text-[11px] flex flex-wrap items-center justify-between gap-2" style="color: var(--text-muted);">
                                <span>Prog: <strong>{{ $med->scheduled_at?->format('d/m H:i') }}</strong></span>
                                @if($med->administered_at)
                                    <span style="color: var(--status-ok);">Aplicada {{ $med->administered_at->format('d/m H:i') }} ({{ $med->administrator?->name }})</span>
                                @endif
                            </div>

                            @if($med->notes)
                                <p class="text-[11px]" style="color: var(--text-muted);">{{ $med->notes }}</p>
                            @endif

                            @if($isAdmitted && $med->status === 'scheduled')
                                @can('administerMeds', $hospitalization)
                                    <form method="POST" action="{{ route('app.hospitalization.meds.administer', [$hospitalization, $med]) }}">
                                        @csrf
                                        <button type="submit" class="vetco-btn vetco-btn-outline w-full text-xs min-h-[34px]" data-loading-text="Registrando...">
                                            ✓ Marcar Dosis Aplicada Ahora
                                        </button>
                                    </form>
                                @endcan
                            @endif
                        </div>
                    @empty
                        <p class="text-xs text-center py-4" style="color: var(--text-muted);">No hay medicamentos programados todavía.</p>
                    @endforelse
                </div>
            </section>

            <!-- Egreso / Alta Hospitalaria -->
            @if($isAdmitted)
                @can('discharge', $hospitalization)
                    <form
                        method="POST"
                        action="{{ route('app.hospitalization.discharge', $hospitalization) }}"
                        data-confirm="¿Confirmar el egreso hospitalario de {{ $hospitalization->patient?->name }}? La jaula pasará automáticamente a desinfección."
                        class="vetco-card p-5 space-y-3.5"
                    >
                        @csrf
                        <div>
                            <h2 class="text-sm font-extrabold">Autorizar Egreso / Alta</h2>
                            <p class="text-xs" style="color: var(--text-muted);">Al egresar, la jaula asignada cambiará a estado de desinfección.</p>
                        </div>

                        <div>
                            <label class="vetco-label">Tipo de Egreso *</label>
                            <select name="status" required class="vetco-input text-xs">
                                <option value="discharged">Alta Médica (a casa)</option>
                                <option value="referred">Referido a otro centro</option>
                                <option value="deceased">Fallecimiento</option>
                            </select>
                        </div>

                        <div>
                            <label class="vetco-label">Resumen de Alta / Indicaciones para casa</label>
                            <textarea name="discharge_summary" rows="3" class="vetco-input text-xs" placeholder="Estado al alta, medicamentos en casa, signos de alarma y cita de revisión..."></textarea>
                        </div>

                        <button type="submit" class="vetco-btn vetco-btn-primary w-full text-xs" data-loading-text="Procesando egreso...">
                            Registrar Egreso Hospitalario
                        </button>
                    </form>
                @endcan
            @endif
        </div>
    </div>
</div>

<!-- MODAL: ASIGNAR / CAMBIAR JAULA -->
@if($isAdmitted)
    @can('admit', \App\Modules\Hospitalization\Models\Hospitalization::class)
        <dialog id="modal-assign-kennel" class="vetco-dialog max-w-md w-[calc(100%-2rem)]">
            <form method="POST" action="{{ route('app.hospitalization.kennel.assign', $hospitalization) }}" class="p-5 sm:p-6 space-y-4">
                @csrf
                @method('PATCH')
                <div class="flex items-center justify-between gap-2 pb-3 border-b" style="border-color: var(--border-subtle);">
                    <div>
                        <h3 class="text-base font-extrabold">{{ $hospitalization->kennel ? 'Cambiar o Liberar Jaula' : 'Asignar Jaula al Paciente' }}</h3>
                        <p class="text-xs" style="color: var(--text-muted);">
                            @if($hospitalization->kennel)
                                Jaula actual: <strong>{{ $hospitalization->kennel->code }} — {{ $hospitalization->kennel->name }}</strong>
                            @else
                                Selecciona una jaula disponible de esta sucursal.
                            @endif
                        </p>
                    </div>
                    <button type="button" onclick="document.getElementById('modal-assign-kennel').close()" class="h-8 w-8 rounded-lg border text-xs" style="border-color: var(--border-subtle);">✕</button>
                </div>

                <div class="space-y-3.5">
                    <div>
                        <label class="vetco-label">Nueva Jaula / Cama</label>
                        <select name="kennel_id" class="vetco-input">
                            <option value="">Sin jaula asignada (liberar)</option>
                            @foreach($availableKennels as $k)
                                <option value="{{ $k->id }}">{{ $k->code }} — {{ $k->name }} ({{ $k->wardLabel() }})</option>
                            @endforeach
                        </select>
                        @if($availableKennels->isEmpty())
                            <p class="text-[11px] mt-1" style="color: var(--status-warn);">No hay otras jaulas disponibles en esta sucursal.</p>
                        @endif
                    </div>

                    @if($hospitalization->kennel)
                        <div>
                            <label class="vetco-label">Estado para la jaula anterior ({{ $hospitalization->kennel->code }})</label>
                            <select name="previous_kennel_status" class="vetco-input">
                                <option value="cleaning" selected>En Desinfección (recomendado)</option>
                                <option value="available">Disponible (error de captura / sin uso)</option>
                                <option value="maintenance">Mantenimiento</option>
                            </select>
                        </div>
                    @endif
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t" style="border-color: var(--border-subtle);">
                    <button type="button" onclick="document.getElementById('modal-assign-kennel').close()" class="vetco-btn vetco-btn-outline text-xs">Cancelar</button>
                    <button type="submit" class="vetco-btn vetco-btn-primary text-xs" data-loading-text="Actualizando...">Confirmar</button>
                </div>
            </form>
        </dialog>
    @endcan
@endif
@endsection
