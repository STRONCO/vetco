@props([
    'label',
    'value',
    'meta' => null,
    'icon' => 'activity',
    'tone' => 'primary',
    'href' => null,
])

@php
    $toneStyles = match ($tone) {
        'success' => ['bg' => 'var(--status-ok-bg)', 'fg' => 'var(--status-ok)'],
        'warning' => ['bg' => 'var(--status-warn-bg)', 'fg' => 'var(--status-warn)'],
        'danger' => ['bg' => 'var(--status-danger-bg)', 'fg' => 'var(--status-danger)'],
        'info' => ['bg' => 'var(--status-info-bg)', 'fg' => 'var(--status-info)'],
        default => ['bg' => 'var(--brand-primary-soft)', 'fg' => 'var(--brand-primary-light)'],
    };
    $tag = $href ? 'a' : 'article';
@endphp

<{{ $tag }} @if($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'vetco-kpi-card p-5 flex flex-col justify-between gap-3']) }}>
    <div class="flex items-start justify-between gap-3">
        <span class="text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">{{ $label }}</span>
        <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl shrink-0" style="background-color: {{ $toneStyles['bg'] }}; color: {{ $toneStyles['fg'] }};">
            <x-ui.icon :name="$icon" class="h-4.5 w-4.5" />
        </span>
    </div>
    <div>
        <div class="text-2xl sm:text-3xl font-extrabold tracking-tight tabular-nums">{{ $value }}</div>
        @if($meta)
            <div class="mt-1 text-xs font-medium" style="color: var(--text-secondary);">{{ $meta }}</div>
        @endif
    </div>
</{{ $tag }}>
