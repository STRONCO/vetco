@extends('layouts.guest')

@section('title', $portalMode ? 'Portal de Propietarios' : 'Iniciar Sesión')

@section('content')
    <div class="vetco-card overflow-hidden">
        <div class="h-1.5 w-full" style="background: linear-gradient(90deg, var(--brand-primary) 0%, var(--brand-accent) 100%);"></div>

        <div class="p-6 sm:p-8 space-y-6">
            <div class="flex items-center gap-3.5">
                <span class="inline-flex h-12 w-12 items-center justify-center rounded-2xl shrink-0 shadow-md" style="background: linear-gradient(135deg, var(--brand-primary) 0%, var(--brand-primary-strong) 100%);">
                    <svg viewBox="0 0 40 40" class="h-6.5 w-6.5" fill="none" aria-hidden="true">
                        <path d="M17 7h6v10h10v6H23v10h-6V23H7v-6h10V7z" fill="#FFFFFF"/>
                    </svg>
                </span>
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-widest" style="color: var(--brand-primary-light);">VETCO Cloud</span>
                    <h1 class="text-xl font-extrabold tracking-tight">
                        {{ $portalMode ? 'Portal de Propietarios' : 'Acceso al Sistema' }}
                    </h1>
                </div>
            </div>

            <p class="text-xs sm:text-sm leading-relaxed" style="color: var(--text-muted);">
                {{ $portalMode ? 'Consulta tus próximas citas, cartilla de vacunas y la información clínica compartida por tu veterinario.' : 'Inicia sesión con tu cuenta de médico veterinario, recepción o administración.' }}
            </p>

            @if(session('toast'))
                <div class="rounded-xl px-4 py-3 text-xs font-medium border" style="background-color: var(--status-ok-bg); border-color: var(--status-ok);">
                    {{ session('toast')['message'] }}
                </div>
            @endif

            <form method="POST" action="{{ $portalMode ? route('portal.login.attempt') : route('login.attempt') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="email" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--text-secondary);">Correo electrónico</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="username"
                        maxlength="150"
                        class="vetco-input"
                        placeholder="{{ $portalMode ? 'propietario@vetco.mx' : 'usuario@vetco.mx' }}"
                    >
                    @error('email')
                        <p class="mt-1.5 text-xs font-medium" style="color: var(--status-danger);">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--text-secondary);">Contraseña</label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        minlength="6"
                        autocomplete="current-password"
                        class="vetco-input"
                        placeholder="••••••••"
                    >
                    @error('password')
                        <p class="mt-1.5 text-xs font-medium" style="color: var(--status-danger);">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-0.5">
                    <x-ui.toggle name="remember" label="Mantener sesión iniciada" />
                </div>

                <button type="submit" data-loading-text="Ingresando..." class="vetco-btn vetco-btn-primary w-full min-h-[44px]">
                    {{ $portalMode ? 'Ingresar al Portal' : 'Iniciar Sesión' }}
                </button>
            </form>

           
        </div>
    </div>
@endsection
