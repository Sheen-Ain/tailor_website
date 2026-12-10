@props(['icon', 'label', 'variant' => null])
@php($href = $attributes->get('href'))

@if ($href)
    <a href="{{ $href }}" aria-label="{{ $label }}" title="{{ $label }}"
       {{ $attributes->except('href')->class(['icon-button', "icon-button--{$variant}" => $variant]) }}>
        <x-icon :name="$icon" />
    </a>
@else
    <button type="button" aria-label="{{ $label }}" title="{{ $label }}"
            {{ $attributes->class(['icon-button', "icon-button--{$variant}" => $variant]) }}>
        <x-icon :name="$icon" />
    </button>
@endif
