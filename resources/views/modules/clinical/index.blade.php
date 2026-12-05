@extends('layouts.app')

@section('title', 'Historias Clínicas')
@section('page_title', 'Historias Clínicas')

@section('content')
    <div class="space-y-4">
        <x-ui.page-header
            title="Historias Clínicas Oficiales"
            subtitle="Folio diario automático HC-AAAA-MM-DD-NNN, anexos, archivos privados e impresión multi-página."
        >
            <x-slot:actions>
                @can('clinical.records.create')
                    <a href="{{ route('app.clinical.create') }}" class="vetco-btn vetco-btn-primary text-xs">
                        <x-ui.icon name="file-medical" class="h-4 w-4" />
                        <span>+ Nueva Historia Clínica</span>
                    </a>
                @endcan
            </x-slot:actions>
        </x-ui.page-header>

        <!-- Tira compacta de accesos rápidos y contadores (reemplaza las tarjetas KPI grandes) -->
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-1.5" role="navigation" aria-label="Filtros rápidos de historias clínicas">
                <a
                    href="{{ route('app.clinical.index') }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold border transition"
                    style="{{ ! $hasFilters ? 'background: var(--brand-primary-soft); border-color: var(--brand-primary); color: var(--brand-primary-light);' : 'background: var(--surface-card); border-color: var(--border-subtle); color: var(--text-secondary);' }}"
                >
                    <span>Todas</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[11px] tabular-nums" style="background: var(--surface-subtle);">{{ $kpis['total'] }}</span>
                </a>

                <a
                    href="{{ route('app.clinical.index', ['species' => '__conventional__']) }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold border transition"
                    style="{{ $species === '__conventional__' ? 'background: var(--status-info-bg); border-color: var(--status-info); color: var(--status-info);' : 'background: var(--surface-card); border-color: var(--border-subtle); color: var(--text-secondary);' }}"
                >
                    <span>Perros y Gatos</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[11px] tabular-nums" style="background: var(--surface-subtle);">{{ $kpis['conventional'] }}</span>
                </a>

                <a
                    href="{{ route('app.clinical.index', ['species' => '__exotics__']) }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold border transition"
                    style="{{ ($species === '__exotics__' || $species === 'Otro') ? 'background: var(--status-ok-bg); border-color: var(--status-ok); color: var(--status-ok);' : 'background: var(--surface-card); border-color: var(--border-subtle); color: var(--text-secondary);' }}"
                >
                    <span>Exóticos</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[11px] tabular-nums" style="background: var(--surface-subtle);">{{ $kpis['exotics'] }}</span>
                </a>

                <a
                    href="{{ route('app.clinical.index', ['abnormal' => 1]) }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold border transition"
                    style="{{ $abnormalOnly ? 'background: var(--status-danger-bg); border-color: var(--status-danger); color: var(--status-danger);' : 'background: var(--surface-card); border-color: var(--border-subtle); color: var(--text-secondary);' }}"
                >
                    <span>Anormales (AN)</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[11px] tabular-nums" style="background: var(--surface-subtle);">{{ $kpis['abnormal'] }}</span>
                </a>

                <a
                    href="{{ route('app.clinical.index', ['status' => 'draft']) }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold border transition"
                    style="{{ $status === 'draft' ? 'background: var(--status-warn-bg); border-color: var(--status-warn); color: var(--status-warn);' : 'background: var(--surface-card); border-color: var(--border-subtle); color: var(--text-secondary);' }}"
                >
                    <span>Borradores</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[11px] tabular-nums" style="background: var(--surface-subtle);">{{ $kpis['drafts'] }}</span>
                </a>
            </div>

            <span class="text-xs font-medium tabular-nums" style="color: var(--text-muted);">
                {{ $records->total() }} {{ $records->total() === 1 ? 'resultado' : 'resultados' }}
            </span>
        </div>

        <!-- Barra de filtros simplificada en 2 niveles -->
        <form method="GET" action="{{ route('app.clinical.index') }}" class="vetco-card p-3.5 space-y-3">
            <!-- Fila principal: búsqueda + especie dinámica + orden + botón Más filtros -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 items-center">
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    class="vetco-input lg:col-span-5"
                    placeholder="Buscar folio, paciente, especie (conejo, ave, reptil...), propietario o diagnóstico..."
                >

                <select name="species" class="vetco-input text-xs lg:col-span-3" aria-label="Filtrar por especie">
                    <option value="">Todas las especies</option>
                    <optgroup label="Grupos rápidos">
                        <option value="__conventional__" @selected($species === '__conventional__')>Perros y Gatos (Canino / Felino)</option>
                        <option value="__exotics__" @selected($species === '__exotics__' || $species === 'Otro')>Exóticos / No convencionales</option>
                    </optgroup>
                    @if($speciesOptions->isNotEmpty())
                        <optgroup label="Especies registradas">
                            @foreach($speciesOptions as $speciesItem)
                                <option value="{{ $speciesItem }}" @selected($species === $speciesItem)>{{ $speciesItem }}</option>
                            @endforeach
                        </optgroup>
                    @endif
                </select>

                <select name="sort" class="vetco-input text-xs lg:col-span-2" aria-label="Ordenar historias clínicas">
                    <option value="recent" @selected($sort === 'recent')>Orden: Más recientes</option>
                    <option value="oldest" @selected($sort === 'oldest')>Orden: Más antiguas</option>
                    <option value="hc" @selected($sort === 'hc')>Orden: Folio HC</option>
                </select>

                <div class="flex items-center gap-1.5 lg:col-span-2">
                    <button
                        type="button"
                        onclick="document.getElementById('clinical-advanced-filters').classList.toggle('hidden')"
                        class="vetco-btn vetco-btn-outline text-xs px-2.5 shrink-0"
                        title="Mostrar u ocultar filtros avanzados"
                    >
                        <span>Más</span>
                        @if($advancedFiltersCount > 0)
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold" style="background: var(--brand-primary-soft); color: var(--brand-primary-light);">{{ $advancedFiltersCount }}</span>
                        @endif
                    </button>
                    <button type="submit" class="vetco-btn vetco-btn-primary text-xs flex-1 px-3">Aplicar</button>
                    @if($hasFilters)
                        <a href="{{ route('app.clinical.index') }}" class="vetco-btn vetco-btn-ghost text-xs px-2" title="Limpiar todos los filtros">✕</a>
                    @endif
                </div>
            </div>

            <!-- Panel desplegable de filtros avanzados con etiquetas claras -->
            <div
                id="clinical-advanced-filters"
                class="{{ $advancedFiltersCount > 0 ? '' : 'hidden' }} pt-3 border-t space-y-3"
                style="border-color: var(--border-subtle);"
            >
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5">
                    <div>
                        <label for="filter-vet" class="block text-[11px] font-semibold mb-1" style="color: var(--text-muted);">Médico veterinario</label>
                        <select id="filter-vet" name="vet_id" class="vetco-input text-xs">
                            <option value="">Todos los médicos</option>
                            @foreach($veterinarians as $vet)
                                <option value="{{ $vet->id }}" @selected($vetId === $vet->id)>{{ $vet->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="filter-status" class="block text-[11px] font-semibold mb-1" style="color: var(--text-muted);">Estado de historia</label>
                        <select id="filter-status" name="status" class="vetco-input text-xs">
                            <option value="">Todos</option>
                            <option value="finalized" @selected($status === 'finalized')>Finalizada</option>
                            <option value="draft" @selected($status === 'draft')>Borrador</option>
                        </select>
                    </div>

                    <div>
                        <label for="filter-shared" class="block text-[11px] font-semibold mb-1" style="color: var(--text-muted);">Portal del propietario</label>
                        <select id="filter-shared" name="shared" class="vetco-input text-xs">
                            <option value="">Todos</option>
                            <option value="yes" @selected($shared === 'yes')>Compartida en Portal</option>
                            <option value="no" @selected($shared === 'no')>Solo Clínica</option>
                        </select>
                    </div>

                    <div>
                        <label for="filter-date-from" class="block text-[11px] font-semibold mb-1" style="color: var(--text-muted);">Consulta desde</label>
                        <input id="filter-date-from" type="date" name="date_from" value="{{ $dateFrom }}" class="vetco-input text-xs">
                    </div>

                    <div>
                        <label for="filter-date-to" class="block text-[11px] font-semibold mb-1" style="color: var(--text-muted);">Consulta hasta</label>
                        <input id="filter-date-to" type="date" name="date_to" value="{{ $dateTo }}" class="vetco-input text-xs">
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5">
                    <x-ui.toggle name="abnormal" :checked="$abnormalOnly" label="Solo historias con hallazgos anormales (AN)" />
                    @if($hasFilters)
                        <a href="{{ route('app.clinical.index') }}" class="text-xs font-semibold hover:underline" style="color: var(--brand-primary-light);">Limpiar todos los filtros</a>
                    @endif
                </div>
            </div>
        </form>

        <!-- Vista Tabulada Escritorio/Tablet + Tarjetas Móvil -->
        <div class="vetco-card overflow-hidden">
            <div class="hidden md:block overflow-x-auto">
                <table class="vetco-table">
                    <thead>
                        <tr>
                            <th>Folio / Fecha</th>
                            <th>Paciente</th>
                            <th>Propietario</th>
                            <th>Diagnóstico / Indicadores</th>
                            <th>Médico</th>
                            <th>Estado</th>
                            <th class="text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($records as $rec)
                            <tr>
                                <td class="whitespace-nowrap">
                                    <a href="{{ route('app.clinical.show', $rec) }}" class="font-mono font-bold text-xs hover:underline" style="color: var(--brand-primary-light);">{{ $rec->record_number }}</a>
                                    <div class="text-[11px] tabular-nums" style="color: var(--text-muted);">{{ $rec->consultation_date->format('d/m/Y') }}</div>
                                </td>
                                <td>
                                    <a href="{{ route('app.patients.show', $rec->patient_id) }}" class="font-bold hover:underline">{{ $rec->patient?->name }}</a>
                                    <div class="text-[11px]" style="color: var(--text-muted);">{{ $rec->patient?->species }}{{ $rec->patient?->breed ? ' · '.$rec->patient->breed : '' }}</div>
                                </td>
                                <td class="text-xs">
                                    <div class="font-semibold">{{ $rec->owner?->full_name }}</div>
                                    <div style="color: var(--text-muted);">{{ $rec->owner?->phone }}</div>
                                </td>
                                <td class="text-xs max-w-xs">
                                    <div class="font-medium truncate" title="{{ $rec->final_diagnosis ?: $rec->chief_complaint }}">{{ $rec->final_diagnosis ?: \Illuminate\Support\Str::limit($rec->chief_complaint, 65) }}</div>
                                    <div class="flex flex-wrap gap-1 mt-1">
                                        @if($rec->abnormal_organs_count > 0)
                                            <x-ui.badge tone="danger" class="text-[10px] py-0 px-1.5">{{ $rec->abnormal_organs_count }} AN</x-ui.badge>
                                        @endif
                                        @if($rec->is_shared_with_owner)
                                            <x-ui.badge tone="success" class="text-[10px] py-0 px-1.5">Portal</x-ui.badge>
                                        @endif
                                        @if($rec->notes_count > 0)
                                            <x-ui.badge tone="neutral" class="text-[10px] py-0 px-1.5">{{ $rec->notes_count }} notas</x-ui.badge>
                                        @endif
                                        @if($rec->attachments_count > 0)
                                            <x-ui.badge tone="info" class="text-[10px] py-0 px-1.5">{{ $rec->attachments_count }} archivos</x-ui.badge>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-xs">
                                    <div class="font-medium">{{ $rec->vet_name_snapshot }}</div>
                                    <div class="text-[11px]" style="color: var(--text-muted);">{{ $rec->vet_license_snapshot }}</div>
                                </td>
                                <td>
                                    <x-ui.badge :tone="$rec->status === 'finalized' ? 'primary' : 'warning'">
                                        {{ $rec->status === 'finalized' ? 'Finalizada' : 'Borrador' }}
                                    </x-ui.badge>
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <a
                                            href="{{ route('app.clinical.show', $rec) }}"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-xl border transition hover:scale-105 hover:border-blue-400"
                                            style="background: var(--brand-primary-soft); border-color: color-mix(in srgb, var(--brand-primary) 28%, transparent); color: var(--brand-primary-light);"
                                            title="Abrir historia clínica"
                                            aria-label="Abrir historia clínica {{ $rec->record_number }}"
                                        >
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/>
                                                <circle cx="12" cy="12" r="3"/>
                                            </svg>
                                        </a>
                                        @can('update', $rec)
                                            <a
                                                href="{{ route('app.clinical.edit', $rec) }}"
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-xl border transition hover:scale-105 hover:border-blue-400 hover:bg-blue-500/10"
                                                style="background: var(--surface-subtle); border-color: var(--border-subtle); color: var(--text-secondary);"
                                                title="Editar historia clínica"
                                                aria-label="Editar historia clínica {{ $rec->record_number }}"
                                            >
                                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z"/>
                                                    <path d="m15 5 4 4"/>
                                                </svg>
                                            </a>
                                        @endcan
                                        @can('print', $rec)
                                            <a
                                                href="{{ route('app.clinical.print', $rec) }}"
                                                target="_blank"
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-xl border transition hover:scale-105 hover:border-blue-400 hover:bg-blue-500/10"
                                                style="background: var(--surface-subtle); border-color: var(--border-subtle); color: var(--text-secondary);"
                                                title="Imprimir formato oficial"
                                                aria-label="Imprimir historia clínica {{ $rec->record_number }}"
                                            >
                                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                                                    <path d="M6 9V3a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v6"/>
                                                    <rect x="6" y="14" width="12" height="8" rx="1"/>
                                                </svg>
                                            </a>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="p-6">
                                    <x-ui.empty-state icon="file-medical" title="No se encontraron historias clínicas" description="Ajusta los filtros o crea una nueva historia clínica oficial VETCO." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="md:hidden divide-y" style="border-color: var(--border-subtle);">
                @forelse($records as $rec)
                    <div class="p-4 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono text-xs font-bold" style="color: var(--brand-primary-light);">{{ $rec->record_number }}</span>
                            <x-ui.badge :tone="$rec->status === 'finalized' ? 'primary' : 'warning'">{{ $rec->status === 'finalized' ? 'Finalizada' : 'Borrador' }}</x-ui.badge>
                        </div>
                        <div class="font-bold">{{ $rec->patient?->name }} <span class="text-xs font-normal" style="color: var(--text-muted);">· {{ $rec->owner?->full_name }}</span></div>
                        <p class="text-xs" style="color: var(--text-secondary);">{{ $rec->final_diagnosis ?: \Illuminate\Support\Str::limit($rec->chief_complaint, 90) }}</p>
                        <div class="flex gap-2 pt-1">
                            <a href="{{ route('app.clinical.show', $rec) }}" class="vetco-btn vetco-btn-primary flex-1 text-xs py-1.5 min-h-[36px]">Abrir</a>
                            @can('print', $rec)
                                <a href="{{ route('app.clinical.print', $rec) }}" target="_blank" class="vetco-btn vetco-btn-outline text-xs py-1.5 min-h-[36px]">Imprimir</a>
                            @endcan
                        </div>
                    </div>
                @empty
                    <div class="p-5"><x-ui.empty-state icon="file-medical" title="Sin historias clínicas" /></div>
                @endforelse
            </div>

            @if($records->hasPages())
                <div class="px-4 py-3 border-t" style="border-color: var(--border-subtle);">{{ $records->links() }}</div>
            @endif
        </div>
    </div>
@endsection
