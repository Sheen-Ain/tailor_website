@props(['variant' => 'primary', 'size' => null, 'icon' => null, 'type' => 'button'])
<button type="{{ $type }}" {{ $attributes->class(['button', "button--{$variant}", 'button--large' => $size === 'large']) }}>
    @if ($icon)
        <x-icon :name="$icon" />
    @endif
    <span>{{ $slot }}</span>
</button>