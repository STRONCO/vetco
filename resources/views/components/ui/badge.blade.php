@props(['tone' => 'neutral'])

@php
    $style = match ($tone) {
        'primary' => 'background: var(--brand-primary-soft); color: var(--brand-primary-light);',
        'success' => 'background: var(--status-ok-bg); color: var(--status-ok);',
        'warning' => 'background: var(--status-warn-bg); color: var(--status-warn);',
        'danger' => 'background: var(--status-danger-bg); color: var(--status-danger);',
        'info' => 'background: var(--status-info-bg); color: var(--status-info);',
        default => 'background: var(--surface-elevated); color: var(--text-secondary);',
    };
@endphp

<span {{ $attributes->merge(['class' => 'vetco-badge']) }} style="{{ $style }}">
    {{ $slot }}
</span>
