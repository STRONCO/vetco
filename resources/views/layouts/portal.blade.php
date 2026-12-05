<!DOCTYPE html>
@php
    $portalTheme = auth()->user()?->resolvedUiTheme() ?? 'light';
    $portalAccent = auth()->user()?->resolvedUiAccent() ?? '#3b82f6';
    $portalFontSize = auth()->user()?->resolvedUiFontSize() ?? 'md';
    $portalUser = auth()->user();
    $portalInitials = collect(explode(' ', trim((string) ($portalUser?->name ?? 'P'))))
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('') ?: 'P';
@endphp
<html lang="es-MX" data-theme="{{ $portalTheme }}" data-accent="{{ $portalAccent }}" data-font-size="{{ $portalFontSize }}" style="--user-accent: {{ $portalAccent }};">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $portalAccent }}">
    <meta name="application-name" content="VETCO">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="VETCO">
    <link rel="manifest" href="{{ asset('manifest.json') }}?v=2">
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=2" sizes="any">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('icons/icon-180.png') }}?v=2">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('icons/icon-192.png') }}?v=2">
    <title>@yield('title', 'Portal de Propietarios') — VETCO</title>
    <style>html[data-theme="dark"],html[data-theme="dark"] body{background:#0e1118;color:#f1f5f9}html[data-theme="light"],html[data-theme="light"] body{background:#f8fafc;color:#0f172a}</style>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap">
    <script>
        (function () {
            try {
                localStorage.setItem('vetco_ui_theme', '{{ $portalTheme }}');
                localStorage.setItem('vetco_ui_accent', '{{ $portalAccent }}');
                localStorage.setItem('vetco_ui_font_size', '{{ $portalFontSize }}');
            } catch (_) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh flex flex-col antialiased selection:bg-blue-500/25">
    <div id="vetco-top-progress" class="no-print" aria-hidden="true"></div>
    <div id="vetco-latency-pill" class="no-print" role="status" aria-live="polite" aria-hidden="true" hidden>
        <span class="vetco-paw-pulse" aria-hidden="true">
            <svg width="16" height="16" class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor"><circle cx="7.5" cy="8.5" r="2"/><circle cx="12" cy="6.5" r="2"/><circle cx="16.5" cy="8.5" r="2"/><path d="M12 11c-2.6 0-5 2.1-5 4.6 0 1.4 1.1 2.4 2.5 2.4 1 0 1.7-.4 2.5-.4s1.5.4 2.5.4c1.4 0 2.5-1 2.5-2.4 0-2.5-2.4-4.6-5-4.6z"/></svg>
        </span>
        <span id="vetco-latency-text">Consultando tus mascotas...</span>
    </div>
    <!-- TOPBAR EDITORIAL MINIMALISTA (ESTILO NIKE APP / WEB) -->
    <header class="border-b sticky top-0 z-30 backdrop-blur-xl" style="background-color: var(--surface-topbar); border-color: var(--border-subtle);">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">
            <!-- Marca / Clínica -->
            <button
                type="button"
                data-portal-tab-trigger="home"
                class="flex items-center gap-2.5 min-w-0 text-left cursor-pointer group"
            >
                <span class="inline-flex h-9 w-9 items-center justify-center rounded-full shrink-0 shadow-sm transition group-hover:scale-105" style="background: linear-gradient(135deg, var(--brand-primary) 0%, var(--brand-primary-strong) 100%);">
                    <svg width="18" height="18" viewBox="0 0 40 40" class="h-4.5 w-4.5" fill="none" aria-hidden="true">
                        <path d="M17 7h6v10h10v6H23v10h-6V23H7v-6h10V7z" fill="#FFFFFF"/>
                    </svg>
                </span>
                <div class="leading-tight min-w-0">
                    <div class="font-extrabold text-sm sm:text-[15px] tracking-tight truncate">{{ $currentClinic?->name ?? 'VETCO' }}</div>
                    <div class="text-[11px] font-medium truncate" style="color: var(--text-muted);">Portal de Propietarios</div>
                </div>
            </button>

            <!-- Navegación Desktop Pill Centrada -->
            <nav class="hidden lg:flex items-center gap-1 p-1 rounded-full border" style="background: var(--surface-subtle); border-color: var(--border-subtle);" aria-label="Navegación del portal">
                @foreach([
                    'home' => 'Inicio',
                    'appointments' => 'Citas',
                    'health' => 'Salud',
                    'grooming' => 'Estética',
                    'invoices' => 'Recibos',
                ] as $tabKey => $tabLabel)
                    <button
                        type="button"
                        data-portal-tab-trigger="{{ $tabKey }}"
                        class="portal-nav-pill {{ $tabKey === 'home' ? 'is-active' : '' }}"
                        aria-pressed="{{ $tabKey === 'home' ? 'true' : 'false' }}"
                    >
                        {{ $tabLabel }}
                    </button>
                @endforeach
            </nav>

            <!-- Acciones derechas: Tema + Avatar / Cuenta -->
            <div class="flex items-center gap-2 shrink-0">
                <div class="relative" data-popover-root>
                    <button
                        type="button"
                        data-popover-trigger
                        class="inline-flex items-center justify-center gap-1.5 h-9 px-3 rounded-full border text-xs font-semibold transition hover:opacity-90 cursor-pointer"
                        style="background: var(--surface-card); border-color: var(--border-subtle); color: var(--text-primary);"
                        title="Personalizar tema y color"
                        aria-label="Personalizar tema y color"
                        aria-expanded="false"
                    >
                        <span class="h-3.5 w-3.5 rounded-full border border-black/15 shrink-0" style="background-color: var(--brand-primary);"></span>
                        <span class="hidden sm:inline">Tema</span>
                    </button>
                    <div data-popover-panel class="hidden absolute right-0 mt-2 w-72 max-w-[calc(100vw-2rem)] vetco-popover p-3.5 z-40">
                        <x-ui.appearance-picker :current-accent="$portalAccent" />
                    </div>
                </div>

                <div class="relative" data-popover-root>
                    <button
                        type="button"
                        data-popover-trigger
                        class="inline-flex items-center gap-2 h-9 pl-1 pr-2.5 sm:pr-3 rounded-full border transition hover:opacity-90 cursor-pointer"
                        style="background: var(--surface-card); border-color: var(--border-subtle);"
                        aria-label="Mi cuenta"
                        aria-expanded="false"
                    >
                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-full text-[11px] font-extrabold text-white shrink-0" style="background: linear-gradient(135deg, var(--brand-primary) 0%, var(--brand-primary-strong) 100%);">
                            {{ $portalInitials }}
                        </span>
                        <span class="hidden md:inline text-xs font-semibold max-w-[130px] truncate">{{ $portalUser?->name }}</span>
                    </button>
                    <div data-popover-panel class="hidden absolute right-0 mt-2 w-60 vetco-popover p-2.5 space-y-1.5 z-40">
                        <div class="px-2.5 py-2 border-b" style="border-color: var(--border-subtle);">
                            <div class="text-xs font-bold truncate">{{ $portalUser?->name }}</div>
                            <div class="text-[11px] truncate" style="color: var(--text-muted);">{{ $portalUser?->email }}</div>
                        </div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full text-left px-2.5 py-2 rounded-xl text-xs font-semibold transition hover:bg-red-500/15 cursor-pointer" style="color: var(--status-danger);">
                                Cerrar sesión
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- CONTENIDO PRINCIPAL -->
    <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 lg:px-8 pt-5 sm:pt-8 pb-28 lg:pb-12">
        @yield('content')
    </main>

    <!-- BARRA DE NAVEGACIÓN INFERIOR NATIVA EN CELULAR / TABLET (ESTILO NIKE APP) -->
    <nav
        class="lg:hidden fixed bottom-0 inset-x-0 z-40 border-t backdrop-blur-xl px-2 pt-1.5 pb-[calc(0.5rem+env(safe-area-inset-bottom,0px))]"
        style="background-color: var(--surface-topbar); border-color: var(--border-subtle);"
        aria-label="Menú inferior del portal"
    >
        <div class="grid grid-cols-5 gap-1 max-w-md mx-auto">
            <button type="button" data-portal-tab-trigger="home" class="portal-bottom-item is-active" aria-pressed="true">
                <x-ui.icon name="dashboard" class="h-5 w-5" />
                <span>Inicio</span>
            </button>
            <button type="button" data-portal-tab-trigger="appointments" class="portal-bottom-item" aria-pressed="false">
                <x-ui.icon name="calendar" class="h-5 w-5" />
                <span>Citas</span>
            </button>
            <button type="button" data-portal-tab-trigger="health" class="portal-bottom-item" aria-pressed="false">
                <x-ui.icon name="file-medical" class="h-5 w-5" />
                <span>Salud</span>
            </button>
            <button type="button" data-portal-tab-trigger="grooming" class="portal-bottom-item" aria-pressed="false">
                <x-ui.icon name="scissors" class="h-5 w-5" />
                <span>Estética</span>
            </button>
            <button type="button" data-portal-tab-trigger="invoices" class="portal-bottom-item" aria-pressed="false">
                <x-ui.icon name="receipt" class="h-5 w-5" />
                <span>Recibos</span>
            </button>
        </div>
    </nav>

    <!-- TOASTS FLOTANTES -->
    <div class="fixed bottom-24 lg:bottom-6 right-4 z-50 w-[calc(100%-2rem)] max-w-sm space-y-2">
        @if(session('toast'))
            @php $toast = session('toast'); $isErr = ($toast['type'] ?? 'success') === 'error'; @endphp
            <div data-toast-item class="vetco-popover overflow-hidden transition duration-200" style="border-color: {{ $isErr ? 'var(--status-danger)' : 'var(--status-ok)' }};">
                <div class="px-4 py-3 flex items-start gap-3">
                    <span class="mt-0.5 h-2.5 w-2.5 rounded-full shrink-0" style="background: {{ $isErr ? 'var(--status-danger)' : 'var(--status-ok)' }};"></span>
                    <p class="text-xs sm:text-sm font-medium flex-1">{{ $toast['message'] ?? '' }}</p>
                    <button type="button" onclick="this.closest('[data-toast-item]').remove()" class="text-xs opacity-70 hover:opacity-100" aria-label="Cerrar aviso">✕</button>
                </div>
            </div>
        @endif

        @if($errors->any())
            <div data-error-banner class="vetco-popover overflow-hidden transition duration-200" style="border-color: var(--status-danger);">
                <div class="px-4 py-3 flex items-start gap-3">
                    <span class="mt-0.5 h-2.5 w-2.5 rounded-full shrink-0" style="background: var(--status-danger);"></span>
                    <div class="flex-1 text-xs">
                        <strong class="block font-bold mb-1">Revisa los campos:</strong>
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
</body>
</html>
