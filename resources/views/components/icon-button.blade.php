@props(['icon', 'label', 'variant' => null])
<button type="button" aria-label="{{ $label }}" title="{{ $label }}" {{ $attributes->class(['icon-button', "icon-button--{$variant}" => $variant]) }}>
    <x-icon :name="$icon" />
</button>