@extends('layouts.app')

@section('title', 'Agenda y Citas')
@section('page_title', 'Agenda y Citas')

@section('content')
    <div class="space-y-5">
        <x-ui.page-header
            title="Agenda Clínica y Recordatorios"
            subtitle="Organiza consultas, controles y vacunaciones; envía WhatsApp (+52) con enlace directo a Google Calendar."
        >
            <x-slot:actions>
                @can('appointments.create')
                    <button type="button" onclick="openAppointmentModal(null)" class="vetco-btn vetco-btn-primary text-xs">
                        <x-ui.icon name="calendar" class="h-4 w-4" />
                        <span>+ Nueva Cita</span>
                    </button>
                @endcan
            </x-slot:actions>
        </x-ui.page-header>

        <!-- Tira compacta de accesos rápidos y contadores -->
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-1.5" role="navigation" aria-label="Filtros rápidos de citas">
                <a
                    href="{{ route('app.appointments.index', ['view' => 'day', 'date' => today()->toDateString()]) }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold border transition"
                    style="{{ $viewMode === 'day' && $anchorDate->isToday() && ! request('quick') ? 'background: var(--brand-primary-soft); border-color: var(--brand-primary); color: var(--brand-primary-light);' : 'background: var(--surface-card); border-color: var(--border-subtle); color: var(--text-secondary);' }}"
                >
                    <span>Citas de Hoy</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[11px] tabular-nums" style="background: var(--surface-subtle);">{{ $kpis['today'] }}</span>
                </a>

                <a
                    href="{{ route('app.appointments.index', ['view' => 'list', 'quick' => 'overdue']) }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold border transition"
                    style="{{ request('quick') === 'overdue' ? 'background: var(--status-danger-bg); border-color: var(--status-danger); color: var(--status-danger);' : 'background: var(--surface-card); border-color: var(--border-subtle); color: var(--text-secondary);' }}"
                >
                    <span>Atrasadas</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[11px] tabular-nums" style="background: var(--surface-subtle);">{{ $kpis['overdue'] }}</span>
                </a>

                <a
                    href="{{ route('app.appointments.index', ['view' => 'list', 'quick' => 'upcoming']) }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold border transition"
                    style="{{ request('quick') === 'upcoming' ? 'background: var(--status-ok-bg); border-color: var(--status-ok); color: var(--status-ok);' : 'background: var(--surface-card); border-color: var(--border-subtle); color: var(--text-secondary);' }}"
                >
                    <span>Próximas</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[11px] tabular-nums" style="background: var(--surface-subtle);">{{ $kpis['upcoming'] }}</span>
                </a>

                <a
                    href="{{ route('app.appointments.index', ['view' => 'list', 'quick' => 'unnotified']) }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold border transition"
                    style="{{ request('quick') === 'unnotified' ? 'background: var(--status-warn-bg); border-color: var(--status-warn); color: var(--status-warn);' : 'background: var(--surface-card); border-color: var(--border-subtle); color: var(--text-secondary);' }}"
                >
                    <span>Sin Notificar</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[11px] tabular-nums" style="background: var(--surface-subtle);">{{ $kpis['unnotified'] }}</span>
                </a>
            </div>
        </div>

        <!-- Barra unificada de Vistas + Navegación Temporal + Filtros Completos -->
        <div class="vetco-card p-4 space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 pb-3 border-b" style="border-color: var(--border-subtle);">
                <div class="flex flex-wrap items-center gap-2">
                    <div class="inline-flex rounded-xl p-1 border" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                        @foreach(['day' => 'Timeline Día', 'list' => 'Lista Tabulada', 'week' => 'Semanal', 'month' => 'Mensual'] as $modeKey => $modeLabel)
                            <a
                                href="{{ route('app.appointments.index', array_merge(request()->query(), ['view' => $modeKey])) }}"
                                class="px-3 py-1.5 rounded-lg text-xs font-semibold transition"
                                style="{{ $viewMode === $modeKey ? 'background: var(--brand-primary-strong); color: #fff;' : 'color: var(--text-secondary);' }}"
                            >{{ $modeLabel }}</a>
                        @endforeach
                    </div>

                    <form method="POST" action="{{ route('app.appointments.pin-view') }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="view" value="{{ $viewMode }}">
                        <button type="submit" data-no-spinner class="vetco-btn vetco-btn-ghost text-xs py-1.5 px-2.5 min-h-[34px]">
                            {{ auth()->user()->preferred_agenda_view === $viewMode ? '★ Preferida' : '☆ Fijar vista' }}
                        </button>
                    </form>
                </div>

                @if($viewMode !== 'list')
                    <div class="flex items-center gap-1.5">
                        <a href="{{ route('app.appointments.index', array_merge(request()->query(), ['view' => $viewMode, 'date' => $prevDate])) }}" class="vetco-btn vetco-btn-outline text-xs py-1 px-3 min-h-[34px]">←</a>
                        <span class="text-xs sm:text-sm font-bold capitalize px-2">{{ $periodLabel }}</span>
                        <a href="{{ route('app.appointments.index', array_merge(request()->query(), ['view' => $viewMode, 'date' => today()->toDateString()])) }}" class="vetco-btn vetco-btn-outline text-xs py-1 px-3 min-h-[34px]">Hoy</a>
                        <a href="{{ route('app.appointments.index', array_merge(request()->query(), ['view' => $viewMode, 'date' => $nextDate])) }}" class="vetco-btn vetco-btn-outline text-xs py-1 px-3 min-h-[34px]">→</a>
                    </div>
                @endif
            </div>

            <form method="GET" action="{{ route('app.appointments.index') }}" class="space-y-2.5">
                <input type="hidden" name="view" value="{{ $viewMode }}">
                <input type="hidden" name="date" value="{{ $anchorDate->toDateString() }}">

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2.5">
                    <input type="search" name="q" value="{{ $search }}" class="vetco-input lg:col-span-2 text-xs" placeholder="Buscar paciente, propietario, teléfono o motivo...">
                    <select name="status" class="vetco-input text-xs">
                        <option value="">Estado: Todos</option>
                        @foreach(\App\Modules\Appointments\Models\Appointment::STATUSES as $stKey => $stLabel)
                            <option value="{{ $stKey }}" @selected($statusFilter === $stKey)>{{ $stLabel }}</option>
                        @endforeach
                    </select>
                    <select name="type_id" class="vetco-input text-xs">
                        <option value="">Tipo: Todos</option>
                        @foreach($types as $type)
                            <option value="{{ $type->id }}" @selected($typeFilter === $type->id)>{{ $type->name }}</option>
                        @endforeach
                    </select>
                    <select name="vet_id" class="vetco-input text-xs">
                        <option value="">Médico: Todos</option>
                        @foreach($veterinarians as $vet)
                            <option value="{{ $vet->id }}" @selected($vetFilter === $vet->id)>{{ $vet->name }}</option>
                        @endforeach
                    </select>
                    <div class="flex gap-1.5">
                        <button type="submit" class="vetco-btn vetco-btn-primary text-xs flex-1">Filtrar</button>
                        <a href="{{ route('app.appointments.index', ['view' => $viewMode]) }}" class="vetco-btn vetco-btn-outline text-xs px-2.5" title="Limpiar">✕</a>
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    <select name="priority" class="vetco-input text-xs">
                        <option value="">Prioridad: Todas</option>
                        <option value="normal" @selected($priorityFilter === 'normal')>Normal</option>
                        <option value="urgente" @selected($priorityFilter === 'urgente')>Urgente</option>
                    </select>
                    <select name="notified" class="vetco-input text-xs">
                        <option value="">Recordatorio: Todos</option>
                        <option value="yes" @selected($notifiedFilter === 'yes')>Notificadas</option>
                        <option value="no" @selected($notifiedFilter === 'no')>Sin notificar</option>
                    </select>
                    @if($viewMode === 'list')
                        <input type="date" name="date_from" value="{{ $dateFrom }}" class="vetco-input text-xs" title="Desde">
                        <input type="date" name="date_to" value="{{ $dateTo }}" class="vetco-input text-xs" title="Hasta">
                    @endif
                </div>

                @if($viewMode === 'list')
                    <div class="flex flex-wrap gap-1.5 pt-1">
                        @foreach(['all' => 'Todas', 'today' => 'Hoy', 'upcoming' => 'Próximas', 'overdue' => 'Atrasadas', 'urgent' => 'Urgentes', 'unnotified' => 'Sin notificar'] as $qk => $ql)
                            <a
                                href="{{ route('app.appointments.index', array_merge(request()->query(), ['view' => 'list', 'quick' => $qk])) }}"
                                class="vetco-badge py-1 px-3"
                                style="{{ $quickFilter === $qk ? 'background: var(--brand-primary-strong); color: #fff;' : 'background: var(--surface-subtle); color: var(--text-secondary);' }}"
                            >{{ $ql }}</a>
                        @endforeach
                    </div>
                @endif
            </form>
        </div>

        <!-- ESCENARIO ACTIVO -->
        @if($viewMode === 'day')
            <div class="space-y-3">
                @forelse($appointments as $appt)
                    <article class="vetco-card overflow-hidden flex flex-col lg:flex-row">
                        <!-- Franja de color por tipo + Horario -->
                        <div class="lg:w-32 p-4 flex lg:flex-col items-center justify-between lg:justify-center gap-1 border-b lg:border-b-0 lg:border-r shrink-0" style="background: var(--surface-subtle); border-color: var(--border-subtle); border-left: 4px solid {{ $appt->type?->color_hex ?? '#3b82f6' }};">
                            <span class="text-lg font-extrabold tabular-nums">{{ $appt->scheduled_start->format('H:i') }}</span>
                            <span class="text-xs font-medium" style="color: var(--text-muted);">{{ $appt->scheduled_end->format('H:i') }} · {{ $appt->duration_min }}m</span>
                        </div>

                        <div class="flex-1 p-4 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                            <div class="space-y-1.5 min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <a href="{{ route('app.patients.show', $appt->patient_id) }}" class="text-base font-bold hover:underline">{{ $appt->patient?->name }}</a>
                                    <x-ui.badge tone="primary">{{ $appt->type?->name }}</x-ui.badge>
                                    <x-ui.badge :tone="$appt->isOverdue() ? 'danger' : 'info'">{{ $appt->isOverdue() ? 'Atrasada · ' : '' }}{{ $appt->statusLabel() }}</x-ui.badge>
                                    @if($appt->priority === 'urgente')
                                        <x-ui.badge tone="danger">Urgente</x-ui.badge>
                                    @endif
                                    @if($appt->is_notified)
                                        <x-ui.badge tone="success">Notificada</x-ui.badge>
                                    @endif
                                </div>
                                <p class="text-sm" style="color: var(--text-secondary);">{{ $appt->reason }}</p>
                                <div class="text-xs" style="color: var(--text-muted);">
                                    <strong>{{ $appt->owner?->full_name }}</strong> ({{ $appt->owner?->phone }}) · Médico: {{ $appt->veterinarian?->name ?? 'Sin asignar' }}
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                @can('remind', $appt)
                                    <button type="button" class="vetco-btn vetco-btn-outline text-xs py-1.5 px-3 min-h-[36px]" onclick="openReminderModal({{ Js::from([
                                        'remind_url' => route('app.appointments.remind', $appt),
                                        'patient' => $appt->patient?->name,
                                        'owner' => $appt->owner?->full_name,
                                        'date_label' => $appt->scheduled_start->format('d/m/Y H:i'),
                                        'message' => $appt->rendered_reminder_message,
                                        'whatsapp_url' => $appt->whatsapp_url,
                                        'mailto_url' => $appt->mailto_url,
                                        'gcal_url' => $appt->google_calendar_url,
                                        'share_url' => $appt->calendarShareUrl(),
                                    ]) }})">Recordar / Calendar</button>
                                @endcan
                                @can('billing.invoices.create')
                                    <a href="{{ route('app.billing.pos.index', ['appointment_id' => $appt->id]) }}" class="vetco-btn vetco-btn-outline text-xs py-1.5 px-3 min-h-[36px]">Cobrar en POS</a>
                                @endcan
                                @can('update', $appt)
                                    <form method="POST" action="{{ route('app.appointments.attend', $appt) }}">
                                        @csrf
                                        <button type="submit" data-loading-text="Abriendo..." class="vetco-btn vetco-btn-primary text-xs py-1.5 px-3.5 min-h-[36px]">
                                            {{ $appt->clinicalRecord ? 'Ver Historia' : 'Atender' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('app.appointments.status', $appt) }}">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" onchange="this.form.submit()" class="vetco-input text-xs py-1 min-h-[36px] w-auto">
                                            @foreach(\App\Modules\Appointments\Models\Appointment::STATUSES as $sk => $sl)
                                                <option value="{{ $sk }}" @selected($appt->status === $sk)>{{ $sl }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                @endcan
                            </div>
                        </div>
                    </article>
                @empty
                    <x-ui.empty-state icon="calendar" title="Sin citas para este día" description="Agenda una nueva consulta, vacuna o procedimiento con enlace a Google Calendar." />
                @endforelse
            </div>
        @elseif($viewMode === 'list')
            <!-- VISTA LISTA TABULADA PROFESIONAL -->
            <div class="vetco-card overflow-hidden">
                <div class="hidden md:block overflow-x-auto">
                    <table class="vetco-table">
                        <thead>
                            <tr>
                                <th>Fecha / Hora</th>
                                <th>Paciente / Propietario</th>
                                <th>Tipo y Motivo</th>
                                <th>Médico</th>
                                <th>Estado / Aviso</th>
                                <th class="text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($appointments as $appt)
                                <tr>
                                    <td class="whitespace-nowrap">
                                        <div class="font-bold tabular-nums text-xs">{{ $appt->scheduled_start->format('d/m/Y') }}</div>
                                        <div class="text-xs tabular-nums" style="color: var(--brand-primary-light);">{{ $appt->scheduled_start->format('H:i') }} ({{ $appt->duration_min }}m)</div>
                                    </td>
                                    <td class="text-xs">
                                        <a href="{{ route('app.patients.show', $appt->patient_id) }}" class="font-bold hover:underline">{{ $appt->patient?->name }}</a>
                                        <div style="color: var(--text-muted);">{{ $appt->owner?->full_name }} · {{ $appt->owner?->phone }}</div>
                                    </td>
                                    <td class="text-xs max-w-xs">
                                        <div class="flex items-center gap-1.5">
                                            <x-ui.badge tone="primary" class="text-[10px]">{{ $appt->type?->name }}</x-ui.badge>
                                            @if($appt->priority === 'urgente')<x-ui.badge tone="danger" class="text-[10px]">Urgente</x-ui.badge>@endif
                                        </div>
                                        <div class="truncate mt-1" style="color: var(--text-secondary);">{{ $appt->reason }}</div>
                                    </td>
                                    <td class="text-xs">{{ $appt->veterinarian?->name ?? 'Sin asignar' }}</td>
                                    <td class="whitespace-nowrap">
                                        <div class="flex flex-col gap-1 items-start">
                                            <x-ui.badge :tone="$appt->isOverdue() ? 'danger' : 'info'">{{ $appt->statusLabel() }}</x-ui.badge>
                                            <span class="text-[10.5px]" style="color: {{ $appt->is_notified ? 'var(--status-ok)' : 'var(--status-warn)' }};">
                                                {{ $appt->is_notified ? '✓ Notificada' : '• Pendiente aviso' }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="text-right whitespace-nowrap">
                                        <div class="inline-flex gap-1.5">
                                            @can('remind', $appt)
                                                <button type="button" class="vetco-btn vetco-btn-outline text-xs py-1 px-2.5 min-h-[32px]" onclick="openReminderModal({{ Js::from([
                                                    'remind_url' => route('app.appointments.remind', $appt),
                                                    'patient' => $appt->patient?->name,
                                                    'owner' => $appt->owner?->full_name,
                                                    'date_label' => $appt->scheduled_start->format('d/m/Y H:i'),
                                                    'message' => $appt->rendered_reminder_message,
                                                    'whatsapp_url' => $appt->whatsapp_url,
                                                    'mailto_url' => $appt->mailto_url,
                                                    'gcal_url' => $appt->google_calendar_url,
                                                    'share_url' => $appt->calendarShareUrl(),
                                                ]) }})">Calendar</button>
                                            @endcan
                                            @can('billing.invoices.create')
                                                <a href="{{ route('app.billing.pos.index', ['appointment_id' => $appt->id]) }}" class="vetco-btn vetco-btn-outline text-xs py-1 px-2.5 min-h-[32px]">Cobrar</a>
                                            @endcan
                                            @can('update', $appt)
                                                <form method="POST" action="{{ route('app.appointments.attend', $appt) }}">
                                                    @csrf
                                                    <button type="submit" class="vetco-btn vetco-btn-primary text-xs py-1 px-2.5 min-h-[32px]">Atender</button>
                                                </form>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="p-6"><x-ui.empty-state icon="calendar" title="No hay citas con los filtros seleccionados" /></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="md:hidden divide-y" style="border-color: var(--border-subtle);">
                    @forelse($appointments as $appt)
                        <div class="p-4 space-y-2">
                            <div class="flex justify-between text-xs">
                                <strong style="color: var(--brand-primary-light);">{{ $appt->scheduled_start->format('d/m/Y H:i') }}</strong>
                                <x-ui.badge :tone="$appt->isOverdue() ? 'danger' : 'info'">{{ $appt->statusLabel() }}</x-ui.badge>
                            </div>
                            <div class="font-bold">{{ $appt->patient?->name }} · <span class="text-xs font-normal" style="color: var(--text-muted);">{{ $appt->owner?->full_name }}</span></div>
                            <p class="text-xs" style="color: var(--text-secondary);">{{ $appt->reason }}</p>
                        </div>
                    @empty
                        <div class="p-5"><x-ui.empty-state icon="calendar" title="Sin citas" /></div>
                    @endforelse
                </div>
            </div>
        @elseif($viewMode === 'week')
            <div class="grid grid-cols-1 md:grid-cols-7 gap-3">
                @for($d = $rangeStart->copy(); $d->lte($rangeEnd); $d->addDay())
                    @php $dayKey = $d->toDateString(); $dayItems = $appointmentsByDate->get($dayKey, collect()); @endphp
                    <div class="vetco-card p-3 space-y-2 min-h-[210px]" style="{{ $d->isToday() ? 'border-color: var(--brand-primary);' : '' }}">
                        <div class="flex items-center justify-between pb-2 border-b" style="border-color: var(--border-subtle);">
                            <div>
                                <div class="text-[10.5px] uppercase font-bold" style="color: var(--text-muted);">{{ $d->translatedFormat('D') }}</div>
                                <div class="text-sm font-extrabold">{{ $d->format('d/m') }}</div>
                            </div>
                            <button type="button" onclick="openAppointmentModal('{{ $dayKey }}')" class="text-xs font-bold px-2 py-0.5 rounded-lg" style="background: var(--brand-primary-soft); color: var(--brand-primary-light);">+</button>
                        </div>
                        @forelse($dayItems as $item)
                            <a href="{{ route('app.appointments.index', ['view' => 'day', 'date' => $dayKey]) }}" class="block rounded-lg p-2 text-xs border hover:border-blue-400 transition" style="background: var(--surface-subtle); border-color: var(--border-subtle); border-left: 3px solid {{ $item->type?->color_hex ?? '#3b82f6' }};">
                                <div class="font-bold tabular-nums">{{ $item->scheduled_start->format('H:i') }} · {{ $item->patient?->name }}</div>
                                <div class="truncate text-[11px]" style="color: var(--text-muted);">{{ $item->type?->name }}</div>
                            </a>
                        @empty
                            <p class="text-[11px]" style="color: var(--text-muted);">Libre</p>
                        @endforelse
                    </div>
                @endfor
            </div>
        @elseif($viewMode === 'month')
            <div class="vetco-card p-3 overflow-x-auto">
                <div class="grid grid-cols-7 gap-2 min-w-[680px]">
                    @foreach(['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'] as $wk)
                        <div class="text-center text-xs font-bold uppercase py-1.5" style="color: var(--text-muted);">{{ $wk }}</div>
                    @endforeach
                    @for($d = $rangeStart->copy(); $d->lte($rangeEnd); $d->addDay())
                        @php $dayKey = $d->toDateString(); $dayItems = $appointmentsByDate->get($dayKey, collect()); @endphp
                        <a
                            href="{{ route('app.appointments.index', ['view' => 'day', 'date' => $dayKey]) }}"
                            class="rounded-xl p-2 min-h-[88px] border flex flex-col justify-between transition hover:border-blue-400"
                            style="background: {{ $d->month === $anchorDate->month ? 'var(--surface-subtle)' : 'transparent' }}; border-color: {{ $d->isToday() ? 'var(--brand-primary)' : 'var(--border-subtle)' }}; opacity: {{ $d->month === $anchorDate->month ? '1' : '0.42' }};"
                        >
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold">{{ $d->day }}</span>
                                @if($dayItems->isNotEmpty())
                                    <x-ui.badge tone="primary" class="text-[10px] py-0 px-1.5">{{ $dayItems->count() }}</x-ui.badge>
                                @endif
                            </div>
                            <div class="space-y-0.5 mt-1">
                                @foreach($dayItems->take(2) as $it)
                                    <div class="text-[10.5px] truncate">{{ $it->scheduled_start->format('H:i') }} {{ $it->patient?->name }}</div>
                                @endforeach
                            </div>
                        </a>
                    @endfor
                </div>
            </div>
        @endif
    </div>

    <!-- Modal Nueva Cita -->
    <dialog id="modal-appointment" class="vetco-dialog max-w-xl w-[calc(100%-2rem)]">
        <form method="POST" action="{{ route('app.appointments.store') }}" class="p-6 space-y-4">
            @csrf
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-bold">Agendar Nueva Cita</h3>
                <button type="button" onclick="this.closest('dialog').close()" class="text-sm px-2 py-1" style="color: var(--text-muted);">✕</button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="sm:col-span-2">
                    <label for="appt-patient-select-search" class="block text-xs font-semibold mb-1">Paciente *</label>
                    <x-ui.searchable-select
                        id="appt-patient-select"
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
                    <label class="block text-xs font-semibold mb-1">Fecha *</label>
                    <input type="date" id="appt-date-input" name="scheduled_date" value="{{ $anchorDate->toDateString() }}" required class="vetco-input">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Hora *</label>
                        <input type="time" name="scheduled_time" value="10:00" required class="vetco-input">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Duración *</label>
                        <select name="duration_min" required class="vetco-input">
                            @foreach([15, 20, 30, 45, 60, 90, 120] as $min)
                                <option value="{{ $min }}" @selected($min === 30)>{{ $min }}m</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Tipo de cita *</label>
                    <select name="appointment_type_id" required class="vetco-input">
                        @foreach($types as $type)
                            <option value="{{ $type->id }}">{{ $type->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Médico Veterinario</label>
                    <select name="veterinarian_id" class="vetco-input">
                        <option value="">Sin asignar</option>
                        @foreach($veterinarians as $vet)
                            <option value="{{ $vet->id }}">{{ $vet->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Prioridad *</label>
                    <select name="priority" required class="vetco-input">
                        <option value="normal">Normal</option>
                        <option value="urgente">Urgente</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Estado inicial *</label>
                    <select name="status" required class="vetco-input">
                        <option value="programada">Programada</option>
                        <option value="confirmada">Confirmada</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold mb-1">Motivo de la cita *</label>
                    <textarea name="reason" rows="2" required minlength="3" class="vetco-input"></textarea>
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold mb-1">Notas internas</label>
                    <input type="text" name="internal_notes" class="vetco-input">
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:flex-wrap gap-3 pt-1">
                <x-ui.toggle name="is_shared_with_owner" :checked="true" label="Visible en Portal del Propietario" />
                <x-ui.toggle name="allow_overlap" label="Permitir empalme de horario" />
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="this.closest('dialog').close()" class="vetco-btn vetco-btn-outline">Cancelar</button>
                <button type="submit" data-loading-text="Agendando..." class="vetco-btn vetco-btn-primary">Guardar Cita</button>
            </div>
        </form>
    </dialog>

    <!-- Modal Recordatorio + Google Calendar -->
    <dialog id="modal-reminder" class="vetco-dialog max-w-lg w-[calc(100%-2rem)]">
        <div class="p-6 space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-bold">Recordatorio y Google Calendar</h3>
                    <p id="rem-meta" class="text-xs" style="color: var(--text-muted);"></p>
                </div>
                <button type="button" onclick="this.closest('dialog').close()" class="text-sm px-2 py-1" style="color: var(--text-muted);">✕</button>
            </div>

            <div class="rounded-xl p-3 border text-xs space-y-1.5" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                <div class="font-semibold">Enlace para que el propietario agregue la cita a su Google Calendar:</div>
                <div class="flex items-center gap-2">
                    <input type="text" id="rem-share-url" readonly class="vetco-input text-xs min-h-[36px]">
                    <button type="button" onclick="copyShareUrl()" class="vetco-btn vetco-btn-outline text-xs min-h-[36px]">Copiar</button>
                </div>
            </div>

            <form id="form-reminder-log" method="POST" action="" class="space-y-3">
                @csrf
                <input type="hidden" id="rem-channel" name="channel" value="whatsapp">
                <div>
                    <label class="block text-xs font-semibold mb-1">Mensaje editable</label>
                    <textarea id="rem-message" name="message_body" rows="4" class="vetco-input text-xs"></textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <a id="rem-wa-link" href="#" target="_blank" rel="noopener noreferrer" onclick="submitReminderChannel('whatsapp')" class="vetco-btn text-xs" style="background: #16a34a; color: #fff;">Enviar WhatsApp (+52)</a>
                    <a id="rem-mail-link" href="#" onclick="submitReminderChannel('email')" class="vetco-btn vetco-btn-outline text-xs">Enviar por Correo</a>
                    <a id="rem-gcal-link" href="#" target="_blank" rel="noopener noreferrer" class="vetco-btn vetco-btn-outline text-xs">Abrir Google Calendar</a>
                    <button type="button" onclick="submitReminderChannel('gcal_link', true)" class="vetco-btn vetco-btn-primary text-xs">Marcar Notificada</button>
                </div>
            </form>
        </div>
    </dialog>

    <script>
        function openAppointmentModal(dateStr) {
            if (dateStr) document.getElementById('appt-date-input').value = dateStr;
            document.getElementById('modal-appointment').showModal();
        }
        function openReminderModal(data) {
            document.getElementById('form-reminder-log').action = data.remind_url;
            document.getElementById('rem-meta').textContent = `${data.patient} · ${data.owner} (${data.date_label})`;
            document.getElementById('rem-message').value = data.message || '';
            document.getElementById('rem-share-url').value = data.share_url || '';
            document.getElementById('rem-wa-link').href = data.whatsapp_url || '#';
            const mailBtn = document.getElementById('rem-mail-link');
            if (data.mailto_url) { mailBtn.href = data.mailto_url; mailBtn.classList.remove('hidden'); } else { mailBtn.classList.add('hidden'); }
            document.getElementById('rem-gcal-link').href = data.gcal_url || '#';
            document.getElementById('modal-reminder').showModal();
        }
        function submitReminderChannel(channel, submitNow = false) {
            document.getElementById('rem-channel').value = channel;
            if (submitNow) document.getElementById('form-reminder-log').submit();
            else setTimeout(() => document.getElementById('form-reminder-log').submit(), 250);
        }
        function copyShareUrl() {
            const input = document.getElementById('rem-share-url');
            input.select();
            navigator.clipboard?.writeText(input.value);
        }
    </script>
@endsection
