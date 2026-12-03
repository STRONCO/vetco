@props([
    'name',
    'options' => [],
    'remoteUrl' => null,
    'selected' => null,
    'selectedLabel' => null,
    'placeholder' => 'Escribe para buscar o selecciona...',
    'emptyText' => 'Sin coincidencias para tu búsqueda.',
    'required' => false,
    'id' => null,
])

@php
    $uid = $id ?: 'sselect-'.\Illuminate\Support\Str::random(6);
    $resolvedLabel = $selectedLabel !== null ? (string) $selectedLabel : '';
    if ($resolvedLabel === '' && $selected !== null && $selected !== '') {
        foreach ($options as $opt) {
            if ((string) ($opt['value'] ?? '') === (string) $selected) {
                $resolvedLabel = (string) ($opt['label'] ?? '');
                break;
            }
        }
    }
    $hasValue = $selected !== null && $selected !== '';
@endphp

<div
    class="relative"
    data-searchable-select
    @if($remoteUrl) data-remote-url="{{ $remoteUrl }}" @endif
    data-empty-text="{{ $emptyText }}"
    data-required="{{ $required ? '1' : '0' }}"
>
    <input
        type="hidden"
        id="{{ $uid }}"
        name="{{ $name }}"
        value="{{ $hasValue ? $selected : '' }}"
        data-ss-value
    >

    <div class="relative">
        <input
            type="text"
            id="{{ $uid }}-search"
            value="{{ $resolvedLabel }}"
            placeholder="{{ $placeholder }}"
            autocomplete="off"
            role="combobox"
            aria-autocomplete="list"
            aria-expanded="false"
            aria-controls="{{ $uid }}-listbox"
            data-ss-input
            class="vetco-input pr-14"
        >

        <button
            type="button"
            data-ss-clear
            class="{{ $resolvedLabel !== '' ? '' : 'hidden' }} absolute right-8 top-1/2 -translate-y-1/2 inline-flex h-6 w-6 items-center justify-center rounded-md text-xs transition hover:opacity-100 opacity-70"
            style="color: var(--text-muted);"
            aria-label="Limpiar selección"
            title="Limpiar selección"
        >✕</button>

        <button
            type="button"
            data-ss-toggle
            tabindex="-1"
            class="absolute right-2 top-1/2 -translate-y-1/2 inline-flex h-6 w-6 items-center justify-center rounded-md"
            style="color: var(--text-muted);"
            aria-label="Mostrar opciones"
        >
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
        </button>
    </div>

    <div
        id="{{ $uid }}-listbox"
        role="listbox"
        data-ss-list
        class="hidden absolute left-0 right-0 z-50 mt-1.5 max-h-60 overflow-y-auto vetco-popover p-1.5 space-y-0.5 shadow-xl"
    >
        <div data-ss-items class="space-y-0.5">
            @foreach($options as $opt)
                <button
                    type="button"
                    role="option"
                    data-ss-option
                    data-value="{{ $opt['value'] }}"
                    data-label="{{ $opt['label'] }}"
                    @if(! empty($opt['sublabel'])) data-sublabel="{{ $opt['sublabel'] }}" @endif
                    @if(! empty($opt['meta'])) data-meta="{{ json_encode($opt['meta']) }}" @endif
                    class="w-full text-left px-3 py-2 rounded-lg text-xs font-medium transition hover:bg-blue-500/15"
                >
                    <span class="block font-semibold truncate">{{ $opt['label'] }}</span>
                    @if(! empty($opt['sublabel']))
                        <span class="block text-[11px] truncate" style="color: var(--text-muted);">{{ $opt['sublabel'] }}</span>
                    @endif
                </button>
            @endforeach
        </div>
        <div data-ss-status class="hidden px-3 py-2 text-[11px] text-center" style="color: var(--text-muted);"></div>
    </div>
</div>
