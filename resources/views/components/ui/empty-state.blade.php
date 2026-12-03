@props([
    'title',
    'description' => null,
    'icon' => 'activity',
])

<div class="rounded-2xl border border-dashed p-8 text-center space-y-2.5" style="border-color: var(--border-strong); background-color: var(--surface-subtle);">
    <div class="inline-flex h-11 w-11 items-center justify-center rounded-2xl mx-auto" style="background: var(--brand-primary-soft); color: var(--brand-primary-light);">
        <x-ui.icon :name="$icon" class="h-5 w-5" />
    </div>
    <p class="font-bold text-sm">{{ $title }}</p>
    @if($description)
        <p class="text-xs max-w-md mx-auto" style="color: var(--text-muted);">{{ $description }}</p>
    @endif
    @if(isset($actions))
        <div class="pt-2 flex justify-center gap-2">{{ $actions }}</div>
    @endif
</div>
