@props(['href', 'icon'])
<a href="{{ $href }}" class="tile" data-nav>
    <x-icon :name="$icon" />
    <span class="tile__label">{{ $slot }}</span>
</a>