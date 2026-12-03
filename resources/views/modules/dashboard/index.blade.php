@extends('layouts.app')

@section('title', 'Panel de Control')
@section('page_title', 'Panel de Control')

@section('content')
    @php
        $canAppointments = auth()->user()->can('appointments.view');
        $canClinical = auth()->user()->can('clinical.records.view');
        $canBilling = auth()->user()->can('billing.invoices.create') || auth()->user()->can('billing.reports.view');
        $canInventory = auth()->user()->can('inventory.products.view');
    @endphp

    <div class="space-y-6">
        <x-ui.page-header
            title="Resumen Diario Operativo"
            subtitle="{{ ucfirst(today()->translatedFormat('l d \d\e F, Y')) }} · {{ $currentClinic?->name }} ({{ $currentBranch?->name }})"
        >
            <x-slot:actions>
                @can('appointments.create')
                    <a href="{{ route('app.appointments.index') }}" class="vetco-btn vetco-btn-outline text-xs">
                        <x-ui.icon name="calendar" class="h-4 w-4" />
                        <span>Agenda</span>
                    </a>
                @endcan
                @can('billing.invoices.create')
                    <a href="{{ route('app.billing.pos.index') }}" class="vetco-btn vetco-btn-outline text-xs">
                        <x-ui.icon name="pos" class="h-4 w-4" />
                        <span>Cobrar POS</span>
                    </a>
                @endcan
                @can('clinical.records.create')
                    <a href="{{ route('app.clinical.create') }}" class="vetco-btn vetco-btn-primary text-xs">
                        <x-ui.icon name="file-medical" class="h-4 w-4" />
                        <span>Nueva Historia</span>
                    </a>
                @endcan
                @can('grooming.orders.manage')
                    @cannot('clinical.records.create')
                        <a href="{{ route('app.grooming.index') }}" class="vetco-btn vetco-btn-primary text-xs">
                            <x-ui.icon name="scissors" class="h-4 w-4" />
                            <span>Estética</span>
                        </a>
                    @endcannot
                @endcan
                @can('inventory.purchases.manage')
                    @cannot('clinical.records.create')
                        <a href="{{ route('app.inventory.purchases') }}" class="vetco-btn vetco-btn-primary text-xs">
                            <x-ui.icon name="box" class="h-4 w-4" />
                            <span>Compras e Inventario</span>
                        </a>
                    @endcannot
                @endcan
            </x-slot:actions>
        </x-ui.page-header>

        <!-- KPIs filtrados según permisos del rol activo -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            @if($canAppointments)
                <x-ui.kpi-card
                    label="Citas de Hoy"
                    :value="$stats['appointments_today']"
                    :meta="$stats['appointments_confirmed_today'].' confirmadas · '.$stats['week_appointments'].' esta semana'"
                    icon="calendar"
                    tone="primary"
                    :href="route('app.appointments.index', ['view' => 'day'])"
                />
                <x-ui.kpi-card
                    label="Recordatorios Pendientes"
                    :value="$stats['pending_reminders']"
                    meta="Propietarios sin notificar"
                    icon="bell"
                    tone="warning"
                    :href="route('app.appointments.index', ['view' => 'list', 'quick' => 'unnotified'])"
                />
            @endif

            @if($canClinical)
                <x-ui.kpi-card
                    label="Historias Clínicas"
                    :value="$stats['clinical_records_count']"
                    :meta="$stats['caninos_count'].' caninos · '.$stats['felinos_count'].' felinos · '.$stats['owners_count'].' propietarios'"
                    icon="file-medical"
                    tone="info"
                    :href="route('app.clinical.index')"
                />
            @endif

            @if($canBilling)
                <x-ui.kpi-card
                    label="Ventas de Hoy"
                    :value="'$'.number_format($stats['sales_today'], 2)"
                    :meta="$canInventory ? $stats['low_stock_count'].' producto(s) con stock bajo' : 'Facturación y tickets del día'"
                    icon="dollar"
                    tone="success"
                    :href="route('app.billing.invoices.index')"
                />
            @elseif($canInventory)
                <x-ui.kpi-card
                    label="Alertas de Stock Bajo"
                    :value="$stats['low_stock_count']"
                    meta="Productos en mínimo o agotados"
                    icon="box"
                    :tone="$stats['low_stock_count'] > 0 ? 'warning' : 'success'"
                    :href="route('app.inventory.index')"
                />
            @endif
        </div>

        <!-- Accesos rápidos según permisos del rol -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            @can('patients.patients.view')
                <a href="{{ route('app.patients.index') }}" class="vetco-card vetco-card-interactive p-3.5 flex items-center gap-3">
                    <span class="h-9 w-9 rounded-xl inline-flex items-center justify-center shrink-0" style="background: var(--brand-primary-soft); color: var(--brand-primary-light);"><x-ui.icon name="heart" class="h-4.5 w-4.5" /></span>
                    <div class="min-w-0 leading-tight">
                        <div class="text-xs font-bold truncate">Pacientes</div>
                        <div class="text-[11px]" style="color: var(--text-muted);">{{ $stats['patients_count'] }} registrados</div>
                    </div>
                </a>
            @endcan
            @can('hospitalization.view')
                <a href="{{ route('app.hospitalization.index') }}" class="vetco-card vetco-card-interactive p-3.5 flex items-center gap-3">
                    <span class="h-9 w-9 rounded-xl inline-flex items-center justify-center shrink-0" style="background: var(--status-info-bg); color: var(--status-info);"><x-ui.icon name="hospital" class="h-4.5 w-4.5" /></span>
                    <div class="min-w-0 leading-tight">
                        <div class="text-xs font-bold truncate">Hospitalización</div>
                        <div class="text-[11px]" style="color: var(--text-muted);">Jaulas y evolución</div>
                    </div>
                </a>
            @endcan
            @can('grooming.orders.view')
                <a href="{{ route('app.grooming.index') }}" class="vetco-card vetco-card-interactive p-3.5 flex items-center gap-3">
                    <span class="h-9 w-9 rounded-xl inline-flex items-center justify-center shrink-0" style="background: var(--brand-primary-soft); color: var(--brand-primary-light);"><x-ui.icon name="scissors" class="h-4.5 w-4.5" /></span>
                    <div class="min-w-0 leading-tight">
                        <div class="text-xs font-bold truncate">Estética</div>
                        <div class="text-[11px]" style="color: var(--text-muted);">Órdenes y fotos</div>
                    </div>
                </a>
            @endcan
            @can('inventory.products.view')
                <a href="{{ route('app.inventory.index') }}" class="vetco-card vetco-card-interactive p-3.5 flex items-center gap-3">
                    <span class="h-9 w-9 rounded-xl inline-flex items-center justify-center shrink-0" style="background: var(--status-warn-bg); color: var(--status-warn);"><x-ui.icon name="box" class="h-4.5 w-4.5" /></span>
                    <div class="min-w-0 leading-tight">
                        <div class="text-xs font-bold truncate">Farmacia</div>
                        <div class="text-[11px]" style="color: var(--text-muted);">Lotes FEFO y Kardex</div>
                    </div>
                </a>
            @endcan
            @can('billing.cash_register.operate')
                <a href="{{ route('app.billing.cash.index') }}" class="vetco-card vetco-card-interactive p-3.5 flex items-center gap-3">
                    <span class="h-9 w-9 rounded-xl inline-flex items-center justify-center shrink-0" style="background: var(--status-ok-bg); color: var(--status-ok);"><x-ui.icon name="cash" class="h-4.5 w-4.5" /></span>
                    <div class="min-w-0 leading-tight">
                        <div class="text-xs font-bold truncate">Caja y Cortes</div>
                        <div class="text-[11px]" style="color: var(--text-muted);">Apertura y arqueo</div>
                    </div>
                </a>
            @endcan
            @can('patients.owners.view')
                <a href="{{ route('app.owners.index') }}" class="vetco-card vetco-card-interactive p-3.5 flex items-center gap-3">
                    <span class="h-9 w-9 rounded-xl inline-flex items-center justify-center shrink-0" style="background: var(--status-info-bg); color: var(--status-info);"><x-ui.icon name="users" class="h-4.5 w-4.5" /></span>
                    <div class="min-w-0 leading-tight">
                        <div class="text-xs font-bold truncate">Propietarios</div>
                        <div class="text-[11px]" style="color: var(--text-muted);">Portal y contacto</div>
                    </div>
                </a>
            @endcan
        </div>

        @if($canAppointments || $canClinical)
            <!-- Grid principal asimétrico según permisos -->
            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
                @if($canAppointments)
                    <section class="{{ $canClinical ? 'xl:col-span-2' : 'xl:col-span-3' }} vetco-card overflow-hidden">
                        <div class="px-5 py-4 border-b flex items-center justify-between gap-2" style="border-color: var(--border-subtle); background: var(--surface-subtle);">
                            <div>
                                <h3 class="text-sm font-bold">Agenda de Hoy</h3>
                                <p class="text-xs" style="color: var(--text-muted);">Citas programadas del día en curso</p>
                            </div>
                            <a href="{{ route('app.appointments.index', ['view' => 'day']) }}" class="text-xs font-semibold hover:underline" style="color: var(--brand-primary-light);">Ver agenda completa →</a>
                        </div>

                        <div class="p-4 sm:p-5 space-y-3">
                            @forelse($todayAppointments as $appt)
                                <div class="rounded-xl p-4 border flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 transition hover:border-blue-400/50" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                                    <div class="flex items-start gap-3.5 min-w-0">
                                        <div class="rounded-xl px-3 py-2 text-center shrink-0 border" style="background: var(--surface-card); border-color: var(--border-subtle);">
                                            <div class="text-sm font-extrabold tabular-nums" style="color: var(--brand-primary-light);">{{ $appt->scheduled_start->format('H:i') }}</div>
                                            <div class="text-[10px] font-medium" style="color: var(--text-muted);">{{ $appt->duration_min }} min</div>
                                        </div>
                                        <div class="min-w-0 space-y-1">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <a href="{{ route('app.patients.show', $appt->patient_id) }}" class="font-bold text-sm hover:underline">{{ $appt->patient?->name }}</a>
                                                <x-ui.badge tone="info">{{ $appt->statusLabel() }}</x-ui.badge>
                                                @if(! $appt->is_notified)
                                                    <x-ui.badge tone="warning">Sin notificar</x-ui.badge>
                                                @endif
                                            </div>
                                            <p class="text-xs" style="color: var(--text-secondary);">{{ $appt->reason }}</p>
                                            <div class="text-[11px]" style="color: var(--text-muted);">
                                                {{ $appt->owner?->full_name }} ({{ $appt->owner?->phone }}) · {{ $appt->veterinarian?->name ?? 'Sin asignar' }}
                                            </div>
                                        </div>
                                    </div>

                                    @can('clinical.records.create')
                                        <form method="POST" action="{{ route('app.appointments.attend', $appt) }}" class="shrink-0">
                                            @csrf
                                            <button type="submit" data-loading-text="Abriendo..." class="vetco-btn vetco-btn-primary w-full sm:w-auto text-xs py-1.5 px-3.5 min-h-[36px]">
                                                {{ $appt->clinicalRecord ? 'Ver Historia' : 'Atender' }}
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            @empty
                                <x-ui.empty-state
                                    icon="calendar"
                                    title="Sin citas programadas para hoy"
                                    description="Agenda consultas, vacunaciones o controles con recordatorio automático de Google Calendar."
                                >
                                    @can('appointments.create')
                                        <x-slot:actions>
                                            <a href="{{ route('app.appointments.index') }}" class="vetco-btn vetco-btn-primary text-xs">Abrir Agenda</a>
                                        </x-slot:actions>
                                    @endcan
                                </x-ui.empty-state>
                            @endforelse
                        </div>
                    </section>
                @endif

                @if($canClinical)
                    <section class="{{ $canAppointments ? '' : 'xl:col-span-3' }} vetco-card overflow-hidden">
                        <div class="px-5 py-4 border-b flex items-center justify-between gap-2" style="border-color: var(--border-subtle); background: var(--surface-subtle);">
                            <div>
                                <h3 class="text-sm font-bold">Últimas Historias</h3>
                                <p class="text-xs" style="color: var(--text-muted);">Actividad clínica reciente</p>
                            </div>
                            <a href="{{ route('app.clinical.index') }}" class="text-xs font-semibold hover:underline" style="color: var(--brand-primary-light);">Ver todas →</a>
                        </div>

                        <div class="p-4 space-y-2.5">
                            @forelse($recentRecords as $rec)
                                <a href="{{ route('app.clinical.show', $rec) }}" class="block rounded-xl p-3.5 border transition hover:border-blue-400/50 space-y-1" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="font-mono font-bold" style="color: var(--brand-primary-light);">{{ $rec->record_number }}</span>
                                        <span class="tabular-nums text-[11px]" style="color: var(--text-muted);">{{ $rec->consultation_date->format('d/m/Y') }}</span>
                                    </div>
                                    <div class="text-sm font-bold">{{ $rec->patient?->name }} <span class="text-xs font-normal" style="color: var(--text-muted);">· {{ $rec->owner?->full_name }}</span></div>
                                    <div class="text-xs truncate" style="color: var(--text-secondary);">{{ $rec->final_diagnosis ?: $rec->chief_complaint }}</div>
                                </a>
                            @empty
                                <x-ui.empty-state
                                    icon="file-medical"
                                    title="Sin historias clínicas aún"
                                    description="Crea la primera historia oficial VETCO de 8 secciones."
                                />
                            @endforelse
                        </div>
                    </section>
                @endif
            </div>
        @endif
    </div>
@endsection
