@props([
    'title',
    'subtitle' => null,
])

<div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 pb-1">
    <div class="min-w-0">
        <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight">{{ $title }}</h2>
        @if($subtitle)
            <p class="text-sm mt-0.5" style="color: var(--text-muted);">{{ $subtitle }}</p>
        @endif
    </div>
    @if(isset($actions))
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            {{ $actions }}
        </div>
    @elseif(trim((string) $slot) !== '')
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            {{ $slot }}
        </div>
    @endif
</div>
