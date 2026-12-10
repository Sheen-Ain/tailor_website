@php
    $peak = max(1, max(array_column($trend, 'value')));
    $points = [];
    foreach ($trend as $index => $point) {
        $points[] = (50 + $index * 600 / max(1, count($trend) - 1)) . ',' . (180 - $point['value'] / $peak * 150);
    }
    $colors = ['#2d5548', '#d8a347', '#537ba0'];
    $totalQuantity = $garments->sum('quantity');
    $stops = [];
    $offset = 0;
    foreach (array_keys(config('garments.items')) as $index => $garment) {
        $share = ($garments->get($garment)?->quantity ?? 0) / max(1, $totalQuantity) * 100;
        $stops[] = $colors[$index] . ' ' . $offset . '% ' . ($offset + $share) . '%';
        $offset += $share;
    }
@endphp
<div class="analytics-charts">
    <section class="analytics-panel">
        <h3>{{ __('analytics.value_trend') }} ({{ __('orders.currency') }})</h3>
        <svg class="value-line-chart" viewBox="0 0 700 220" role="img" aria-label="{{ __('analytics.value_trend') }}">
            @foreach ([0, 1, 2] as $tick)
                <line x1="50" x2="650" y1="{{ 180 - $tick * 75 }}" y2="{{ 180 - $tick * 75 }}" stroke="#e4e8e3" />
                <text x="43" y="{{ 184 - $tick * 75 }}" text-anchor="end">{{ number_format($peak * $tick / 2) }}</text>
            @endforeach
            <polyline points="{{ implode(' ', $points) }}" fill="none" stroke="#2d5548" stroke-width="2.5" />
            @foreach ($trend as $index => $point)
                <a href="{{ route('orders', ['tab' => 'all', 'q' => $point['date']]) }}" data-nav aria-label="{{ $point['date'] }} {{ number_format($point['value']) }} {{ __('orders.currency') }}">
                    <circle cx="{{ 50 + $index * 600 / max(1, count($trend) - 1) }}" cy="{{ 180 - $point['value'] / $peak * 150 }}" r="4" fill="#2d5548"><title>{{ $point['date'] }} · {{ number_format($point['value']) }} {{ __('orders.currency') }}</title></circle>
                </a>
            @endforeach
            <text x="50" y="210">{{ $trend[0]['label'] }}</text>
            <text x="650" y="210" text-anchor="end">{{ $trend[count($trend) - 1]['label'] }}</text>
        </svg>
        <p class="analytics-note">{{ __('analytics.line_help') }}</p>
    </section>
    <section class="analytics-panel">
        <h3>{{ __('analytics.garment_share') }}</h3>
        <div class="garment-pie" role="img" aria-label="{{ __('analytics.garment_share') }}" style="background: {{ $totalQuantity ? 'conic-gradient(' . implode(', ', $stops) . ')' : '#edf1ec' }}"></div>
        @foreach (array_keys(config('garments.items')) as $index => $garment)
            @php($quantity = $garments->get($garment)?->quantity ?? 0)
            <div class="pie-legend"><span style="background: {{ $colors[$index] }}"></span><span>{{ __('orders.items.' . $garment) }}</span><strong>{{ $quantity }} · {{ round($quantity / max(1, $totalQuantity) * 100, 1) }}%</strong></div>
        @endforeach
    </section>
</div>
