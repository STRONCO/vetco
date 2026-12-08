@extends('layouts.app')

@section('title', $record ? 'Editar '.$record->record_number : 'Nueva Historia Clínica')
@section('page_title', $record ? 'Editar '.$record->record_number : 'Nueva Historia Clínica')

@section('content')
    @php
        $isEdit = $record !== null;
        $actionUrl = $isEdit ? route('app.clinical.update', $record) : route('app.clinical.store');
        $defaultVet = $record?->veterinarian ?? $appointment?->veterinarian ?? auth()->user();
        $tabs = [
            1 => ['short' => '1. Datos', 'title' => 'Encabezado y Paciente'],
            2 => ['short' => '2. Anamnesis', 'title' => 'Anamnésicos'],
            3 => ['short' => '3. Motivo', 'title' => 'Motivo de Consulta'],
            4 => ['short' => '4. Constantes', 'title' => 'Examen Clínico'],
            5 => ['short' => '5. Órganos', 'title' => 'Órganos y Sistemas'],
            6 => ['short' => '6. Problemas', 'title' => 'Problemas y Diferenciales'],
            7 => ['short' => '7. Exámenes', 'title' => 'Exámenes Complementarios'],
            8 => ['short' => '8. Diagnóstico', 'title' => 'Diagnóstico, Receta y Portal'],
        ];
    @endphp

    <form
        id="clinical-wizard-form"
        method="POST"
        action="{{ $actionUrl }}"
        class="clinical-sheet"
    >
        @csrf
        @if($isEdit)
            @method('PUT')
        @endif
        <input type="hidden" name="appointment_id" value="{{ old('appointment_id', $appointment?->id ?? $record?->appointment_id) }}">

        <!-- ENCABEZADO DEL DOCUMENTO (SE QUEDA ARRIBA AL HACER SCROLL) -->
        <div class="vetco-card clinical-sheet-top p-3.5 sm:p-4">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="font-mono text-xs font-extrabold px-2.5 py-1.5 rounded-xl shrink-0 border" style="background: var(--brand-primary-soft); color: var(--brand-primary-light); border-color: color-mix(in srgb, var(--brand-primary) 25%, transparent);">
                        {{ $isEdit ? $record->record_number : 'HC-'.today()->format('Y-m-d').'-NNN' }}
                    </span>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span id="wizard-patient-badge" class="text-sm font-bold truncate">
                                {{ $selectedPatient ? $selectedPatient->name.' ('.$selectedPatient->species.')' : 'Selecciona un paciente en Sección 1' }}
                            </span>
                            @if($isEdit && $record->status === 'draft')
                                <x-ui.badge tone="warning">Borrador</x-ui.badge>
                            @endif
                        </div>
                        @if($appointment)
                            <div class="text-[11px] truncate" style="color: var(--text-muted);">
                                Vinculada a cita del {{ $appointment->scheduled_start->format('d/m/Y H:i') }}
                            </div>
                        @endif
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <!-- Acciones secundarias -->
                    <div class="flex items-center gap-1.5">
                        <a href="{{ $isEdit ? route('app.clinical.show', $record) : route('app.clinical.index') }}" class="vetco-btn vetco-btn-ghost text-xs py-1.5 px-2.5 min-h-[36px]">
                            Cancelar
                        </a>
                        <button type="button" id="btn-toggle-view-all" class="vetco-btn vetco-btn-ghost text-xs py-1.5 px-2.5 min-h-[36px] inline-flex items-center gap-1.5">
                            <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                            </svg>
                            <span data-toggle-view-label>Ver todas juntas</span>
                        </button>
                    </div>

                    <span class="hidden sm:block h-5 w-px mx-0.5" style="background: var(--border-subtle);" aria-hidden="true"></span>

                    <!-- Acciones de guardado -->
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            data-save-draft
                            class="vetco-btn clinical-draft-btn text-xs py-1.5 px-3.5 min-h-[36px] inline-flex items-center gap-1.5 border font-semibold transition"
                            title="Guarda el avance actual como borrador sin necesidad de completar todas las secciones"
                        >
                            <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 3H5a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2V7l-4-4z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-8H7v8M7 3v5h8"/>
                            </svg>
                            <span>Guardar Borrador</span>
                        </button>
                        <button type="submit" data-save-finalized data-loading-text="Guardando..." class="vetco-btn vetco-btn-primary text-xs py-1.5 px-4 min-h-[36px] inline-flex items-center gap-1.5">
                            <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                            <span>Guardar Historia</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- TIRA DE PESTAÑAS DE SECCIONES 1 A 8 (STICKY SOLO EN "VER TODAS JUNTAS") -->
        <div class="vetco-card clinical-sheet-tabs p-1.5 backdrop-blur-xl">
            <div class="overflow-x-auto">
                <div class="flex items-center gap-1.5 w-fit mx-auto" role="tablist" aria-label="Secciones de historia clínica">
                    @foreach($tabs as $num => $tab)
                        <button
                            type="button"
                            role="tab"
                            data-tab-btn="{{ $num }}"
                            aria-selected="{{ $num === 1 ? 'true' : 'false' }}"
                            class="clinical-tab-btn shrink-0 px-3 py-1.5 rounded-lg text-xs font-semibold border transition flex items-center gap-1.5 cursor-pointer"
                        >
                            <span>{{ $tab['short'] }}</span>
                            @if($num === 5)
                                <span id="tab-an-indicator" class="hidden h-2 w-2 rounded-full bg-red-500" title="Hallazgos AN detectados"></span>
                            @endif
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- SECCIÓN 1 -->
        <section data-tab-panel="1" class="vetco-card p-5 sm:p-6 space-y-5">
            <div class="flex items-center justify-between border-b pb-3" style="border-color: var(--border-subtle);">
                <div>
                    <x-ui.badge tone="primary">Sección 1 de 8</x-ui.badge>
                    <h3 class="text-lg font-bold mt-1">Encabezado, Propietario y Paciente</h3>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold mb-1.5">Fecha de consulta *</label>
                    <input id="clinical-consultation-date" type="date" name="consultation_date" value="{{ old('consultation_date', $record?->consultation_date?->toDateString() ?? today()->toDateString()) }}" required class="vetco-input">
                </div>
                <div class="sm:col-span-2">
                    <label for="clinical-patient-select-search" class="block text-xs font-semibold mb-1.5">Paciente y Propietario *</label>
                    <x-ui.searchable-select
                        id="clinical-patient-select"
                        name="patient_id"
                        :remote-url="route('app.patients.search')"
                        :selected="old('patient_id', $selectedPatient?->id)"
                        :selected-label="$selectedPatientLabel"
                        placeholder="Escribe nombre del paciente, especie, raza, microchip o propietario..."
                        empty-text="No se encontraron pacientes con esa búsqueda."
                        :required="true"
                    />
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5">Peso en consulta</label>
                    <x-ui.weight-input id="clinical-weight" name="patient_weight_kg" :value="old('patient_weight_kg', $record?->patient_weight_kg ?? $selectedPatient?->current_weight_kg)" placeholder-kg="Ej. 14.500" />
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5">Estado del documento</label>
                    <select id="clinical-status-select" name="status" class="vetco-input">
                        <option value="finalized" @selected(old('status', $record?->status ?? 'finalized') === 'finalized')>Finalizada</option>
                        <option value="draft" @selected(old('status', $record?->status) === 'draft')>Borrador</option>
                    </select>
                </div>
                @if($isEdit)
                    <div>
                        <label class="block text-xs font-semibold mb-1.5">Motivo de edición (auditoría)</label>
                        <input type="text" name="change_reason" value="{{ old('change_reason') }}" class="vetco-input" placeholder="Ej. Ajuste por resultados de laboratorio">
                    </div>
                @endif
            </div>
        </section>

        <!-- SECCIÓN 2 -->
        <section data-tab-panel="2" class="hidden vetco-card p-5 sm:p-6 space-y-5">
            <div class="border-b pb-3" style="border-color: var(--border-subtle);">
                <x-ui.badge tone="primary">Sección 2 de 8</x-ui.badge>
                <h3 class="text-lg font-bold mt-1">Anamnésicos</h3>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold mb-1.5">Última Desparasitación (Fecha / Producto)</label>
                    <input type="text" name="anam_last_deworming" value="{{ old('anam_last_deworming', $record?->anam_last_deworming) }}" class="vetco-input" placeholder="Ej. 10/10/2026 - Drontal Plus">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5">Vacunas (Fecha / Marca / Lote)</label>
                    <input type="text" name="anam_vaccines" value="{{ old('anam_vaccines', $record?->anam_vaccines) }}" class="vetco-input" placeholder="Ej. 02/06/2026 - Nobivac DHPPi+RL">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5">Enfermedades Anteriores</label>
                    <textarea name="anam_previous_illnesses" rows="3" class="vetco-input">{{ old('anam_previous_illnesses', $record?->anam_previous_illnesses) }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5">Tratamientos Previos</label>
                    <textarea name="anam_previous_treatments" rows="3" class="vetco-input">{{ old('anam_previous_treatments', $record?->anam_previous_treatments) }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5">Evolución del Cuadro</label>
                    <textarea name="anam_evolution" rows="3" class="vetco-input">{{ old('anam_evolution', $record?->anam_evolution) }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5">Alimentación</label>
                    <textarea name="anam_feeding" rows="3" class="vetco-input">{{ old('anam_feeding', $record?->anam_feeding) }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5">Historia Reproductiva</label>
                    <select name="anam_reproductive_history" id="clinical-repro" class="vetco-input">
                        <option value="Sin especificar" @selected(old('anam_reproductive_history', $record?->anam_reproductive_history ?? $selectedPatient?->reproductive_status) === 'Sin especificar')>Sin especificar</option>
                        <option value="Entero" @selected(old('anam_reproductive_history', $record?->anam_reproductive_history ?? $selectedPatient?->reproductive_status) === 'Entero')>Entero</option>
                        <option value="Esterilizado" @selected(old('anam_reproductive_history', $record?->anam_reproductive_history ?? $selectedPatient?->reproductive_status) === 'Esterilizado')>Esterilizado</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold mb-1.5">Último Celo</label>
                        <input type="text" name="anam_last_heat" value="{{ old('anam_last_heat', $record?->anam_last_heat) }}" class="vetco-input" placeholder="No aplica">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1.5">Último Parto</label>
                        <input type="text" name="anam_last_birth" value="{{ old('anam_last_birth', $record?->anam_last_birth) }}" class="vetco-input" placeholder="No aplica">
                    </div>
                </div>
            </div>
        </section>

        <!-- SECCIÓN 3 -->
        <section data-tab-panel="3" class="hidden vetco-card p-5 sm:p-6 space-y-4">
            <div class="border-b pb-3" style="border-color: var(--border-subtle);">
                <x-ui.badge tone="primary">Sección 3 de 8</x-ui.badge>
                <h3 class="text-lg font-bold mt-1">Motivo de Consulta *</h3>
            </div>
            <textarea name="chief_complaint" rows="5" required minlength="3" class="vetco-input" placeholder="Describe síntomas reportados por el propietario, tiempo de inicio y motivo principal de la consulta...">{{ old('chief_complaint', $record?->chief_complaint ?? $appointment?->reason) }}</textarea>
        </section>

        <!-- SECCIÓN 4 -->
        <section data-tab-panel="4" class="hidden vetco-card p-5 sm:p-6 space-y-5">
            <div class="border-b pb-3" style="border-color: var(--border-subtle);">
                <x-ui.badge tone="primary">Sección 4 de 8</x-ui.badge>
                <h3 class="text-lg font-bold mt-1">Examen Clínico y Constantes Fisiológicas</h3>
            </div>
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
                <div>
                    <label class="block text-xs font-semibold mb-1.5">F. Respiratoria (/rpm)</label>
                    <input type="text" name="vital_fr" value="{{ old('vital_fr', $record?->vital_fr) }}" class="vetco-input" placeholder="24">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5">F. Cardiaca (/lpm)</label>
                    <input type="text" name="vital_fc" value="{{ old('vital_fc', $record?->vital_fc) }}" class="vetco-input" placeholder="98">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5">Temperatura (°C)</label>
                    <input type="number" step="any" min="30" max="45" name="vital_temp" value="{{ old('vital_temp', $record?->vital_temp) }}" class="vetco-input" placeholder="38.5">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5">Pulso</label>
                    <input type="text" name="vital_pulse" value="{{ old('vital_pulse', $record?->vital_pulse) }}" class="vetco-input" placeholder="Fuerte, concordante">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                <div>
                    <label class="block text-xs font-semibold mb-1.5">T.L.C.</label>
                    <input type="text" name="vital_tlc" value="{{ old('vital_tlc', $record?->vital_tlc) }}" class="vetco-input" placeholder="< 2 seg">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5">Nódulos Linfáticos</label>
                    <input type="text" name="vital_lymph_nodes" value="{{ old('vital_lymph_nodes', $record?->vital_lymph_nodes) }}" class="vetco-input" placeholder="Normales">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5">Mucosas</label>
                    <input type="text" name="vital_mucous_membranes" value="{{ old('vital_mucous_membranes', $record?->vital_mucous_membranes) }}" class="vetco-input" placeholder="Rosadas húmedas">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                    <label class="block text-xs font-semibold mb-1.5">Actitud y Temperamento</label>
                    <select name="vital_attitude" class="vetco-input">
                        <option value="">Seleccionar...</option>
                        @foreach(['Alerta', 'Letárgico', 'Estuporoso', 'Comatoso', 'Otro'] as $att)
                            <option value="{{ $att }}" @selected(old('vital_attitude', $record?->vital_attitude) === $att)>{{ $att }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5">Observación de temperamento</label>
                    <input type="text" name="vital_attitude_notes" value="{{ old('vital_attitude_notes', $record?->vital_attitude_notes) }}" class="vetco-input" placeholder="Dócil, nervioso, colaborador...">
                </div>
            </div>
        </section>

        <!-- SECCIÓN 5 -->
        <section data-tab-panel="5" class="hidden vetco-card p-5 sm:p-6 space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b pb-3" style="border-color: var(--border-subtle);">
                <div>
                    <x-ui.badge tone="primary">Sección 5 de 8</x-ui.badge>
                    <h3 class="text-lg font-bold mt-1">Órganos y Sistemas (N / AN / NE)</h3>
                </div>
                <button type="button" onclick="markAllOrgansNormal()" class="vetco-btn vetco-btn-outline text-xs py-1.5 px-3 min-h-[36px]">Marcar todos Normal (N)</button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                @foreach(config('vetco.organ_systems') as $organ)
                    @php $val = old('organs.'.$organ['key'], $organValues[$organ['key']] ?? 'NE'); @endphp
                    <div class="rounded-xl p-3 border flex items-center justify-between gap-2" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                        <span class="text-xs font-semibold">{{ $organ['number'] }}. {{ $organ['label'] }}</span>
                        <div class="inline-flex gap-1 shrink-0">
                            @foreach(['N', 'AN', 'NE'] as $code)
                                <label class="cursor-pointer">
                                    <input type="radio" name="organs[{{ $organ['key'] }}]" value="{{ $code }}" @checked($val === $code) onchange="refreshAnIndicator()" class="peer sr-only organ-radio" data-code="{{ $code }}">
                                    <span class="inline-block px-2.5 py-1 rounded-lg text-[11px] font-bold border peer-checked:text-white transition"
                                          style="border-color: var(--border-strong); {{ $code === 'AN' ? '--checked-bg: #dc2626;' : ($code === 'N' ? '--checked-bg: var(--brand-primary-strong);' : '--checked-bg: #475569;') }}">
                                        {{ $code }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            <div>
                <label class="block text-xs font-semibold mb-1.5">Descripción de Hallazgos Anormales</label>
                <textarea name="organ_findings" rows="4" class="vetco-input" placeholder="Detalla cualquier hallazgo anormal (AN) detectado...">{{ old('organ_findings', $record?->organ_findings) }}</textarea>
            </div>
        </section>

        <!-- SECCIÓN 6 -->
        <section data-tab-panel="6" class="hidden vetco-card p-5 sm:p-6 space-y-5">
            <div class="flex items-center justify-between gap-2 border-b pb-3" style="border-color: var(--border-subtle);">
                <div>
                    <x-ui.badge tone="primary">Sección 6 de 8</x-ui.badge>
                    <h3 class="text-lg font-bold mt-1">Lista de Problemas y Diagnósticos Diferenciales</h3>
                </div>
                <button type="button" onclick="addProblemRow()" class="vetco-btn vetco-btn-outline text-xs py-1.5 px-3 min-h-[36px]">+ Agregar fila</button>
            </div>

            <div id="problems-container" class="space-y-2.5">
                @foreach(old('problems', $problemRows) as $idx => $pRow)
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 problem-row">
                        <input type="text" name="problems[{{ $idx }}][problem_description]" value="{{ $pRow['problem_description'] ?? '' }}" class="vetco-input text-xs" placeholder="Problema clínico...">
                        <div class="flex gap-2">
                            <input type="text" name="problems[{{ $idx }}][differential_diagnosis]" value="{{ $pRow['differential_diagnosis'] ?? '' }}" class="vetco-input text-xs flex-1" placeholder="Diagnóstico diferencial...">
                            <button type="button" onclick="this.closest('.problem-row').remove()" class="vetco-btn vetco-btn-outline text-xs px-2.5">✕</button>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- SECCIÓN 7 -->
        <section data-tab-panel="7" class="hidden vetco-card p-5 sm:p-6 space-y-5">
            <div class="border-b pb-3" style="border-color: var(--border-subtle);">
                <x-ui.badge tone="primary">Sección 7 de 8</x-ui.badge>
                <h3 class="text-lg font-bold mt-1">Exámenes Complementarios</h3>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach(config('vetco.complementary_exams') as $exam)
                    @php
                        $checked = old("exams.{$exam['key']}.checked", $examValues[$exam['key']]['checked'] ?? false);
                        $note = old("exams.{$exam['key']}.note", $examValues[$exam['key']]['note'] ?? '');
                    @endphp
                    <div class="rounded-xl p-3 border space-y-2" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                        <label class="flex items-center gap-2 text-xs font-semibold cursor-pointer">
                            <input type="checkbox" name="exams[{{ $exam['key'] }}][checked]" value="1" @checked($checked) class="h-4 w-4 accent-blue-500">
                            <span>{{ $exam['label'] }}</span>
                        </label>
                        <input type="text" name="exams[{{ $exam['key'] }}][note]" value="{{ $note }}" class="vetco-input text-xs min-h-[34px] py-1" placeholder="Nota / resultado breve...">
                    </div>
                @endforeach
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1.5">Descripción de Hallazgos de Pruebas Diagnósticas</label>
                <textarea name="diagnostic_test_findings" rows="4" class="vetco-input" placeholder="Resultados relevantes de laboratorio, rayos X, ecografía...">{{ old('diagnostic_test_findings', $record?->diagnostic_test_findings) }}</textarea>
            </div>
        </section>

        <!-- SECCIÓN 8 -->
        <section data-tab-panel="8" class="hidden vetco-card p-5 sm:p-6 space-y-5">
            <div class="border-b pb-3" style="border-color: var(--border-subtle);">
                <x-ui.badge tone="primary">Sección 8 de 8</x-ui.badge>
                <h3 class="text-lg font-bold mt-1">Diagnóstico Final, Tratamientos y Portal</h3>
            </div>

            <div>
                <label class="block text-xs font-semibold mb-1.5">Diagnóstico Final o Confirmativo</label>
                <textarea name="final_diagnosis" rows="3" class="vetco-input" placeholder="Diagnóstico definitivo o presuntivo principal...">{{ old('final_diagnosis', $record?->final_diagnosis) }}</textarea>
            </div>

            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <h4 class="text-sm font-bold">Tratamientos / Receta</h4>
                    <button type="button" onclick="addTreatmentRow()" class="vetco-btn vetco-btn-outline text-xs py-1.5 px-3 min-h-[34px]">+ Agregar medicamento</button>
                </div>

                <datalist id="vetco-routes-list">
                    <option value="Oral (PO)"></option>
                    <option value="Subcutánea (SC)"></option>
                    <option value="Intramuscular (IM)"></option>
                    <option value="Intravenosa (IV)"></option>
                    <option value="Tópica"></option>
                    <option value="Oftálmica"></option>
                    <option value="Ótica"></option>
                </datalist>

                <div id="treatments-container" class="space-y-2.5">
                    @foreach(old('treatments', $treatmentRows) as $tIdx => $tRow)
                        <div class="grid grid-cols-1 sm:grid-cols-5 gap-2 p-3 rounded-xl border treatment-row" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                            <input type="text" name="treatments[{{ $tIdx }}][base_product]" value="{{ $tRow['base_product'] ?? '' }}" class="vetco-input text-xs" placeholder="Producto base">
                            <input type="text" name="treatments[{{ $tIdx }}][basic_dosage]" value="{{ $tRow['basic_dosage'] ?? '' }}" class="vetco-input text-xs" placeholder="Dosis">
                            <input type="text" name="treatments[{{ $tIdx }}][presentation]" value="{{ $tRow['presentation'] ?? '' }}" class="vetco-input text-xs" placeholder="Presentación">
                            <input type="text" name="treatments[{{ $tIdx }}][administration_route]" value="{{ $tRow['administration_route'] ?? '' }}" list="vetco-routes-list" class="vetco-input text-xs" placeholder="Vía">
                            <div class="flex gap-1.5">
                                <input type="text" name="treatments[{{ $tIdx }}][frequency_duration]" value="{{ $tRow['frequency_duration'] ?? '' }}" class="vetco-input text-xs flex-1" placeholder="Frecuencia y duración">
                                <button type="button" onclick="this.closest('.treatment-row').remove()" class="vetco-btn vetco-btn-outline text-xs px-2">✕</button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-3 border-t" style="border-color: var(--border-subtle);">
                <div>
                    <label class="block text-xs font-semibold mb-1.5">Médico del sistema *</label>
                    <select name="veterinarian_id" id="vet-select" required class="vetco-input">
                        @foreach($veterinarians as $vet)
                            <option value="{{ $vet->id }}" data-name="{{ $vet->name }}" data-license="{{ $vet->professional_license }}" @selected((int) old('veterinarian_id', $defaultVet?->id) === $vet->id)>
                                {{ $vet->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5">Nombre impreso *</label>
                    <input type="text" id="vet-name-snapshot" name="vet_name_snapshot" value="{{ old('vet_name_snapshot', $record?->vet_name_snapshot ?? $defaultVet?->name) }}" required class="vetco-input">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5">Cédula / Matrícula *</label>
                    <input type="text" id="vet-license-snapshot" name="vet_license_snapshot" value="{{ old('vet_license_snapshot', $record?->vet_license_snapshot ?? ($defaultVet?->professional_license ?: 'CED-PENDIENTE')) }}" required class="vetco-input">
                </div>
            </div>

            <div class="rounded-xl p-4 border space-y-3.5" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                <x-ui.toggle
                    name="is_shared_with_owner"
                    :checked="old('is_shared_with_owner', $record?->is_shared_with_owner ?? false)"
                    label="Compartir historia y receta en el Portal del Propietario"
                    hint="El propietario verá únicamente este resumen, receta y notas/archivos que marques como compartidos."
                />
                <div>
                    <label class="block text-xs font-semibold mb-1.5">Resumen / Indicaciones amigables para el propietario</label>
                    <textarea name="owner_summary" rows="2" class="vetco-input text-xs" placeholder="Cuidados en casa y administración de medicamentos...">{{ old('owner_summary', $record?->owner_summary) }}</textarea>
                </div>
                @if($appointment && $appointment->status !== 'completada')
                    <x-ui.toggle name="complete_linked_appointment" :checked="true" label="Marcar la cita vinculada como 'Completada' al guardar" />
                @endif
            </div>
        </section>

        <!-- BARRA INFERIOR DE NAVEGACIÓN ENTRE SECCIONES -->
        <div id="wizard-footer-nav" class="vetco-card clinical-sheet-bottom p-4 flex flex-wrap items-center justify-between gap-3">
            <button type="button" id="btn-prev-tab" class="vetco-btn vetco-btn-outline text-xs">← Sección Anterior</button>
            <span id="wizard-step-counter" class="text-xs font-bold tabular-nums" style="color: var(--text-muted);">Sección 1 de 8</span>
            <div class="flex flex-wrap items-center gap-2">
                
                <button type="button" id="btn-next-tab" class="vetco-btn vetco-btn-primary text-xs">Siguiente Sección →</button>
                <button type="submit" id="btn-final-save" data-save-finalized data-loading-text="Guardando..." class="hidden vetco-btn vetco-btn-primary text-xs">Guardar Historia Clínica</button>
            </div>
        </div>
    </form>

    <style>
        /* Fondo exclusivo de esta vista de Historia Clínica (edita el color aquí sin recompilar Vite) */
        html[data-theme="light"],
        html[data-theme="light"] body {
            background-color: #e2e8f0;
        }
        .organ-radio:checked + span {
            background-color: var(--checked-bg);
            border-color: transparent !important;
        }
        .clinical-tab-btn[aria-selected="true"] {
            background-color: var(--brand-primary-strong);
            border-color: var(--brand-primary);
            color: #ffffff;
        }
        .clinical-tab-btn[aria-selected="false"] {
            background-color: transparent;
            border-color: transparent;
            color: var(--text-secondary);
        }
        .clinical-tab-btn[aria-selected="false"]:hover {
            background-color: var(--surface-card);
            border-color: var(--border-subtle);
            color: var(--text-primary);
        }
        .clinical-draft-btn {
            background-color: var(--status-warn-bg);
            color: var(--status-warn);
            border-color: color-mix(in srgb, var(--status-warn) 40%, transparent);
        }
        .clinical-draft-btn:hover:not(:disabled) {
            background-color: color-mix(in srgb, var(--status-warn) 22%, var(--surface-card));
            border-color: var(--status-warn);
            box-shadow: 0 4px 12px color-mix(in srgb, var(--status-warn) 22%, transparent);
            transform: translateY(-1px);
        }
        .clinical-draft-btn:active:not(:disabled) {
            transform: translateY(0);
        }

        /* Expediente continuo sin espacios entre cards */
        .clinical-sheet {
            border-radius: 1rem;
            box-shadow: var(--shadow-card);
        }
        .clinical-sheet .vetco-card {
            box-shadow: none;
        }
        .clinical-sheet .clinical-sheet-top {
            border-bottom-left-radius: 0;
            border-bottom-right-radius: 0;
            border-bottom: 0;
        }
        .clinical-sheet .clinical-sheet-tabs {
            border-radius: 0;
            border-bottom: 0;
        }
        .clinical-sheet.show-all-mode .clinical-sheet-tabs {
            position: sticky;
            top: 68px;
            z-index: 20;
            border-bottom: 1px solid var(--border-subtle);
        }
        .clinical-sheet [data-tab-panel] {
            border-radius: 0;
            border-bottom: 0;
            padding-top: 0.875rem;
            scroll-margin-top: 124px;
        }
        .clinical-sheet.show-all-mode [data-tab-panel="8"] {
            border-bottom-left-radius: 1rem;
            border-bottom-right-radius: 1rem;
            border-bottom: 1px solid var(--border-subtle);
        }
        .clinical-sheet .clinical-sheet-bottom {
            border-top-left-radius: 0;
            border-top-right-radius: 0;
        }
    </style>

    <script>
        const VIEW_MODE_STORAGE_KEY = 'vetco_clinical_view_mode';
        let currentTab = 1;
        let showAllMode = false;
        const totalTabs = 8;
        let problemIndex = document.querySelectorAll('.problem-row').length + 1;
        let treatmentIndex = document.querySelectorAll('.treatment-row').length + 1;

        function persistViewMode(mode) {
            try { localStorage.setItem(VIEW_MODE_STORAGE_KEY, mode); } catch (_) {}
        }

        function setShowAllMode(persist = true) {
            showAllMode = true;
            if (persist) persistViewMode('all');
            document.getElementById('clinical-wizard-form')?.classList.add('show-all-mode');
            document.querySelectorAll('[data-tab-panel]').forEach((p) => p.classList.remove('hidden'));
            document.getElementById('wizard-footer-nav').classList.add('hidden');
            const toggleLabel = document.querySelector('#btn-toggle-view-all [data-toggle-view-label]');
            if (toggleLabel) toggleLabel.textContent = 'Volver a Pestañas';
        }

        function setTab(n, scrollTop = true, persist = true) {
            currentTab = Math.max(1, Math.min(totalTabs, n));
            showAllMode = false;
            if (persist) persistViewMode('tabs');
            document.getElementById('clinical-wizard-form')?.classList.remove('show-all-mode');
            const toggleLabel = document.querySelector('#btn-toggle-view-all [data-toggle-view-label]');
            if (toggleLabel) toggleLabel.textContent = 'Ver todas juntas';
            document.getElementById('wizard-footer-nav').classList.remove('hidden');

            document.querySelectorAll('[data-tab-panel]').forEach((panel) => {
                panel.classList.toggle('hidden', Number(panel.dataset.tabPanel) !== currentTab);
            });
            document.querySelectorAll('[data-tab-btn]').forEach((btn) => {
                btn.setAttribute('aria-selected', Number(btn.dataset.tabBtn) === currentTab ? 'true' : 'false');
            });

            document.getElementById('wizard-step-counter').textContent = `Sección ${currentTab} de ${totalTabs}`;
            document.getElementById('btn-prev-tab').disabled = currentTab === 1;
            document.getElementById('btn-next-tab').classList.toggle('hidden', currentTab === totalTabs);
            document.getElementById('btn-final-save').classList.toggle('hidden', currentTab !== totalTabs);
            if (scrollTop) {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        }

        document.querySelectorAll('[data-tab-btn]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const targetTab = Number(btn.dataset.tabBtn);
                if (showAllMode) {
                    currentTab = targetTab;
                    document.querySelectorAll('[data-tab-btn]').forEach((b) => {
                        b.setAttribute('aria-selected', Number(b.dataset.tabBtn) === targetTab ? 'true' : 'false');
                    });
                    document.querySelector(`[data-tab-panel="${targetTab}"]`)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                } else {
                    setTab(targetTab);
                }
            });
        });
        document.getElementById('btn-prev-tab').addEventListener('click', () => setTab(currentTab - 1));
        document.getElementById('btn-next-tab').addEventListener('click', () => setTab(currentTab + 1));

        document.getElementById('btn-toggle-view-all').addEventListener('click', () => {
            if (!showAllMode) {
                setShowAllMode(true);
            } else {
                setTab(currentTab, true, true);
            }
        });

        // Si algún campo requerido está oculto en otra pestaña al enviar, salta automáticamente a esa pestaña
        const wizardForm = document.getElementById('clinical-wizard-form');
        const statusSelect = document.getElementById('clinical-status-select');

        wizardForm.addEventListener('invalid', (e) => {
            const panel = e.target.closest('[data-tab-panel]');
            if (panel) {
                setTab(Number(panel.dataset.tabPanel));
            }
        }, true);

        // Guardado ágil de Borrador desde cualquier sección (solo requiere Paciente y Fecha)
        document.querySelectorAll('[data-save-draft]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const patientValue = wizardForm.querySelector('input[name="patient_id"]')?.value?.trim();
                const dateInput = document.getElementById('clinical-consultation-date');

                if (!patientValue) {
                    setTab(1);
                    const searchInput = document.getElementById('clinical-patient-select-search');
                    searchInput?.focus();
                    if (typeof window.vetcoToast === 'function') {
                        window.vetcoToast('Selecciona un paciente antes de guardar el borrador.', 'warning');
                    }
                    return;
                }

                if (dateInput && !dateInput.value) {
                    setTab(1);
                    dateInput.focus();
                    return;
                }

                if (statusSelect) {
                    statusSelect.value = 'draft';
                }

                btn.disabled = true;
                btn.textContent = 'Guardando borrador...';
                wizardForm.noValidate = true;
                wizardForm.submit();
            });
        });

        // Al hacer clic en "Guardar Historia", aseguramos estado finalizado y validación normal
        document.querySelectorAll('[data-save-finalized]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (statusSelect) {
                    statusSelect.value = 'finalized';
                }
                wizardForm.noValidate = false;
            });
        });

        function refreshAnIndicator() {
            const hasAn = document.querySelector('.organ-radio[data-code="AN"]:checked') !== null;
            document.getElementById('tab-an-indicator')?.classList.toggle('hidden', !hasAn);
        }

        function markAllOrgansNormal() {
            document.querySelectorAll('.organ-radio[data-code="N"]').forEach((r) => { r.checked = true; });
            refreshAnIndicator();
        }

        function addProblemRow() {
            const idx = problemIndex++;
            const row = document.createElement('div');
            row.className = 'grid grid-cols-1 sm:grid-cols-2 gap-2.5 problem-row';
            row.innerHTML = `
                <input type="text" name="problems[${idx}][problem_description]" class="vetco-input text-xs" placeholder="Problema clínico...">
                <div class="flex gap-2">
                    <input type="text" name="problems[${idx}][differential_diagnosis]" class="vetco-input text-xs flex-1" placeholder="Diagnóstico diferencial...">
                    <button type="button" onclick="this.closest('.problem-row').remove()" class="vetco-btn vetco-btn-outline text-xs px-2.5">✕</button>
                </div>`;
            document.getElementById('problems-container').appendChild(row);
        }

        function addTreatmentRow() {
            const idx = treatmentIndex++;
            const row = document.createElement('div');
            row.className = 'grid grid-cols-1 sm:grid-cols-5 gap-2 p-3 rounded-xl border treatment-row';
            row.style.cssText = 'background: var(--surface-subtle); border-color: var(--border-subtle);';
            row.innerHTML = `
                <input type="text" name="treatments[${idx}][base_product]" class="vetco-input text-xs" placeholder="Producto base">
                <input type="text" name="treatments[${idx}][basic_dosage]" class="vetco-input text-xs" placeholder="Dosis">
                <input type="text" name="treatments[${idx}][presentation]" class="vetco-input text-xs" placeholder="Presentación">
                <input type="text" name="treatments[${idx}][administration_route]" list="vetco-routes-list" class="vetco-input text-xs" placeholder="Vía">
                <div class="flex gap-1.5">
                    <input type="text" name="treatments[${idx}][frequency_duration]" class="vetco-input text-xs flex-1" placeholder="Frecuencia y duración">
                    <button type="button" onclick="this.closest('.treatment-row').remove()" class="vetco-btn vetco-btn-outline text-xs px-2">✕</button>
                </div>`;
            document.getElementById('treatments-container').appendChild(row);
        }

        document.getElementById('clinical-patient-select')?.addEventListener('searchable-select:change', (e) => {
            const meta = e.detail?.meta || {};
            const badge = document.getElementById('wizard-patient-badge');
            if (badge) {
                badge.textContent = meta.badge_label || (e.detail?.value ? e.detail.label : 'Selecciona paciente');
            }
            const weightInput = document.getElementById('clinical-weight');
            if (meta.weight && weightInput && !weightInput.value) {
                weightInput.dispatchEvent(new CustomEvent('weight-input:set-kg', { detail: { kg: meta.weight } }));
            }
            const reproInput = document.getElementById('clinical-repro');
            if (meta.repro && reproInput) {
                reproInput.value = meta.repro;
            }
        });

        document.getElementById('vet-select')?.addEventListener('change', (e) => {
            const opt = e.target.selectedOptions[0];
            if (opt) {
                document.getElementById('vet-name-snapshot').value = opt.dataset.name || '';
                if (opt.dataset.license) document.getElementById('vet-license-snapshot').value = opt.dataset.license;
            }
        });

        let savedViewMode = 'tabs';
        try { savedViewMode = localStorage.getItem(VIEW_MODE_STORAGE_KEY) || 'tabs'; } catch (_) {}

        setTab(1, false, false);
        if (savedViewMode === 'all') {
            setShowAllMode(false);
        }
        refreshAnIndicator();
    </script>
@endsection
