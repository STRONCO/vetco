@props([
    'name',
    'value' => null,
    'id' => null,
    'placeholderKg' => 'Ej. 12.500',
    'placeholderG' => 'Ej. 50 (1–999)',
    'required' => false,
])

@php
    $numericVal = ($value !== null && $value !== '') ? round((float) $value, 3) : null;
    $initialUnit = ($numericVal !== null && $numericVal > 0 && $numericVal < 1.0) ? 'g' : 'kg';
    $initialDisplay = '';
    $initialHidden = '';

    if ($numericVal !== null && $numericVal > 0) {
        $initialHidden = rtrim(rtrim(number_format($numericVal, 3, '.', ''), '0'), '.');
        $initialDisplay = $initialUnit === 'g'
            ? (string) (int) round($numericVal * 1000)
            : $initialHidden;
    }
@endphp

<div
    data-weight-input
    data-unit="{{ $initialUnit }}"
    data-placeholder-kg="{{ $placeholderKg }}"
    data-placeholder-g="{{ $placeholderG }}"
    class="space-y-1"
>
    <input
        type="hidden"
        @if($id) id="{{ $id }}" @endif
        name="{{ $name }}"
        value="{{ $initialHidden }}"
        data-weight-hidden
    >

    <div class="flex items-stretch gap-1.5">
        <input
            type="text"
            inputmode="{{ $initialUnit === 'g' ? 'numeric' : 'decimal' }}"
            value="{{ $initialDisplay }}"
            placeholder="{{ $initialUnit === 'g' ? $placeholderG : $placeholderKg }}"
            autocomplete="off"
            @if($required) required @endif
            data-weight-display
            class="vetco-input flex-1 min-w-0 tabular-nums"
        >
        <div
            class="inline-flex rounded-xl p-0.5 border shrink-0 items-center"
            style="background: var(--surface-subtle); border-color: var(--border-input);"
            role="group"
            aria-label="Unidad de peso"
        >
            <button
                type="button"
                data-weight-unit="kg"
                class="px-2.5 h-full min-h-[34px] rounded-lg text-xs font-bold transition cursor-pointer"
                aria-pressed="{{ $initialUnit === 'kg' ? 'true' : 'false' }}"
            >kg</button>
            <button
                type="button"
                data-weight-unit="g"
                class="px-2.5 h-full min-h-[34px] rounded-lg text-xs font-bold transition cursor-pointer"
                aria-pressed="{{ $initialUnit === 'g' ? 'true' : 'false' }}"
            >g</button>
        </div>
    </div>

    <div data-weight-hint class="text-[11px] min-h-[16px] tabular-nums" style="color: var(--text-muted);"></div>
</div>
