@extends('layouts.portal')

@section('title', 'Mi Portal')

@section('content')
    <div id="portal-app" class="space-y-6">
        <!-- FILTRO GLOBAL TÁCTIL POR MASCOTA (oculto en Inicio; visible en Citas, Salud, Estética y Recibos) -->
        @if($patients->count() > 1)
            <div id="portal-pet-filter-bar" class="hidden portal-snap-row flex items-center gap-2 overflow-x-auto pb-1 -mx-4 px-4 sm:mx-0 sm:px-0" role="group" aria-label="Filtrar por mascota">
                <button
                    type="button"
                    data-pet-filter="all"
                    class="portal-pet-chip is-active shrink-0"
                    aria-pressed="true"
                >
                    Todas ({{ $patients->count() }})
                </button>
                @foreach($patients as $petChip)
                    <button
                        type="button"
                        data-pet-filter="{{ $petChip->id }}"
                        class="portal-pet-chip shrink-0"
                        aria-pressed="false"
                    >
                        {{ $petChip->name }}
                    </button>
                @endforeach
            </div>
        @endif

        <!-- =================================================================
             PESTAÑA 1: INICIO (Editorial Nike Home)
             ================================================================= -->
        <section data-portal-panel="home" class="portal-fade-in space-y-7">
            <!-- Hero Saludo + Acceso rápido clínica -->
            <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                <div class="space-y-1">
                    <p class="text-xs font-bold uppercase tracking-[0.16em]" style="color: var(--brand-primary-light);">
                        Mi Espacio Veterinario
                    </p>
                    <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight leading-none">
                        Hola, {{ $firstName }}
                    </h1>
                    <p class="text-sm pt-1 max-w-xl" style="color: var(--text-muted);">
                        Tus mascotas, próximas citas, cartilla preventiva y todo lo que tu veterinario comparte contigo en un solo lugar.
                    </p>
                </div>

                @if($clinicWhatsappUrl)
                    <a
                        href="{{ $clinicWhatsappUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="portal-pill-btn portal-pill-outline self-start sm:self-end shrink-0"
                    >
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="#25D366" aria-hidden="true">
                            <path d="M20.52 3.48A11.86 11.86 0 0 0 12.06 0C5.49 0 .15 5.34.15 11.91c0 2.1.55 4.15 1.6 5.96L0 24l6.3-1.65a11.87 11.87 0 0 0 5.76 1.47h.01c6.57 0 11.91-5.34 11.91-11.91 0-3.18-1.24-6.17-3.46-8.43Zm-8.46 18.32h-.01a9.87 9.87 0 0 1-5.03-1.38l-.36-.21-3.74.98 1-3.64-.24-.37a9.88 9.88 0 0 1-1.52-5.27c0-5.46 4.44-9.9 9.91-9.9 2.64 0 5.13 1.03 7 2.9a9.84 9.84 0 0 1 2.9 7c0 5.47-4.44 9.9-9.91 9.9Zm5.43-7.42c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.07-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.48 0 1.47 1.07 2.89 1.22 3.09.15.2 2.1 3.21 5.09 4.5.71.31 1.27.49 1.7.63.72.23 1.37.2 1.88.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.12-.27-.2-.57-.35Z"/>
                        </svg>
                        <span>Escribir a la clínica</span>
                    </a>
                @endif
            </div>

            <!-- TARJETA HERO DE PRÓXIMA CITA (estilo Nike Event Card) -->
            @if($nextAppointment)
                <div
                    data-pet-item="{{ $nextAppointment->patient_id }}"
                    class="portal-hero-surface relative overflow-hidden rounded-3xl p-5 sm:p-7 border"
                >
                    <x-ui.species-watermark
                        :species="$nextAppointment->patient?->species"
                        :breed="$nextAppointment->patient?->breed"
                        :avatar-url="$nextAppointment->patient?->avatarUrl()"
                        :visual-mode="$nextAppointment->patient?->resolvedPortalVisualMode() ?? 'system'"
                        size="lg"
                    />

                    <div class="relative z-10 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
                        <div class="space-y-3 max-w-2xl">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-[11px] font-bold uppercase tracking-wider" style="background: var(--brand-primary); color: var(--brand-primary-ink);">
                                    Próxima Cita
                                </span>
                                <span class="inline-flex items-center rounded-full px-3 py-1 text-[11px] font-semibold border" style="background: var(--surface-card); border-color: var(--border-subtle); color: var(--text-secondary);">
                                    {{ $nextAppointment->statusLabel() }}
                                </span>
                            </div>

                            <div class="flex items-baseline gap-3 flex-wrap">
                                <span class="text-2xl sm:text-3xl font-extrabold tracking-tight tabular-nums">
                                    {{ $nextAppointment->scheduled_start->translatedFormat('d M · H:i') }}
                                </span>
                                <span class="text-sm font-semibold" style="color: var(--brand-primary-light);">
                                    {{ $nextAppointment->patient?->name }}
                                </span>
                            </div>

                            <p class="text-sm" style="color: var(--text-secondary);">
                                {{ $nextAppointment->reason }}
                                @if($nextAppointment->veterinarian)
                                    <span style="color: var(--text-muted);"> · {{ $nextAppointment->veterinarian->name }}</span>
                                @endif
                            </p>

                            @if($nextAppointment->branch?->address)
                                <p class="text-xs" style="color: var(--text-muted);">
                                    {{ $nextAppointment->branch->address }}
                                </p>
                            @endif
                        </div>

                        <div class="flex flex-col sm:flex-row lg:flex-col gap-2.5 shrink-0">
                            <a
                                href="{{ $nextAppointment->google_calendar_url }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="portal-pill-btn portal-pill-primary justify-center"
                            >
                                <x-ui.icon name="calendar" class="h-4 w-4" />
                                <span>Agregar a Google Calendar</span>
                            </a>
                            @if($upcomingAppointments->count() > 1)
                                <button
                                    type="button"
                                    data-portal-tab-trigger="appointments"
                                    class="portal-pill-btn portal-pill-outline justify-center cursor-pointer"
                                >
                                    Ver las {{ $upcomingAppointments->count() }} citas
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            <!-- CARRUSEL DE MASCOTAS (Nike Member Pass · Swipe en móvil / Grid en compu) -->
            <div class="space-y-3.5">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-lg sm:text-xl font-extrabold tracking-tight">Mis Mascotas</h2>
                        <p class="text-xs" style="color: var(--text-muted);">
                            {{ $patients->count() }} {{ $patients->count() === 1 ? 'expediente activo' : 'expedientes activos · desliza para ver todas' }}
                        </p>
                    </div>
                </div>

                @if($patients->isNotEmpty())
                    <div class="portal-snap-row flex lg:grid lg:grid-cols-3 gap-4 overflow-x-auto snap-x snap-mandatory -mx-4 px-4 lg:mx-0 lg:px-0 pb-2">
                        @foreach($patients as $pet)
                            <article
                                data-pet-card="{{ $pet->id }}"
                                class="vetco-card relative overflow-hidden rounded-3xl p-5 sm:p-6 min-w-[82%] sm:min-w-[340px] lg:min-w-0 snap-start flex flex-col justify-between min-h-[188px] transition hover:border-blue-400/50"
                            >
                                <x-ui.species-watermark
                                    :species="$pet->species"
                                    :breed="$pet->breed"
                                    :avatar-url="$pet->avatarUrl()"
                                    :visual-mode="$pet->resolvedPortalVisualMode()"
                                    size="lg"
                                />

                                <div class="relative z-10 flex items-start justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="inline-flex items-center rounded-full px-3 py-1 text-[11px] font-bold uppercase tracking-wider" style="background: var(--brand-primary-soft); color: var(--brand-primary-light);">
                                            {{ $pet->species }}
                                        </span>
                                        @if($pet->is_deceased)
                                            <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[10.5px] font-bold border" style="background: var(--surface-subtle); border-color: var(--border-subtle); color: var(--text-muted);">
                                                En memoria
                                            </span>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        @if($pet->hasAvatar())
                                            <form method="POST" action="{{ route('portal.patients.visual-mode', $pet) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="card_visual_mode" value="{{ $pet->resolvedPortalVisualMode() === 'photo' ? 'system' : 'photo' }}">
                                                <button
                                                    type="submit"
                                                    class="inline-flex items-center rounded-full px-2.5 py-1 text-[10.5px] font-semibold border transition hover:opacity-85 cursor-pointer"
                                                    style="background: var(--surface-card); border-color: var(--border-subtle); color: var(--text-secondary);"
                                                    title="Alternar entre foto de tu mascota e ilustración del sistema"
                                                >
                                                    {{ $pet->resolvedPortalVisualMode() === 'photo' ? 'Ver ilustración' : 'Ver foto' }}
                                                </button>
                                            </form>
                                        @endif
                                        @if($pet->current_weight_kg)
                                            <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-bold tabular-nums border" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                                                {{ number_format((float) $pet->current_weight_kg, 2) }} kg
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                <div class="relative z-10 space-y-1 pt-8">
                                    <h3 class="text-2xl font-extrabold tracking-tight leading-none">{{ $pet->name }}</h3>
                                    <p class="text-xs font-medium" style="color: var(--text-secondary);">
                                        {{ $pet->breed ?: 'Raza no especificada' }} · {{ $pet->sex }}
                                    </p>
                                    <p class="text-[11px]" style="color: var(--text-muted);">
                                        {{ $pet->ageLabel() }}
                                        @if($pet->reproductive_status && $pet->reproductive_status !== 'Sin especificar')
                                            · {{ $pet->reproductive_status }}
                                        @endif
                                    </p>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="vetco-card rounded-3xl p-8 text-center space-y-2">
                        <p class="text-sm font-bold">Aún no tienes mascotas vinculadas</p>
                        <p class="text-xs" style="color: var(--text-muted);">Tu clínica las enlazará en tu próxima visita.</p>
                    </div>
                @endif
            </div>

            <!-- ACCESOS EDITORIALES RÁPIDOS (4 Tarjetas Limpias con Contadores) -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <button
                    type="button"
                    data-portal-tab-trigger="appointments"
                    class="vetco-card vetco-card-interactive rounded-3xl p-4 sm:p-5 text-left space-y-3 cursor-pointer"
                >
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-2xl" style="background: var(--brand-primary-soft); color: var(--brand-primary-light);">
                        <x-ui.icon name="calendar" class="h-5 w-5" />
                    </span>
                    <div>
                        <div class="text-2xl font-extrabold tabular-nums">{{ $portalNavCounts['appointments'] }}</div>
                        <div class="text-xs font-bold mt-0.5">Próximas Citas</div>
                        <div class="text-[11px]" style="color: var(--text-muted);">Google Calendar</div>
                    </div>
                </button>

                <button
                    type="button"
                    data-portal-tab-trigger="health"
                    class="vetco-card vetco-card-interactive rounded-3xl p-4 sm:p-5 text-left space-y-3 cursor-pointer"
                >
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-2xl" style="background: var(--status-info-bg); color: var(--status-info);">
                        <x-ui.icon name="file-medical" class="h-5 w-5" />
                    </span>
                    <div>
                        <div class="text-2xl font-extrabold tabular-nums">{{ $portalNavCounts['health'] }}</div>
                        <div class="text-xs font-bold mt-0.5">Salud y Vacunas</div>
                        <div class="text-[11px]" style="color: var(--text-muted);">Recetas y cartilla</div>
                    </div>
                </button>

                <button
                    type="button"
                    data-portal-tab-trigger="grooming"
                    class="vetco-card vetco-card-interactive rounded-3xl p-4 sm:p-5 text-left space-y-3 cursor-pointer"
                >
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-2xl" style="background: var(--status-ok-bg); color: var(--status-ok);">
                        <x-ui.icon name="scissors" class="h-5 w-5" />
                    </span>
                    <div>
                        <div class="text-2xl font-extrabold tabular-nums">{{ $portalNavCounts['grooming'] }}</div>
                        <div class="text-xs font-bold mt-0.5">Estética y Spa</div>
                        <div class="text-[11px]" style="color: var(--text-muted);">Avances y fotos</div>
                    </div>
                </button>

                <button
                    type="button"
                    data-portal-tab-trigger="invoices"
                    class="vetco-card vetco-card-interactive rounded-3xl p-4 sm:p-5 text-left space-y-3 cursor-pointer"
                >
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-2xl" style="background: var(--status-warn-bg); color: var(--status-warn);">
                        <x-ui.icon name="receipt" class="h-5 w-5" />
                    </span>
                    <div>
                        <div class="text-2xl font-extrabold tabular-nums">{{ $portalNavCounts['invoices'] }}</div>
                        <div class="text-xs font-bold mt-0.5">Mis Recibos</div>
                        <div class="text-[11px]" style="color: var(--text-muted);">Tickets digitales</div>
                    </div>
                </button>
            </div>

            <!-- RESUMEN RECIENTE EN INICIO (Última consulta + Última estética o vacuna) -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                @if($sharedRecords->isNotEmpty())
                    @php $latestRec = $sharedRecords->first(); @endphp
                    <article data-pet-item="{{ $latestRec->patient_id }}" class="vetco-card rounded-3xl p-5 sm:p-6 space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-[0.14em]" style="color: var(--brand-primary-light);">Última Consulta Compartida</span>
                            <button type="button" data-portal-tab-trigger="health" class="text-xs font-bold hover:underline cursor-pointer" style="color: var(--text-secondary);">Ver todo →</button>
                        </div>
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <h3 class="text-lg font-extrabold">{{ $latestRec->patient?->name }}</h3>
                                <span class="text-xs font-mono px-2.5 py-0.5 rounded-full border" style="background: var(--surface-subtle); border-color: var(--border-subtle);">{{ $latestRec->record_number }}</span>
                            </div>
                            <p class="text-xs mt-0.5" style="color: var(--text-muted);">
                                {{ $latestRec->consultation_date->format('d/m/Y') }} · {{ $latestRec->vet_name_snapshot }}
                            </p>
                        </div>
                        @if($latestRec->owner_summary || $latestRec->final_diagnosis)
                            <p class="text-sm leading-relaxed line-clamp-3" style="color: var(--text-secondary);">
                                {{ $latestRec->owner_summary ?: $latestRec->final_diagnosis }}
                            </p>
                        @endif
                        <div class="flex flex-wrap gap-2 pt-1">
                            @if($latestRec->treatments->isNotEmpty())
                                <span class="inline-flex items-center rounded-full px-3 py-1 text-[11px] font-semibold" style="background: var(--surface-subtle); color: var(--text-secondary);">
                                    {{ $latestRec->treatments->count() }} medicamento(s) en receta
                                </span>
                            @endif
                            @if($latestRec->attachments->isNotEmpty())
                                <span class="inline-flex items-center rounded-full px-3 py-1 text-[11px] font-semibold" style="background: var(--brand-primary-soft); color: var(--brand-primary-light);">
                                    {{ $latestRec->attachments->count() }} archivo(s) adjunto(s)
                                </span>
                            @endif
                        </div>
                    </article>
                @endif

                @if($sharedGroomingOrders->isNotEmpty())
                    @php $latestGroom = $sharedGroomingOrders->first(); @endphp
                    <article data-pet-item="{{ $latestGroom->patient_id }}" class="vetco-card rounded-3xl p-5 sm:p-6 space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-[0.14em]" style="color: var(--status-ok);">Seguimiento de Estética</span>
                            <button type="button" data-portal-tab-trigger="grooming" class="text-xs font-bold hover:underline cursor-pointer" style="color: var(--text-secondary);">Abrir →</button>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <h3 class="text-lg font-extrabold">{{ $latestGroom->patient?->name }}</h3>
                                <p class="text-xs" style="color: var(--text-muted);">{{ $latestGroom->order_number }} · {{ $latestGroom->scheduled_at?->format('d/m/Y H:i') }}</p>
                            </div>
                            <x-ui.badge :tone="in_array($latestGroom->status, ['ready_for_pickup', 'delivered'], true) ? 'success' : 'primary'">
                                {{ $latestGroom->statusLabel() }}
                            </x-ui.badge>
                        </div>
                        <div class="grid grid-cols-5 gap-1.5 pt-1">
                            @foreach($groomingSteps as $sLabel)
                                <div class="space-y-1">
                                    <div class="h-1.5 rounded-full" style="background: {{ $loop->index <= $latestGroom->step_index ? 'var(--brand-primary)' : 'var(--border-subtle)' }};"></div>
                                    <div class="text-[10px] truncate {{ $loop->index <= $latestGroom->step_index ? 'font-bold' : '' }}" style="color: {{ $loop->index <= $latestGroom->step_index ? 'var(--text-primary)' : 'var(--text-muted)' }};">{{ $sLabel }}</div>
                                </div>
                            @endforeach
                        </div>
                    </article>
                @elseif($preventiveLogs->isNotEmpty())
                    @php $latestPrev = $preventiveLogs->first(); @endphp
                    <article data-pet-item="{{ $latestPrev->patient_id }}" class="vetco-card rounded-3xl p-5 sm:p-6 space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-[0.14em]" style="color: var(--status-warn);">Cartilla Preventiva</span>
                            <button type="button" data-portal-tab-trigger="health" class="text-xs font-bold hover:underline cursor-pointer" style="color: var(--text-secondary);">Ver cartilla →</button>
                        </div>
                        <div>
                            <h3 class="text-lg font-extrabold">{{ $latestPrev->patient?->name }} · {{ $latestPrev->log_type === 'vaccine' ? 'Vacuna' : 'Desparasitación' }}</h3>
                            <p class="text-sm mt-1" style="color: var(--text-secondary);">{{ $latestPrev->product_name }} {{ $latestPrev->brand ? '('.$latestPrev->brand.')' : '' }}</p>
                            <p class="text-xs mt-1" style="color: var(--text-muted);">Aplicada el {{ $latestPrev->applied_at->format('d/m/Y') }}</p>
                        </div>
                        @if($latestPrev->next_due_at)
                            <div class="inline-flex items-center rounded-full px-3 py-1 text-xs font-bold" style="background: var(--status-warn-bg); color: var(--status-warn);">
                                Próximo refuerzo: {{ $latestPrev->next_due_at->format('d/m/Y') }}
                            </div>
                        @endif
                    </article>
                @endif
            </div>
        </section>

        <!-- =================================================================
             PESTAÑA 2: CITAS (Boarding Pass + Google Calendar)
             ================================================================= -->
        <section data-portal-panel="appointments" class="portal-fade-in hidden space-y-5">
            <div class="space-y-1">
                <p class="text-xs font-bold uppercase tracking-[0.16em]" style="color: var(--brand-primary-light);">Agenda</p>
                <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Próximas Citas</h2>
                <p class="text-sm" style="color: var(--text-muted);">Guarda cualquier cita en tu Google Calendar con un solo toque.</p>
            </div>

            @if($upcomingAppointments->isEmpty())
                <div class="vetco-card rounded-3xl p-10 text-center space-y-3">
                    <div class="mx-auto h-12 w-12 rounded-2xl flex items-center justify-center" style="background: var(--surface-subtle); color: var(--text-muted);">
                        <x-ui.icon name="calendar" class="h-6 w-6" />
                    </div>
                    <p class="text-base font-bold">No tienes citas próximas registradas</p>
                    <p class="text-xs max-w-sm mx-auto" style="color: var(--text-muted);">Cuando la clínica agende tu próxima visita aparecerá aquí automáticamente.</p>
                    @if($clinicWhatsappUrl)
                        <div class="pt-2">
                            <a href="{{ $clinicWhatsappUrl }}" target="_blank" rel="noopener noreferrer" class="portal-pill-btn portal-pill-primary">
                                Agendar por WhatsApp
                            </a>
                        </div>
                    @endif
                </div>
            @else
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    @foreach($upcomingAppointments as $appt)
                        <article data-pet-item="{{ $appt->patient_id }}" class="vetco-card rounded-3xl overflow-hidden flex flex-col justify-between">
                            <div class="p-5 sm:p-6 space-y-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex items-center gap-3.5">
                                        <div class="rounded-2xl px-3.5 py-2.5 text-center shrink-0 border" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                                            <div class="text-[10px] font-bold uppercase tracking-wider" style="color: var(--brand-primary-light);">{{ $appt->scheduled_start->translatedFormat('M') }}</div>
                                            <div class="text-2xl font-extrabold leading-none tabular-nums mt-0.5">{{ $appt->scheduled_start->format('d') }}</div>
                                        </div>
                                        <div>
                                            <div class="text-lg font-extrabold leading-tight">{{ $appt->patient?->name }}</div>
                                            <div class="text-sm font-bold tabular-nums mt-0.5" style="color: var(--brand-primary-light);">
                                                {{ $appt->scheduled_start->format('H:i') }} hrs
                                            </div>
                                        </div>
                                    </div>
                                    <x-ui.badge tone="info">{{ $appt->statusLabel() }}</x-ui.badge>
                                </div>

                                <div class="space-y-1.5 text-sm">
                                    <p class="font-medium">{{ $appt->reason }}</p>
                                    @if($appt->veterinarian)
                                        <p class="text-xs" style="color: var(--text-muted);">MVZ: {{ $appt->veterinarian->name }}</p>
                                    @endif
                                    @if($appt->branch?->address)
                                        <p class="text-xs" style="color: var(--text-muted);">{{ $appt->branch->address }}</p>
                                    @endif
                                </div>
                            </div>

                            <div class="px-5 sm:px-6 py-4 border-t flex flex-wrap items-center gap-2.5" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                                <a
                                    href="{{ $appt->google_calendar_url }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="portal-pill-btn portal-pill-primary flex-1 justify-center"
                                >
                                    <x-ui.icon name="calendar" class="h-4 w-4" />
                                    <span>Agregar a mi Google Calendar</span>
                                </a>
                                @if($appt->branch?->google_maps_url)
                                    <a
                                        href="{{ $appt->branch->google_maps_url }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="portal-pill-btn portal-pill-outline"
                                    >
                                        Cómo llegar
                                    </a>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        <!-- =================================================================
             PESTAÑA 3: SALUD (Resúmenes Clínicos, Recetas, Adjuntos y Vacunas)
             ================================================================= -->
        <section data-portal-panel="health" class="portal-fade-in hidden space-y-8">
            <div class="space-y-1">
                <p class="text-xs font-bold uppercase tracking-[0.16em]" style="color: var(--brand-primary-light);">Expediente Compartido</p>
                <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Salud, Recetas y Cartilla</h2>
                <p class="text-sm" style="color: var(--text-muted);">Únicamente la información médica, recetas y vacunas autorizadas por tu veterinario.</p>
            </div>

            <!-- Resúmenes Clínicos y Recetas -->
            <div class="space-y-4">
                <h3 class="text-base font-extrabold tracking-tight">Información Clínica Compartida por tu Veterinario</h3>

                @forelse($sharedRecords as $rec)
                    <article data-pet-item="{{ $rec->patient_id }}" class="vetco-card rounded-3xl overflow-hidden">
                        <div class="p-5 sm:p-6 space-y-4">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <h4 class="text-lg font-extrabold">{{ $rec->patient?->name }}</h4>
                                        <span class="text-xs font-mono px-2.5 py-0.5 rounded-full border" style="background: var(--surface-subtle); border-color: var(--border-subtle); color: var(--brand-primary-light);">
                                            {{ $rec->record_number }}
                                        </span>
                                    </div>
                                    <p class="text-xs mt-1" style="color: var(--text-muted);">
                                        {{ $rec->consultation_date->format('d/m/Y') }} · {{ $rec->vet_name_snapshot }}
                                    </p>
                                </div>
                            </div>

                            @if($rec->owner_summary || $rec->final_diagnosis)
                                <div class="rounded-2xl p-4 border" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                                    <p class="text-[11px] font-bold uppercase tracking-wider mb-1.5" style="color: var(--brand-primary-light);">Resumen e Indicaciones</p>
                                    <p class="text-sm leading-relaxed whitespace-pre-line">{{ $rec->owner_summary ?: $rec->final_diagnosis }}</p>
                                </div>
                            @endif

                            @if($rec->treatments->isNotEmpty())
                                <div class="space-y-2.5">
                                    <p class="text-[11px] font-bold uppercase tracking-wider" style="color: var(--brand-primary-light);">Receta / Medicamentos</p>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                                        @foreach($rec->treatments as $tr)
                                            <div class="rounded-2xl p-3.5 border space-y-1" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                                                <div class="text-sm font-bold">{{ $tr->base_product }}</div>
                                                <div class="text-xs" style="color: var(--text-secondary);">
                                                    {{ $tr->basic_dosage }} {{ $tr->presentation ? '('.$tr->presentation.')' : '' }}
                                                    @if($tr->administration_route) · {{ $tr->administration_route }} @endif
                                                </div>
                                                @if($tr->frequency_duration)
                                                    <div class="text-xs font-semibold" style="color: var(--brand-primary-light);">{{ $tr->frequency_duration }}</div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            @if($rec->notes->isNotEmpty())
                                <div class="space-y-2 pt-2 border-t" style="border-color: var(--border-subtle);">
                                    <p class="text-[11px] font-bold uppercase tracking-wider" style="color: var(--brand-primary-light);">Notas Adicionales</p>
                                    @foreach($rec->notes as $note)
                                        <div class="text-xs leading-relaxed" style="color: var(--text-secondary);">
                                            <strong style="color: var(--text-primary);">{{ $note->title ?: $note->typeLabel() }}:</strong> {{ $note->body }}
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            @if($rec->attachments->isNotEmpty())
                                <div class="flex flex-wrap gap-2 pt-2 border-t" style="border-color: var(--border-subtle);">
                                    @foreach($rec->attachments as $att)
                                        <a
                                            href="{{ route('attachments.show', $att->uuid) }}"
                                            target="_blank"
                                            class="portal-pill-btn portal-pill-outline text-xs py-2 px-4"
                                        >
                                            <span>Ver archivo: {{ $att->title ?: $att->original_name }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="vetco-card rounded-3xl p-8 text-center">
                        <p class="text-sm" style="color: var(--text-muted);">Tu veterinario aún no ha compartido resúmenes clínicos en tu portal.</p>
                    </div>
                @endforelse
            </div>

            <!-- Cartilla de Vacunas y Desparasitación -->
            <div class="space-y-4">
                <h3 class="text-base font-extrabold tracking-tight">Cartilla de Vacunas y Desparasitación</h3>

                @if($preventiveLogs->isEmpty())
                    <div class="vetco-card rounded-3xl p-8 text-center">
                        <p class="text-sm" style="color: var(--text-muted);">Aún no hay vacunas o desparasitaciones compartidas.</p>
                    </div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        @foreach($preventiveLogs as $log)
                            <article data-pet-item="{{ $log->patient_id }}" class="vetco-card rounded-3xl p-4 sm:p-5 flex flex-col justify-between gap-3">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[10.5px] font-bold uppercase tracking-wider" style="background: {{ $log->log_type === 'vaccine' ? 'var(--brand-primary-soft)' : 'var(--status-ok-bg)' }}; color: {{ $log->log_type === 'vaccine' ? 'var(--brand-primary-light)' : 'var(--status-ok)' }};">
                                            {{ $log->log_type === 'vaccine' ? 'Vacuna' : 'Desparasitación' }}
                                        </span>
                                        <h4 class="text-base font-extrabold mt-1.5">{{ $log->product_name }}</h4>
                                        <p class="text-xs" style="color: var(--text-muted);">
                                            {{ $log->patient?->name }} @if($log->brand)· {{ $log->brand }}@endif
                                        </p>
                                    </div>
                                    <span class="text-xs font-semibold tabular-nums" style="color: var(--text-muted);">{{ $log->applied_at->format('d/m/Y') }}</span>
                                </div>

                                @if($log->next_due_at)
                                    <div class="pt-2 border-t flex items-center justify-between text-xs" style="border-color: var(--border-subtle);">
                                        <span style="color: var(--text-muted);">Próximo refuerzo</span>
                                        <span class="font-bold tabular-nums" style="color: {{ $log->is_due_soon ? 'var(--status-warn)' : 'var(--text-primary)' }};">
                                            {{ $log->next_due_at->format('d/m/Y') }}
                                        </span>
                                    </div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        <!-- =================================================================
             PESTAÑA 4: ESTÉTICA (Order Tracker + Galería con Lightbox)
             ================================================================= -->
        <section data-portal-panel="grooming" class="portal-fade-in hidden space-y-5">
            <div class="space-y-1">
                <p class="text-xs font-bold uppercase tracking-[0.16em]" style="color: var(--brand-primary-light);">Estética y Spa</p>
                <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Avances y Fotos</h2>
                <p class="text-sm" style="color: var(--text-muted);">Sigue el progreso del baño/corte y toca cualquier fotografía para verla en grande.</p>
            </div>

            @if($sharedGroomingOrders->isEmpty())
                <div class="vetco-card rounded-3xl p-10 text-center space-y-2">
                    <div class="mx-auto h-12 w-12 rounded-2xl flex items-center justify-center" style="background: var(--surface-subtle); color: var(--text-muted);">
                        <x-ui.icon name="scissors" class="h-6 w-6" />
                    </div>
                    <p class="text-base font-bold">Sin órdenes de estética compartidas</p>
                    <p class="text-xs" style="color: var(--text-muted);">Aquí verás el seguimiento en vivo y las fotos antes y después cuando tu mascota visite estética.</p>
                </div>
            @else
                <div class="space-y-5">
                    @foreach($sharedGroomingOrders as $gOrder)
                        <article data-pet-item="{{ $gOrder->patient_id }}" class="vetco-card rounded-3xl p-5 sm:p-6 space-y-5">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <h3 class="text-xl font-extrabold">{{ $gOrder->patient?->name }}</h3>
                                        <span class="text-xs font-mono px-2.5 py-0.5 rounded-full border" style="background: var(--surface-subtle); border-color: var(--border-subtle);">{{ $gOrder->order_number }}</span>
                                    </div>
                                    <p class="text-xs mt-1" style="color: var(--text-muted);">
                                        {{ $gOrder->scheduled_at?->format('d/m/Y H:i') }}
                                        @if($gOrder->items->isNotEmpty())
                                            · {{ $gOrder->items->pluck('service_name')->implode(', ') }}
                                        @endif
                                    </p>
                                </div>
                                <x-ui.badge :tone="in_array($gOrder->status, ['ready_for_pickup', 'delivered'], true) ? 'success' : 'primary'">
                                    {{ $gOrder->statusLabel() }}
                                </x-ui.badge>
                            </div>

                            <!-- Barra de progreso estilo Nike Delivery Tracker -->
                            <div class="grid grid-cols-5 gap-2">
                                @foreach($groomingSteps as $sLabel)
                                    @php $done = $loop->index <= $gOrder->step_index; @endphp
                                    <div class="space-y-1.5">
                                        <div class="h-2 rounded-full transition" style="background: {{ $done ? 'var(--brand-primary)' : 'var(--border-subtle)' }};"></div>
                                        <div class="text-[10.5px] truncate {{ $done ? 'font-bold' : '' }}" style="color: {{ $done ? 'var(--text-primary)' : 'var(--text-muted)' }};">{{ $sLabel }}</div>
                                    </div>
                                @endforeach
                            </div>

                            @if($gOrder->coat_condition || $gOrder->skin_findings || $gOrder->style_instructions)
                                <div class="rounded-2xl p-4 border space-y-1.5 text-xs" style="background: var(--surface-subtle); border-color: var(--border-subtle); color: var(--text-secondary);">
                                    @if($gOrder->style_instructions)<div><strong style="color: var(--text-primary);">Estilo / Corte:</strong> {{ $gOrder->style_instructions }}</div>@endif
                                    @if($gOrder->coat_condition)<div><strong style="color: var(--text-primary);">Pelaje:</strong> {{ $gOrder->coat_condition }}</div>@endif
                                    @if($gOrder->skin_findings)<div><strong style="color: var(--text-primary);">Notas de piel:</strong> {{ $gOrder->skin_findings }}</div>@endif
                                </div>
                            @endif

                            @if($gOrder->attachments->isNotEmpty())
                                <div class="space-y-2.5">
                                    <p class="text-[11px] font-bold uppercase tracking-wider" style="color: var(--brand-primary-light);">Galería Antes y Después</p>
                                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
                                        @foreach($gOrder->attachments as $photo)
                                            @php
                                                $photoUrl = route('attachments.show', $photo->uuid);
                                                $photoDownload = route('attachments.show', ['uuid' => $photo->uuid, 'download' => 1]);
                                                $photoTag = $photo->category === 'grooming_after' ? 'Después' : 'Antes';
                                                $photoCaption = $photoTag.($photo->title ? ' · '.$photo->title : '');
                                            @endphp
                                            <div class="group relative rounded-2xl overflow-hidden border" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                                                <button
                                                    type="button"
                                                    data-lightbox-open
                                                    data-lightbox-src="{{ $photoUrl }}"
                                                    data-lightbox-download="{{ $photoDownload }}"
                                                    data-lightbox-caption="{{ $photoCaption }}"
                                                    class="block w-full aspect-[4/5] overflow-hidden cursor-zoom-in"
                                                >
                                                    <img
                                                        src="{{ $photoUrl }}"
                                                        alt="{{ $photoCaption }}"
                                                        loading="lazy"
                                                        class="h-full w-full object-cover group-hover:scale-105 transition duration-300"
                                                    >
                                                </button>
                                                <div class="p-2.5 flex items-center justify-between gap-2 text-[11px]">
                                                    <span class="font-bold truncate">{{ $photoCaption }}</span>
                                                    <a href="{{ $photoDownload }}" class="font-bold hover:underline shrink-0" style="color: var(--brand-primary-light);">Bajar</a>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        <!-- =================================================================
             PESTAÑA 5: RECIBOS Y MI CUENTA
             ================================================================= -->
        <section data-portal-panel="invoices" class="portal-fade-in hidden space-y-6">
            <div class="space-y-1">
                <p class="text-xs font-bold uppercase tracking-[0.16em]" style="color: var(--brand-primary-light);">Comprobantes</p>
                <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Mis Recibos y Cuenta</h2>
                <p class="text-sm" style="color: var(--text-muted);">Consulta o imprime tus tickets compartidos por la clínica.</p>
            </div>

            @if($sharedInvoices->isEmpty())
                <div class="vetco-card rounded-3xl p-10 text-center space-y-2">
                    <div class="mx-auto h-12 w-12 rounded-2xl flex items-center justify-center" style="background: var(--surface-subtle); color: var(--text-muted);">
                        <x-ui.icon name="receipt" class="h-6 w-6" />
                    </div>
                    <p class="text-base font-bold">Aún no tienes comprobantes compartidos</p>
                    <p class="text-xs" style="color: var(--text-muted);">Tus tickets de consultas, farmacia o estética aparecerán aquí.</p>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    @foreach($sharedInvoices as $inv)
                        <article class="vetco-card rounded-3xl p-5 flex items-center justify-between gap-3">
                            <div class="space-y-1 min-w-0">
                                <div class="font-mono text-sm font-extrabold" style="color: var(--brand-primary-light);">{{ $inv->invoice_number }}</div>
                                <div class="text-xl font-extrabold tabular-nums">${{ number_format((float) $inv->total, 2) }}</div>
                                <div class="text-xs" style="color: var(--text-muted);">{{ $inv->issued_at->format('d/m/Y · H:i') }}</div>
                            </div>
                            <a
                                href="{{ route('billing.invoices.print', $inv) }}"
                                target="_blank"
                                class="portal-pill-btn portal-pill-outline shrink-0"
                            >
                                Ver Ticket
                            </a>
                        </article>
                    @endforeach
                </div>
            @endif

            <!-- Tarjeta limpia de Clínica y Mi Cuenta -->
            <div class="vetco-card rounded-3xl p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="space-y-1">
                    <div class="text-xs font-bold uppercase tracking-wider" style="color: var(--text-muted);">Tu Clínica</div>
                    <div class="text-base font-extrabold">{{ $currentClinic?->name ?? 'VETCO' }}</div>
                    @if($currentClinic?->address)
                        <div class="text-xs" style="color: var(--text-secondary);">{{ $currentClinic->address }}</div>
                    @endif
                    @if($currentClinic?->phone)
                        <div class="text-xs" style="color: var(--text-muted);">Tel: {{ $currentClinic->phone }}</div>
                    @endif
                </div>
                <div class="flex flex-wrap gap-2">
                    @if($clinicWhatsappUrl)
                        <a href="{{ $clinicWhatsappUrl }}" target="_blank" rel="noopener noreferrer" class="portal-pill-btn portal-pill-primary">
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M20.52 3.48A11.86 11.86 0 0 0 12.06 0C5.49 0 .15 5.34.15 11.91c0 2.1.55 4.15 1.6 5.96L0 24l6.3-1.65a11.87 11.87 0 0 0 5.76 1.47h.01c6.57 0 11.91-5.34 11.91-11.91 0-3.18-1.24-6.17-3.46-8.43Zm-8.46 18.32h-.01a9.87 9.87 0 0 1-5.03-1.38l-.36-.21-3.74.98 1-3.64-.24-.37a9.88 9.88 0 0 1-1.52-5.27c0-5.46 4.44-9.9 9.91-9.9 2.64 0 5.13 1.03 7 2.9a9.84 9.84 0 0 1 2.9 7c0 5.47-4.44 9.9-9.91 9.9Zm5.43-7.42c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.07-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.48 0 1.47 1.07 2.89 1.22 3.09.15.2 2.1 3.21 5.09 4.5.71.31 1.27.49 1.7.63.72.23 1.37.2 1.88.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.12-.27-.2-.57-.35Z"/>
                            </svg>
                            <span>WhatsApp Clínica</span>
                        </a>
                    @endif
                </div>
            </div>
        </section>
    </div>

    <!-- LIGHTBOX INMERSIVO A PANTALLA COMPLETA PARA FOTOS DE ESTÉTICA -->
    <dialog id="portal-lightbox" class="vetco-dialog max-w-3xl w-[calc(100%-1.5rem)] bg-transparent border-0 shadow-none">
        <div class="vetco-card rounded-3xl overflow-hidden">
            <div class="px-5 py-3.5 border-b flex items-center justify-between gap-3" style="border-color: var(--border-subtle); background: var(--surface-subtle);">
                <span id="portal-lightbox-caption" class="text-xs sm:text-sm font-bold truncate">Fotografía</span>
                <div class="flex items-center gap-2 shrink-0">
                    <a id="portal-lightbox-download" href="#" class="portal-pill-btn portal-pill-primary text-xs py-1.5 px-3.5 min-h-[34px]">Descargar</a>
                    <button type="button" onclick="document.getElementById('portal-lightbox').close()" class="h-8 w-8 rounded-full border text-xs font-bold cursor-pointer" style="border-color: var(--border-subtle);" aria-label="Cerrar foto">✕</button>
                </div>
            </div>
            <div class="p-3 sm:p-4 flex items-center justify-center bg-black/90">
                <img id="portal-lightbox-img" src="" alt="" class="max-h-[72dvh] w-auto object-contain rounded-xl">
            </div>
        </div>
    </dialog>

    <script>
        (function () {
            var validTabs = ['home', 'appointments', 'health', 'grooming', 'invoices'];

            function activateTab(tab, persist) {
                if (validTabs.indexOf(tab) === -1) tab = 'home';
                document.querySelectorAll('[data-portal-panel]').forEach(function (panel) {
                    panel.classList.toggle('hidden', panel.getAttribute('data-portal-panel') !== tab);
                });
                document.querySelectorAll('[data-portal-tab-trigger]').forEach(function (btn) {
                    var active = btn.getAttribute('data-portal-tab-trigger') === tab;
                    btn.classList.toggle('is-active', active);
                    btn.setAttribute('aria-pressed', active ? 'true' : 'false');
                });
                var petFilterBar = document.getElementById('portal-pet-filter-bar');
                if (petFilterBar) {
                    petFilterBar.classList.toggle('hidden', tab === 'home');
                }
                if (persist) {
                    try { sessionStorage.setItem('vetco_portal_tab', tab); } catch (_) {}
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                }
            }

            function filterByPet(petId, persist) {
                var target = petId || 'all';
                document.querySelectorAll('[data-pet-filter]').forEach(function (chip) {
                    var active = chip.getAttribute('data-pet-filter') === target;
                    chip.classList.toggle('is-active', active);
                    chip.setAttribute('aria-pressed', active ? 'true' : 'false');
                });
                document.querySelectorAll('[data-pet-card]').forEach(function (card) {
                    var showCard = target === 'all' || card.getAttribute('data-pet-card') === target;
                    card.classList.toggle('hidden', !showCard);
                });
                document.querySelectorAll('[data-pet-item]').forEach(function (el) {
                    var show = target === 'all' || el.getAttribute('data-pet-item') === target;
                    el.classList.toggle('hidden', !show);
                });
                if (persist) {
                    try { sessionStorage.setItem('vetco_portal_pet', target); } catch (_) {}
                }
            }

            document.addEventListener('click', function (e) {
                var tabBtn = e.target.closest('[data-portal-tab-trigger]');
                if (tabBtn) {
                    activateTab(tabBtn.getAttribute('data-portal-tab-trigger'), true);
                    return;
                }

                var petBtn = e.target.closest('[data-pet-filter]');
                if (petBtn) {
                    filterByPet(petBtn.getAttribute('data-pet-filter') || 'all', true);
                    return;
                }

                var openBtn = e.target.closest('[data-lightbox-open]');
                if (openBtn) {
                    var lightbox = document.getElementById('portal-lightbox');
                    var lbImg = document.getElementById('portal-lightbox-img');
                    var lbCaption = document.getElementById('portal-lightbox-caption');
                    var lbDownload = document.getElementById('portal-lightbox-download');
                    if (lightbox && lbImg && lbCaption && lbDownload) {
                        lbImg.src = openBtn.getAttribute('data-lightbox-src') || '';
                        lbCaption.textContent = openBtn.getAttribute('data-lightbox-caption') || 'Fotografía';
                        lbDownload.href = openBtn.getAttribute('data-lightbox-download') || '#';
                        lightbox.showModal();
                    }
                }
            });

            function initPortal() {
                var lightbox = document.getElementById('portal-lightbox');
                if (lightbox) {
                    lightbox.addEventListener('click', function (e) {
                        if (e.target === lightbox) lightbox.close();
                    });
                }

                try {
                    var savedTab = sessionStorage.getItem('vetco_portal_tab');
                    if (savedTab && validTabs.indexOf(savedTab) !== -1) {
                        activateTab(savedTab, false);
                    } else {
                        activateTab('home', false);
                    }
                    var savedPet = sessionStorage.getItem('vetco_portal_pet');
                    if (savedPet && document.querySelector('[data-pet-filter="' + savedPet + '"]')) {
                        filterByPet(savedPet, false);
                    }
                } catch (_) {
                    activateTab('home', false);
                }
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initPortal);
            } else {
                initPortal();
            }
        })();
    </script>
@endsection
