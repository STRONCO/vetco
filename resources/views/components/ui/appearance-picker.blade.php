@props([
    'endpoint' => route('preferences.theme'),
    'currentAccent' => auth()->user()?->resolvedUiAccent() ?? '#3b82f6',
])

@php
    $presets = config('vetco.accent_presets', []);
@endphp

<div class="space-y-2.5">
    <div>
        <div class="text-[10.5px] font-bold uppercase tracking-wider mb-1.5" style="color: var(--text-muted);">Modo</div>
        <div class="grid grid-cols-2 gap-1 rounded-xl p-1 border" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
            <button
                type="button"
                data-theme-switch="dark"
                data-theme-endpoint="{{ $endpoint }}"
                class="px-2.5 py-1.5 rounded-lg text-xs font-semibold transition cursor-pointer inline-flex items-center justify-center gap-1.5"
            >
                <span>Oscuro</span>
            </button>
            <button
                type="button"
                data-theme-switch="light"
                data-theme-endpoint="{{ $endpoint }}"
                class="px-2.5 py-1.5 rounded-lg text-xs font-semibold transition cursor-pointer inline-flex items-center justify-center gap-1.5"
            >
                <span>Claro</span>
            </button>
        </div>
    </div>

    <div>
        <div class="flex items-center justify-between mb-1.5">
            <span class="text-[10.5px] font-bold uppercase tracking-wider" style="color: var(--text-muted);">Color principal</span>
            <span data-accent-hex class="text-[10px] font-mono font-semibold" style="color: var(--text-muted);">{{ strtoupper($currentAccent) }}</span>
        </div>

        <div class="flex flex-wrap items-center gap-1.5">
            @foreach($presets as $hex => $label)
                <button
                    type="button"
                    data-accent-preset="{{ $hex }}"
                    data-accent-endpoint="{{ $endpoint }}"
                    title="{{ $label }}"
                    aria-label="Color {{ $label }}"
                    class="h-6 w-6 rounded-full cursor-pointer transition hover:scale-110 shrink-0 border border-black/15"
                    style="background-color: {{ $hex }};"
                ></button>
            @endforeach

            <label
                class="h-6 px-2 rounded-full border inline-flex items-center gap-1 text-[10.5px] font-semibold cursor-pointer transition hover:opacity-90"
                style="background: var(--surface-subtle); border-color: var(--border-strong); color: var(--text-secondary);"
                title="Elegir cualquier color personalizado"
            >
                <input
                    type="color"
                    value="{{ $currentAccent }}"
                    data-accent-picker
                    data-accent-endpoint="{{ $endpoint }}"
                    aria-label="Paleta de color personalizada"
                    class="h-3.5 w-3.5 rounded-full border-0 p-0 bg-transparent cursor-pointer"
                >
                <span>Paleta</span>
            </label>
        </div>
    </div>

    <div class="pt-1 border-t" style="border-color: var(--border-subtle);">
        <div class="text-[10.5px] font-bold uppercase tracking-wider mb-1.5" style="color: var(--text-muted);">Tamaño de letra</div>
        <div class="grid grid-cols-4 gap-1 rounded-xl p-1 border" style="background: var(--surface-subtle); border-color: var(--border-subtle);">
            @foreach([
                'sm' => ['short' => 'A-', 'title' => 'Compacta'],
                'md' => ['short' => 'A', 'title' => 'Normal'],
                'lg' => ['short' => 'A+', 'title' => 'Grande'],
                'xl' => ['short' => 'A++', 'title' => 'Extra grande'],
            ] as $fsKey => $fsMeta)
                <button
                    type="button"
                    data-font-size-switch="{{ $fsKey }}"
                    data-font-size-endpoint="{{ $endpoint }}"
                    title="{{ $fsMeta['title'] }}"
                    aria-label="Tamaño de letra {{ $fsMeta['title'] }}"
                    class="px-1.5 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer"
                >
                    {{ $fsMeta['short'] }}
                </button>
            @endforeach
        </div>
    </div>
</div>
