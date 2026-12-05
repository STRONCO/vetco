<!DOCTYPE html>
@php
    $htmlTheme = auth()->user()?->resolvedUiTheme() ?? 'dark';
    $htmlAccent = auth()->user()?->resolvedUiAccent() ?? '#3b82f6';
    $htmlFontSize = auth()->user()?->resolvedUiFontSize() ?? 'md';
@endphp
<html lang="es-MX" data-theme="{{ $htmlTheme }}" data-accent="{{ $htmlAccent }}" data-font-size="{{ $htmlFontSize }}" data-sidebar="expanded" style="--user-accent: {{ $htmlAccent }};">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $htmlAccent }}">
    <meta name="application-name" content="VETCO">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="VETCO">
    <link rel="manifest" href="{{ asset('manifest.json') }}?v=2">
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=2" sizes="any">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('icons/icon-180.png') }}?v=2">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('icons/icon-192.png') }}?v=2">
    <title>@yield('title', 'Panel de Control') — VETCO</title>
    <style>html[data-theme="dark"],html[data-theme="dark"] body{background:#0e1118;color:#f1f5f9}html[data-theme="light"],html[data-theme="light"] body{background:#f8fafc;color:#0f172a}</style>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap">
    <script>
        (function () {
            try {
                localStorage.setItem('vetco_ui_theme', '{{ $htmlTheme }}');
                localStorage.setItem('vetco_ui_accent', '{{ $htmlAccent }}');
                localStorage.setItem('vetco_ui_font_size', '{{ $htmlFontSize }}');
                var savedSidebar = localStorage.getItem('vetco_sidebar_state');
                if (savedSidebar === 'collapsed' || savedSidebar === 'expanded') {
                    document.documentElement.setAttribute('data-sidebar', savedSidebar);
                }
            } catch (_) {}
            window.__vetcoInstallPrompt = null;
            window.addEventListener('beforeinstallprompt', function (e) {
                e.preventDefault();
                window.__vetcoInstallPrompt = e;
                window.dispatchEvent(new CustomEvent('vetco:pwa-install-ready'));
            });
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/css/print.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh antialiased selection:bg-blue-500/30">
<div id="vetco-top-progress" class="no-print" aria-hidden="true"></div>
<div id="vetco-latency-pill" class="no-print" role="status" aria-live="polite" aria-hidden="true" hidden>
    <span class="vetco-paw-pulse" aria-hidden="true">
        <svg width="16" height="16" class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor"><circle cx="7.5" cy="8.5" r="2"/><circle cx="12" cy="6.5" r="2"/><circle cx="16.5" cy="8.5" r="2"/><path d="M12 11c-2.6 0-5 2.1-5 4.6 0 1.4 1.1 2.4 2.5 2.4 1 0 1.7-.4 2.5-.4s1.5.4 2.5.4c1.4 0 2.5-1 2.5-2.4 0-2.5-2.4-4.6-5-4.6z"/></svg>
    </span>
    <span id="vetco-latency-text">Conectando con la clínica...</span>
</div>
@php
    $user = auth()->user();
    $primaryRole = $user?->roles?->first()?->name ?? 'staff';
    $roleLabel = \App\Modules\AuthRbac\Support\RoleCatalog::label($primaryRole);
    $initials = collect(explode(' ', trim((string) ($user?->name ?? 'V'))))
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
    $navGroups = $vetcoNavGroups ?? [];
    $alerts = $vetcoTopbarAlerts ?? [];
    $alertCount = count($alerts);
    $activeSection = 'Operación';
    foreach ($navGroups as $grp) {
        foreach ($grp['items'] as $navItem) {
            if (request()->routeIs($navItem['active'])) {
                $activeSection = $grp['label'];
                break 2;
            }
        }
    }
@endphp

<div class="min-h-dvh flex items-start no-print">
    <!-- Backdrop táctil para móvil y tablet vertical -->
    <div id="mobile-sidebar-backdrop" class="fixed inset-0 z-40 bg-slate-950/70 backdrop-blur-xs hidden lg:hidden"></div>

    <!-- SIDEBAR FIJA STICKY (100dvh) Y COLAPSABLE EN ESCRITORIO / DRAWER EN MÓVIL -->
    <aside
        id="mobile-sidebar-drawer"
        class="vetco-sidebar fixed inset-y-0 left-0 z-50 h-dvh -translate-x-full lg:translate-x-0 lg:sticky lg:top-0 lg:z-30 flex flex-col shrink-0"
        aria-label="Menú principal VETCO"
    >
        <!-- Header Sidebar: Marca + Botón Colapsar -->
        <div class="sidebar-brand-wrap flex items-center justify-between gap-2 px-4 h-16 border-b shrink-0" style="border-color: var(--border-subtle);">
            <a href="{{ route('app.dashboard') }}" class="flex items-center gap-3 min-w-0" title="VETCO — Panel de Control">
                <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl shrink-0 shadow-sm" style="background: linear-gradient(135deg, var(--brand-primary) 0%, var(--brand-primary-strong) 100%);">
                    <svg width="22" height="22" viewBox="0 0 40 40" class="h-5.5 w-5.5" fill="none" aria-hidden="true">
                        <path d="M17 7h6v10h10v6H23v10h-6V23H7v-6h10V7z" fill="#FFFFFF"/>
                    </svg>
                </span>
                <div class="sidebar-text leading-tight min-w-0">
                    <div class="font-extrabold text-base tracking-tight truncate">VETCO</div>
                    <div class="text-[11px] font-medium truncate" style="color: var(--text-muted);">Cloud Veterinario</div>
                </div>
            </a>

            <!-- Botón retraer en escritorio/tablet horizontal -->
            <button
                type="button"
                id="btn-toggle-sidebar"
                class="hidden lg:inline-flex items-center justify-center h-8 w-8 rounded-lg border transition hover:opacity-90 shrink-0"
                style="border-color: var(--border-subtle); background-color: var(--surface-subtle); color: var(--text-secondary);"
                aria-label="Retraer o expandir menú lateral"
                title="Retraer / expandir menú"
            >
                <svg class="sidebar-collapse-icon h-4 w-4 transition-transform duration-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="15 18 9 12 15 6"/></svg>
            </button>

            <!-- Botón cerrar drawer en móvil -->
            <button
                type="button"
                data-close-mobile-menu
                class="lg:hidden inline-flex items-center justify-center h-9 w-9 rounded-lg border"
                style="border-color: var(--border-subtle); color: var(--text-secondary);"
                aria-label="Cerrar menú"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <!-- Navegación modular dinámica con scroll propio (nunca estira el footer) -->
        <nav id="vetco-sidebar-nav" class="flex-1 min-h-0 overflow-y-auto px-3 py-4 space-y-5">
            @foreach($navGroups as $group)
                <div class="space-y-1">
                    <p class="sidebar-section-title px-3 pb-1 text-[10.5px] font-bold uppercase tracking-widest" style="color: var(--text-muted);">
                        {{ $group['label'] }}
                    </p>
                    @foreach($group['items'] as $item)
                        @php $isActive = request()->routeIs($item['active']); @endphp
                        <a
                            href="{{ route($item['route']) }}"
                            class="vetco-nav-link {{ $isActive ? 'is-active' : '' }}"
                            title="{{ $item['label'] }}"
                            @if($isActive) aria-current="page" @endif
                        >
                            <x-ui.icon :name="$item['icon']" class="h-4.5 w-4.5 shrink-0" />
                            <span class="sidebar-text flex-1 truncate">{{ $item['label'] }}</span>
                            @if(! empty($item['badge']))
                                <span
                                    class="sidebar-badge vetco-badge py-0 px-1.5 text-[10.5px] tabular-nums"
                                    style="background: {{ $item['badge_tone'] === 'warning' ? 'var(--status-warn-bg)' : 'var(--brand-primary-soft)' }}; color: {{ $item['badge_tone'] === 'warning' ? 'var(--status-warn)' : 'var(--brand-primary-light)' }};"
                                >
                                    {{ $item['badge'] }}
                                </span>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endforeach
        </nav>
        <script>
            (function () {
                try {
                    var nav = document.getElementById('vetco-sidebar-nav');
                    var savedScroll = sessionStorage.getItem('vetco_sidebar_scroll');
                    if (nav && savedScroll !== null) {
                        nav.scrollTop = parseInt(savedScroll, 10) || 0;
                    }
                } catch (_) {}
            })();
        </script>

        <!-- Footer fijo de Sidebar: Clínica activa (compacto, jamás se estira) -->
        <div class="p-3 border-t shrink-0" style="border-color: var(--border-subtle);">
            <div class="rounded-xl p-2.5 border flex items-center gap-2.5" style="background-color: var(--surface-subtle); border-color: var(--border-subtle);" title="{{ $currentClinic?->name }} — {{ $currentBranch?->name }}">
                <span class="h-2.5 w-2.5 rounded-full shrink-0" style="background-color: var(--status-ok); box-shadow: 0 0 8px var(--status-ok);"></span>
                <div class="sidebar-clinic-meta min-w-0 leading-tight">
                    <div class="text-xs font-semibold truncate">{{ $currentClinic?->name ?? 'VETCO' }}</div>
                    <div class="text-[11px] truncate" style="color: var(--text-muted);">{{ $currentBranch?->name ?? 'Matriz' }} · {{ $currentBranch?->code ?? 'SUC-01' }}</div>
                </div>
            </div>
        </div>
    </aside>

    <!-- ÁREA DE TRABAJO PRINCIPAL -->
    <div class="flex-1 flex flex-col min-w-0 min-h-dvh">
        <!-- TOPBAR MODERNA CON BREADCRUMBS, NOTIFICACIONES Y PERFIL -->
        <header
            class="sticky top-0 z-20 h-16 px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-3 border-b backdrop-blur-xl"
            style="background-color: var(--surface-topbar); border-color: var(--border-subtle);"
        >
            <div class="flex items-center gap-3 min-w-0">
                <button
                    type="button"
                    id="btn-open-mobile-menu"
                    class="lg:hidden inline-flex items-center justify-center h-10 w-10 rounded-xl border shrink-0"
                    style="border-color: var(--border-subtle); background-color: var(--surface-card);"
                    aria-label="Abrir navegación"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                </button>

                @if(! empty($vetcoBackNav))
                    <a
                        href="{{ $vetcoBackNav['url'] }}"
                        data-vetco-back
                        title="{{ $vetcoBackNav['title'] }}"
                        aria-label="{{ $vetcoBackNav['title'] }}"
                        class="vetco-btn vetco-btn-outline text-xs min-h-[36px] h-9 px-2.5 sm:px-3 shrink-0"
                    >
                        <x-ui.icon name="arrow-left" class="h-4 w-4 shrink-0" />
                        <span class="hidden sm:inline">Regresar</span>
                    </a>
                @endif

                <!-- Breadcrumbs dinámicos -->
                <div class="min-w-0">
                    <!-- <nav class="hidden sm:flex items-center gap-1.5 text-[11px] font-medium" style="color: var(--text-muted);" aria-label="Ruta actual">
                        <a href="{{ route('app.dashboard') }}" class="hover:underline">VETCO</a>
                        <span>/</span>
                        <span>{{ $activeSection }}</span>
                        <span>/</span>
                        <span style="color: var(--text-secondary);">@yield('page_title', 'Panel de Control')</span>
                    </nav> -->
                    <h1 class="text-base sm:text-lg font-extrabold tracking-tight truncate">@yield('page_title', 'Panel de Control')</h1>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-2.5 shrink-0">
                @can('billing.invoices.create')
                    <a href="{{ route('app.billing.pos.index') }}" class="hidden md:inline-flex vetco-btn vetco-btn-outline text-xs min-h-[36px] py-1.5 px-3">
                        <x-ui.icon name="pos" class="h-3.5 w-3.5" />
                        <span>POS</span>
                    </a>
                @endcan

                <!-- Campana de Notificaciones con Popover -->
                <div class="relative" data-popover-root>
                    <button
                        type="button"
                        data-popover-trigger
                        class="relative inline-flex items-center justify-center h-10 w-10 rounded-xl border transition hover:opacity-90 cursor-pointer"
                        style="border-color: var(--border-subtle); background-color: var(--surface-card); color: var(--text-secondary);"
                        aria-label="Alertas operativas"
                        aria-expanded="false"
                    >
                        <x-ui.icon name="bell" class="h-4.5 w-4.5" />
                        @if($alertCount > 0)
                            <span class="absolute -top-1 -right-1 h-4.5 min-w-4.5 px-1 rounded-full text-[10px] font-bold flex items-center justify-center text-white" style="background: #ef4444;">
                                {{ $alertCount }}
                            </span>
                        @endif
                    </button>

                    <div data-popover-panel class="hidden absolute right-0 mt-2 w-80 max-w-[calc(100vw-2rem)] vetco-popover p-3 space-y-2.5 z-40">
                        <div class="flex items-center justify-between px-1 pb-2 border-b" style="border-color: var(--border-subtle);">
                            <span class="text-xs font-bold">Alertas de la Clínica</span>
                            <x-ui.badge :tone="$alertCount > 0 ? 'warning' : 'success'">{{ $alertCount > 0 ? $alertCount.' pendientes' : 'Al día' }}</x-ui.badge>
                        </div>
                        @forelse($alerts as $alert)
                            <a href="{{ $alert['url'] }}" class="block rounded-xl p-2.5 border transition hover:border-blue-400" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold">{{ $alert['title'] }}</span>
                                    <x-ui.badge :tone="$alert['tone']" class="text-[10px] py-0 px-1.5">Ver</x-ui.badge>
                                </div>
                                <p class="text-[11px] mt-0.5" style="color: var(--text-muted);">{{ $alert['detail'] }}</p>
                            </a>
                        @empty
                            <p class="text-xs py-3 text-center" style="color: var(--text-muted);">Todo al corriente en citas e inventario.</p>
                        @endforelse
                    </div>
                </div>

                <!-- Menú de Perfil de Usuario -->
                <div class="relative" data-popover-root>
                    <button
                        type="button"
                        data-popover-trigger
                        class="flex items-center gap-2.5 pl-1.5 pr-2.5 py-1 rounded-xl border transition hover:opacity-95 cursor-pointer"
                        style="border-color: var(--border-subtle); background-color: var(--surface-card);"
                        aria-expanded="false"
                    >
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-xs font-extrabold text-white shrink-0" style="background: linear-gradient(135deg, var(--brand-primary) 0%, var(--brand-primary-strong) 100%);">
                            {{ $initials ?: 'V' }}
                        </span>
                        <div class="hidden md:block text-left leading-tight max-w-[140px]">
                            <div class="text-xs font-bold truncate">{{ $user?->name }}</div>
                            <div class="text-[11px] truncate" style="color: var(--text-muted);">{{ $roleLabel }}</div>
                        </div>
                        <svg class="hidden md:block h-3.5 w-3.5" style="color: var(--text-muted);" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
                    </button>

                    <div data-popover-panel class="hidden absolute right-0 mt-2 w-72 vetco-popover p-2.5 space-y-2 z-40">
                        <div class="px-2.5 py-2 border-b" style="border-color: var(--border-subtle);">
                            <div class="text-xs font-bold truncate">{{ $user?->name }}</div>
                            <div class="text-[11px] truncate" style="color: var(--text-muted);">{{ $user?->email }}</div>
                            <div class="mt-1.5"><x-ui.badge tone="primary">{{ $roleLabel }}</x-ui.badge></div>
                        </div>
                        <div class="px-2.5 py-2 border-b" style="border-color: var(--border-subtle);">
                            <x-ui.appearance-picker :current-accent="$htmlAccent" />
                        </div>
                        <a href="{{ route('app.settings.index') }}" class="flex items-center gap-2 px-2.5 py-2 rounded-lg text-xs font-semibold transition hover:bg-blue-500/10" style="color: var(--text-primary);">
                            <x-ui.icon name="settings" class="h-3.5 w-3.5" />
                            <span>Más ajustes</span>
                        </a>
                        <form method="POST" action="{{ route('logout') }}" class="pt-0.5">
                            @csrf
                            <button type="submit" class="w-full text-left px-2.5 py-2 rounded-lg text-xs font-semibold transition hover:bg-red-500/15 cursor-pointer" style="color: var(--status-danger);">
                                Cerrar sesión
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        @if(! empty($vetcoSubNav))
            <!-- SUB-HEADER DE NAVEGACIÓN CONTEXTUAL DEL MÓDULO ACTIVO -->
            <nav
                class="sticky top-16 z-10 border-b backdrop-blur-xl px-4 sm:px-6 lg:px-8 overflow-x-auto no-print"
                style="background-color: var(--surface-topbar); border-color: var(--border-subtle);"
                aria-label="Sub-navegación del módulo"
            >
                <div class="max-w-[1440px] mx-auto flex items-center gap-1.5 min-w-max">
                    @foreach($vetcoSubNav as $tab)
                        <a
                            href="{{ $tab['url'] }}"
                            class="relative inline-flex items-center px-3 py-2.5 text-xs font-semibold transition whitespace-nowrap {{ $tab['is_active'] ? 'font-bold' : 'hover:opacity-90' }}"
                            style="color: {{ $tab['is_active'] ? 'var(--brand-primary-light)' : 'var(--text-muted)' }};"
                            @if($tab['is_active']) aria-current="page" @endif
                        >
                            <span>{{ $tab['label'] }}</span>
                            @if($tab['is_active'])
                                <span class="absolute bottom-0 inset-x-1.5 h-0.5 rounded-full" style="background: var(--brand-primary);"></span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </nav>
        @endif

        <!-- CONTENIDO PRINCIPAL (responsivo para celular, tablet y pantallas anchas) -->
        <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8 max-w-[1440px] w-full mx-auto pb-24 lg:pb-10">
            @yield('content')
        </main>
    </div>
</div>

<!-- BARRA INFERIOR TÁCTIL EN MÓVIL Y TABLET VERTICAL -->
<nav
    class="lg:hidden fixed bottom-0 inset-x-0 z-30 border-t px-2 pt-1.5 pb-[calc(0.45rem+env(safe-area-inset-bottom,0px))] grid grid-cols-5 gap-1 backdrop-blur-xl no-print"
    style="background-color: var(--surface-topbar); border-color: var(--border-subtle);"
    aria-label="Navegación móvil rápida"
>
    <a href="{{ route('app.dashboard') }}" class="flex flex-col items-center gap-0.5 py-1 rounded-lg text-[10.5px] font-semibold" style="color: {{ request()->routeIs('app.dashboard') ? 'var(--brand-primary-light)' : 'var(--text-muted)' }};">
        <x-ui.icon name="dashboard" class="h-5 w-5" />
        <span>Inicio</span>
    </a>
    @can('appointments.view')
        <a href="{{ route('app.appointments.index') }}" class="flex flex-col items-center gap-0.5 py-1 rounded-lg text-[10.5px] font-semibold" style="color: {{ request()->routeIs('app.appointments.*') ? 'var(--brand-primary-light)' : 'var(--text-muted)' }};">
            <x-ui.icon name="calendar" class="h-5 w-5" />
            <span>Agenda</span>
        </a>
    @endcan
    @can('patients.patients.view')
        <a href="{{ route('app.patients.index') }}" class="flex flex-col items-center gap-0.5 py-1 rounded-lg text-[10.5px] font-semibold" style="color: {{ request()->routeIs('app.patients.*') ? 'var(--brand-primary-light)' : 'var(--text-muted)' }};">
            <x-ui.icon name="heart" class="h-5 w-5" />
            <span>Pacientes</span>
        </a>
    @endcan
    @can('clinical.records.view')
        <a href="{{ route('app.clinical.index') }}" class="flex flex-col items-center gap-0.5 py-1 rounded-lg text-[10.5px] font-semibold" style="color: {{ request()->routeIs('app.clinical.*') ? 'var(--brand-primary-light)' : 'var(--text-muted)' }};">
            <x-ui.icon name="file-medical" class="h-5 w-5" />
            <span>Historias</span>
        </a>
    @endcan
    @can('billing.invoices.create')
        <a href="{{ route('app.billing.pos.index') }}" class="flex flex-col items-center gap-0.5 py-1 rounded-lg text-[10.5px] font-semibold" style="color: {{ request()->routeIs('app.billing.*') ? 'var(--brand-primary-light)' : 'var(--text-muted)' }};">
            <x-ui.icon name="pos" class="h-5 w-5" />
            <span>POS</span>
        </a>
    @endcan
</nav>

<!-- MODAL DE CONFIRMACIÓN GLOBAL -->
<x-ui.confirm-dialog />

<!-- TOASTS FLOTANTES NO INTRUSIVOS -->
<div class="fixed bottom-20 lg:bottom-6 right-4 z-50 space-y-2.5 max-w-sm w-[calc(100%-2rem)] no-print" role="status" aria-live="polite">
    @if(session('toast'))
        @php
            $toast = session('toast');
            $isErr = ($toast['type'] ?? 'success') === 'error';
        @endphp
        <div
            data-toast-item
            class="vetco-popover overflow-hidden transition duration-200"
            style="border-color: {{ $isErr ? 'var(--status-danger)' : 'var(--status-ok)' }};"
        >
            <div class="px-4 py-3 flex items-start gap-3">
                <span class="mt-0.5 h-2.5 w-2.5 rounded-full shrink-0" style="background: {{ $isErr ? 'var(--status-danger)' : 'var(--status-ok)' }};"></span>
                <p class="text-xs sm:text-sm font-medium flex-1">{{ $toast['message'] ?? '' }}</p>
                <button type="button" onclick="this.closest('[data-toast-item]').remove()" class="text-xs opacity-70 hover:opacity-100" aria-label="Cerrar aviso">✕</button>
            </div>
            <div class="h-0.5 w-full vetco-toast-bar" style="background: {{ $isErr ? 'var(--status-danger)' : 'var(--status-ok)' }};"></div>
        </div>
    @endif

    @if($errors->any())
        <div
            data-error-banner
            class="vetco-popover overflow-hidden transition duration-200"
            style="border-color: var(--status-danger);"
        >
            <div class="px-4 py-3 flex items-start gap-3">
                <span class="mt-0.5 h-2.5 w-2.5 rounded-full shrink-0" style="background: var(--status-danger);"></span>
                <div class="flex-1 text-xs">
                    <strong class="block font-bold mb-1">Revisa los campos (tus datos se conservaron):</strong>
                    <ul class="list-disc pl-4 space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                <button type="button" onclick="this.closest('[data-error-banner]').remove()" class="text-xs opacity-70 hover:opacity-100" aria-label="Cerrar aviso">✕</button>
            </div>
        </div>
    @endif
</div>
@if($errors->any())
    @php
        $vetcoReopenModal = old('_vetco_modal');
        $vetcoOldInput = \Illuminate\Support\Arr::except(old(), ['_token', '_method', 'password', 'password_confirmation', 'portal_password']);
    @endphp
    @if($vetcoReopenModal)
        <script>document.body.setAttribute('data-reopen-modal', @json($vetcoReopenModal));</script>
    @endif
    <script id="vetco-old-input" type="application/json">@json($vetcoOldInput)</script>
@endif
</body>
</html>
