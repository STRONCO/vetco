@props([
    'name',
    'label',
    'hint' => null,
    'checked' => false,
    'value' => '1',
    'id' => null,
    'sendUnchecked' => false,
])

<label class="vetco-toggle">
    @if($sendUnchecked)
        <input type="hidden" name="{{ $name }}" value="0">
    @endif
    <input
        type="checkbox"
        @if($id) id="{{ $id }}" @endif
        name="{{ $name }}"
        value="{{ $value }}"
        @checked($checked)
        {{ $attributes }}
    >
    <span class="vetco-toggle-track" aria-hidden="true"></span>
    <span class="leading-tight">
        <span class="block text-sm font-medium">{{ $label }}</span>
        @if($hint)
            <span class="block text-xs mt-0.5" style="color: var(--text-muted);">{{ $hint }}</span>
        @endif
    </span>
</label>
