@php
    $missing = $parts->filter(fn ($part) => ! $saved->has($part))->count();
@endphp

<div class="part-grid" data-missing="{{ $missing }}">
    @foreach ($parts as $part)
        @php
            $measurement = $saved->get($part);
        @endphp

        <button type="button"
                class="part-card {{ $measurement ? 'part-card--done' : '' }}"
                data-measure-edit
                data-url="{{ route('measurements.edit', [$customer, $part]) }}">
            <span class="part-card__name">{{ __('measurements.parts.' . $part) }}</span>
            <span class="part-card__status">
                @if ($measurement)
                    {{ __('measurements.saved_count', ['done' => count($measurement->sizes ?? []), 'total' => count(config("garments.parts.{$part}.fields"))]) }}
                @else
                    {{ __('measurements.not_saved') }}
                @endif
            </span>
        </button>
    @endforeach
</div>

<p class="wizard__hint">
    {{ $missing > 0 ? __('orders.measurements_missing') : __('orders.measurements_done') }}
</p>