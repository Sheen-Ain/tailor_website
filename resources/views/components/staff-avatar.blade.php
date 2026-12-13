@props(['karigar'])
<span {{ $attributes->class(['staff-avatar']) }}>
    @if ($karigar->photo_exists ?? $karigar->photo()->exists())
        <img src="{{ route('karigars.photo', $karigar) }}" alt="{{ $karigar->name }}">
    @else
        <span aria-hidden="true">{{ mb_strtoupper(mb_substr($karigar->name, 0, 1)) }}</span>
    @endif
</span>
