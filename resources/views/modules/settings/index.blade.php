@extends('layouts.app')

@section('title', 'Ajustes del Sistema')
@section('page_title', 'Ajustes y Configuración')

@section('content')
    @php $user = auth()->user(); @endphp

    <div class="space-y-6">
        <x-ui.page-header
            title="Ajustes de VETCO"
            subtitle="Personaliza la apariencia visual, tus preferencias de trabajo y la configuración institucional de la clínica."
        />

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
            <!-- COLUMNA 1: PREFERENCIAS PERSONALES + ACCESO COMO APP -->
            <div class="xl:col-span-5 space-y-6">
            <section class="vetco-card overflow-hidden">
                <div class="px-5 py-4 border-b" style="border-color: var(--border-subtle); background: var(--surface-subtle);">
                    <h3 class="text-sm font-bold">Apariencia y Preferencias Personales</h3>
                    <p class="text-xs" style="color: var(--text-muted);">Se sincronizan con tu cuenta en cualquier dispositivo.</p>
                </div>

                <form method="POST" action="{{ route('app.settings.preferences') }}" class="p-5 space-y-5">
                    @csrf
                    @method('PUT')

                    @php
                        $currentTheme = $user->resolvedUiTheme();
                        $currentAccent = $user->resolvedUiAccent();
                        $currentFontSize = $user->resolvedUiFontSize();
                    @endphp
                    <div class="space-y-4">
                        <div class="space-y-2">
                            <label class="block text-xs font-bold uppercase tracking-wider" style="color: var(--text-secondary);">Modo Visual</label>
                            <div class="grid grid-cols-2 gap-2.5">
                                @foreach([
                                    'dark' => ['label' => 'Modo Oscuro', 'desc' => 'Base grafito elegante', 'bg' => '#0e1118', 'card' => '#161b26'],
                                    'light' => ['label' => 'Modo Claro', 'desc' => 'Blanco nítido', 'bg' => '#f1f5f9', 'card' => '#ffffff'],
                                ] as $tKey => $tCfg)
                                    <label class="cursor-pointer group">
                                        <input
                                            type="radio"
                                            name="ui_theme"
                                            value="{{ $tKey }}"
                                            @checked($currentTheme === $tKey)
                                            onchange="document.documentElement.setAttribute('data-theme', '{{ $tKey }}'); localStorage.setItem('vetco_ui_theme', '{{ $tKey }}');"
                                            class="peer sr-only"
                                        >
                                        <div class="rounded-xl p-3 border-2 transition" style="border-color: var(--border-subtle); background: var(--surface-subtle);">
                                            <div class="h-10 rounded-lg p-1.5 flex items-end justify-between border border-black/15" style="background: {{ $tCfg['bg'] }};">
                                                <span class="h-5 w-12 rounded" style="background: {{ $tCfg['card'] }};"></span>
                                                <span class="h-4 w-4 rounded-full" style="background: var(--brand-primary);"></span>
                                            </div>
                                            <div class="mt-2 text-xs font-bold">{{ $tCfg['label'] }}</div>
                                            <div class="text-[11px]" style="color: var(--text-muted);">{{ $tCfg['desc'] }}</div>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <label for="settings-ui-accent" class="block text-xs font-bold uppercase tracking-wider" style="color: var(--text-secondary);">Color Principal (Paleta Libre)</label>
                                <span data-accent-hex class="text-xs font-mono font-bold" style="color: var(--brand-primary-light);">{{ strtoupper($currentAccent) }}</span>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 rounded-xl p-3 border" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                                @foreach($accentPresets as $hex => $label)
                                    <button
                                        type="button"
                                        data-accent-preset="{{ $hex }}"
                                        title="{{ $label }}"
                                        aria-label="Color {{ $label }}"
                                        class="h-7 w-7 rounded-full cursor-pointer transition hover:scale-110 border border-black/15"
                                        style="background-color: {{ $hex }};"
                                    ></button>
                                @endforeach

                                <label class="ml-auto inline-flex items-center gap-2 px-2.5 py-1 rounded-lg border text-xs font-semibold cursor-pointer" style="background: var(--surface-card); border-color: var(--border-strong);">
                                    <input
                                        type="color"
                                        id="settings-ui-accent"
                                        name="ui_accent"
                                        value="{{ $currentAccent }}"
                                        data-accent-picker
                                        class="h-5 w-5 border-0 p-0 bg-transparent cursor-pointer"
                                    >
                                    <span>Elegir tono</span>
                                </label>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <label class="block text-xs font-bold uppercase tracking-wider" style="color: var(--text-secondary);">Tamaño de Letra</label>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                @foreach([
                                    'sm' => ['short' => 'A-', 'label' => 'Compacta'],
                                    'md' => ['short' => 'A', 'label' => 'Normal'],
                                    'lg' => ['short' => 'A+', 'label' => 'Grande'],
                                    'xl' => ['short' => 'A++', 'label' => 'Extra'],
                                ] as $fsKey => $fsMeta)
                                    <label class="cursor-pointer">
                                        <input
                                            type="radio"
                                            name="ui_font_size"
                                            value="{{ $fsKey }}"
                                            @checked($currentFontSize === $fsKey)
                                            onchange="document.documentElement.setAttribute('data-font-size', '{{ $fsKey }}'); localStorage.setItem('vetco_ui_font_size', '{{ $fsKey }}');"
                                            class="peer sr-only"
                                        >
                                        <div class="rounded-xl px-3 py-2.5 border-2 text-center transition peer-checked:border-blue-500" style="border-color: var(--border-subtle); background: var(--surface-subtle);">
                                            <div class="text-sm font-extrabold">{{ $fsMeta['short'] }}</div>
                                            <div class="text-[11px]" style="color: var(--text-muted);">{{ $fsMeta['label'] }}</div>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block text-xs font-semibold mb-1.5">Vista inicial de Agenda</label>
                            <select name="preferred_agenda_view" class="vetco-input">
                                <option value="day" @selected($user->preferred_agenda_view === 'day')>Día (Timeline)</option>
                                <option value="week" @selected($user->preferred_agenda_view === 'week')>Calendario Semanal</option>
                                <option value="month" @selected($user->preferred_agenda_view === 'month')>Calendario Mensual</option>
                                <option value="list" @selected($user->preferred_agenda_view === 'list')>Lista Tabulada</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1.5">Teléfono personal</label>
                            <input type="tel" name="phone" value="{{ old('phone', $user->phone) }}" class="vetco-input" placeholder="618 367 8303">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1.5">Cédula / Matrícula profesional</label>
                            <input type="text" name="professional_license" value="{{ old('professional_license', $user->professional_license) }}" class="vetco-input" placeholder="CED-8424819">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1.5">Especialidad</label>
                            <input type="text" name="specialty" value="{{ old('specialty', $user->specialty) }}" class="vetco-input" placeholder="Medicina Interna">
                        </div>
                    </div>

                    <div class="pt-1 flex justify-end">
                        <button type="submit" data-loading-text="Guardando..." class="vetco-btn vetco-btn-primary text-xs">
                            Guardar Preferencias
                        </button>
                    </div>
                </form>
            </section>

            <!-- TARJETA PWA: INSTALAR VETCO COMO APLICACIÓN -->
            <section class="vetco-card overflow-hidden" data-pwa-card>
                <div class="px-5 py-4 border-b flex items-center justify-between gap-2" style="border-color: var(--border-subtle); background: var(--surface-subtle);">
                    <div class="min-w-0">
                        <h3 class="text-sm font-bold">Aplicación de Escritorio y Móvil</h3>
                        <p class="text-xs" style="color: var(--text-muted);">Crea un acceso directo en ventana propia sin barra de navegador.</p>
                    </div>
                    <span
                        data-pwa-status-badge
                        class="vetco-badge shrink-0"
                        style="background: var(--surface-elevated); color: var(--text-secondary);"
                    >
                        Acceso rápido
                    </span>
                </div>

                <div class="p-5 space-y-4">
                    <div class="flex items-start gap-3.5">
                        <span class="inline-flex h-11 w-11 items-center justify-center rounded-xl shrink-0 shadow-sm" style="background: linear-gradient(135deg, var(--brand-primary) 0%, var(--brand-primary-strong) 100%);">
                            <svg viewBox="0 0 40 40" class="h-6 w-6" fill="none" aria-hidden="true">
                                <path d="M17 7h6v10h10v6H23v10h-6V23H7v-6h10V7z" fill="#FFFFFF"/>
                            </svg>
                        </span>
                        <div class="space-y-1 text-xs" style="color: var(--text-secondary);">
                            <p class="font-bold text-sm" style="color: var(--text-primary);">VETCO App</p>
                            <p>Abre el sistema desde tu Escritorio, Menú Inicio o pantalla de inicio del celular como una app nativa, siempre actualizada al instante.</p>
                        </div>
                    </div>

                    <div
                        data-pwa-installed-msg
                        class="hidden rounded-xl border px-3.5 py-2.5 text-xs font-semibold"
                        style="background: var(--status-ok-bg); border-color: var(--status-ok); color: var(--status-ok);"
                    >
                        ✓ Estás usando VETCO instalada como aplicación.
                    </div>

                    <div
                        data-pwa-guide
                        class="hidden rounded-xl border px-3.5 py-2.5 text-xs leading-relaxed"
                        style="background: var(--surface-subtle); border-color: var(--border-strong); color: var(--text-secondary);"
                    >
                        <p data-pwa-guide-text></p>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-[11px]" style="color: var(--text-muted);">Compatible con Chrome, Edge, Android e iOS</span>
                        <button
                            type="button"
                            data-pwa-install-btn
                            class="vetco-btn vetco-btn-primary text-xs"
                        >
                            <span data-pwa-btn-label>Instalar VETCO como App</span>
                        </button>
                    </div>
                </div>
            </section>
            </div>

            <!-- COLUMNA 2: CONFIGURACIÓN DE CLÍNICA, SUCURSAL Y PLANTILLAS -->
            <section class="xl:col-span-7 vetco-card overflow-hidden">
                <div class="px-5 py-4 border-b flex items-center justify-between" style="border-color: var(--border-subtle); background: var(--surface-subtle);">
                    <div>
                        <h3 class="text-sm font-bold">Clínica, Sucursal y Plantillas de Recordatorio</h3>
                        <p class="text-xs" style="color: var(--text-muted);">Datos impresos en Historias Clínicas, Tickets POS y mensajes WhatsApp + Google Calendar.</p>
                    </div>
                    @cannot('core.clinic.manage')
                        <x-ui.badge tone="neutral">Solo lectura</x-ui.badge>
                    @endcannot
                </div>

                @can('core.clinic.manage')
                    <form method="POST" action="{{ route('app.settings.clinic') }}" class="p-5 space-y-5">
                        @csrf
                        @method('PUT')

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="block text-xs font-semibold mb-1">Nombre comercial de la clínica *</label>
                                <input type="text" name="name" value="{{ old('name', $clinic->name) }}" required class="vetco-input">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold mb-1">Razón social</label>
                                <input type="text" name="legal_name" value="{{ old('legal_name', $clinic->legal_name) }}" class="vetco-input">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold mb-1">RFC / Tax ID</label>
                                <input type="text" name="tax_id" value="{{ old('tax_id', $clinic->tax_id) }}" class="vetco-input">
                            </div>
                            <div class="grid grid-cols-3 gap-2">
                                <div>
                                    <label class="block text-xs font-semibold mb-1">LADA *</label>
                                    <input type="text" name="country_code" value="{{ old('country_code', $clinic->country_code) }}" required class="vetco-input">
                                </div>
                                <div class="col-span-2">
                                    <label class="block text-xs font-semibold mb-1">WhatsApp / Teléfono</label>
                                    <input type="tel" name="phone" value="{{ old('phone', $clinic->phone) }}" class="vetco-input">
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold mb-1">Correo de contacto</label>
                                <input type="email" name="email" value="{{ old('email', $clinic->email) }}" class="vetco-input">
                            </div>
                            <div class="grid grid-cols-3 gap-2">
                                <div class="col-span-2">
                                    <label class="block text-xs font-semibold mb-1">Zona horaria *</label>
                                    <select name="timezone" required class="vetco-input">
                                        @foreach($timezones as $tzKey => $tzLabel)
                                            <option value="{{ $tzKey }}" @selected(old('timezone', $clinic->timezone) === $tzKey)>{{ $tzLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold mb-1">Moneda *</label>
                                    <select name="currency" required class="vetco-input">
                                        @foreach($currencies as $curCode => $curLabel)
                                            <option value="{{ $curCode }}" @selected(old('currency', $clinic->currency) === $curCode)>{{ $curLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold mb-1">Dirección fiscal / principal</label>
                                <input type="text" name="address" value="{{ old('address', $clinic->address) }}" class="vetco-input">
                            </div>
                        </div>

                        <div class="pt-3 border-t grid grid-cols-1 sm:grid-cols-2 gap-3.5" style="border-color: var(--border-subtle);">
                            <div>
                                <label class="block text-xs font-semibold mb-1">Sucursal activa *</label>
                                <input type="text" name="branch_name" value="{{ old('branch_name', $branch?->name) }}" required class="vetco-input">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold mb-1">Enlace Google Maps (para recordatorios)</label>
                                <input type="url" name="branch_google_maps_url" value="{{ old('branch_google_maps_url', $branch?->google_maps_url) }}" class="vetco-input" placeholder="https://maps.google.com/...">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold mb-1">Dirección de la sucursal</label>
                                <input type="text" name="branch_address" value="{{ old('branch_address', $branch?->address) }}" class="vetco-input">
                            </div>
                        </div>

                        <div class="pt-3 border-t space-y-3" style="border-color: var(--border-subtle);">
                            <div>
                                <label class="block text-xs font-semibold mb-1">Plantilla de Recordatorio (WhatsApp y Correo)</label>
                                <p class="text-[11px] mb-1.5" style="color: var(--text-muted);">
                                    Variables: <code>{propietario}</code>, <code>{paciente}</code>, <code>{fecha}</code>, <code>{hora}</code>, <code>{motivo}</code>, <code>{medico}</code>, <code>{clinica}</code>, <code>{calendarLink}</code>, <code>{telefonoClinica}</code>
                                </p>
                                <textarea name="whatsapp_reminder_template" rows="3" required class="vetco-input text-xs">{{ old('whatsapp_reminder_template', $settings['whatsapp_reminder_template'] ?? config('vetco.default_whatsapp_template')) }}</textarea>
                            </div>

                            <div class="space-y-2.5">
                                <x-ui.toggle
                                    name="auto_transition_in_progress"
                                    :checked="($settings['auto_transition_in_progress'] ?? '1') === '1'"
                                    label="Pasar cita a 'En consulta' automáticamente"
                                    hint="Al iniciar una Historia Clínica desde la Agenda."
                                />
                                <x-ui.toggle
                                    name="prompt_complete_on_save"
                                    :checked="($settings['prompt_complete_on_save'] ?? '1') === '1'"
                                    label="Sugerir marcar la cita como 'Completada' al guardar la Historia"
                                />
                            </div>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit" data-loading-text="Guardando..." class="vetco-btn vetco-btn-primary text-xs">
                                Guardar Configuración de Clínica
                            </button>
                        </div>
                    </form>
                @else
                    <div class="p-5 text-sm space-y-2" style="color: var(--text-secondary);">
                        <p><strong>Clínica:</strong> {{ $clinic->name }}</p>
                        <p><strong>Sucursal:</strong> {{ $branch?->name }} — {{ $branch?->address }}</p>
                        <p><strong>Teléfono:</strong> +{{ $clinic->country_code }} {{ $clinic->phone }}</p>
                        <p class="text-xs pt-2" style="color: var(--text-muted);">Solo administradores con permiso <code>core.clinic.manage</code> pueden modificar los datos institucionales.</p>
                    </div>
                @endcan
            </section>
        </div>
    </div>
@endsection
