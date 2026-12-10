<section class="analytics">
    <header class="dashboard-head">
        <div><h3>{{ __('analytics.performance') }}</h3><span dir="ltr">{{ $start->format('d-m-Y') }} – {{ $end->format('d-m-Y') }}</span></div>
        <nav class="tabs" aria-label="{{ __('analytics.period') }}">
            @foreach ([7, 30, 90] as $range)
                <a href="{{ route('home', ['days' => $range]) }}" data-nav class="tabs__link {{ $days === $range ? 'is-active' : '' }}">{{ __('analytics.days', ['count' => $range]) }}</a>
            @endforeach
        </nav>
    </header>
    <p class="analytics-note">{{ __('analytics.scope') }}</p>
    <div class="analytics-stats">
        @foreach (['orders' => $totals->orders, 'value' => $totals->value, 'paid' => $totals->paid, 'balance' => $totals->balance, 'delivered' => $delivered, 'customers' => $customers, 'new_customers' => $newCustomers] as $key => $value)
            <div><span>{{ __('analytics.' . $key) }}</span><strong>{{ number_format($value) }} @if (in_array($key, ['value', 'paid', 'balance']))<small>{{ __('orders.currency') }}</small>@endif</strong></div>
        @endforeach
    </div>
    @include('modules.home._charts')
    <section class="analytics-panel">
        <header class="dashboard-head"><h3>{{ __('analytics.trend') }}</h3><span>{{ __('analytics.orders') }}</span></header>
        @php($maximum = max(1, max(array_column($trend, 'count'))))
        <div class="analytics-chart" aria-label="{{ __('analytics.trend') }}">
            @foreach ($trend as $point)
                <a href="{{ route('orders', ['tab' => 'all', 'q' => $point['date']]) }}" data-nav class="analytics-column" aria-label="{{ $point['date'] }} · {{ __('analytics.orders') }} {{ $point['count'] }} · {{ number_format($point['value']) }} {{ __('orders.currency') }}" title="{{ $point['date'] }} · {{ $point['count'] }} · {{ number_format($point['value']) }} {{ __('orders.currency') }}">
                    <span class="analytics-column__count">{{ $point['count'] }}</span>
                    <span class="analytics-column__bar" style="height: {{ $point['count'] / $maximum * 150 }}px"></span>
                    <span>{{ $point['label'] }}</span>
                </a>
            @endforeach
        </div>
        <details><summary>{{ __('analytics.table') }}</summary>
            <div class="analytics-table"><table><thead><tr><th>{{ __('receipt.date') }}</th><th>{{ __('analytics.orders') }}</th><th>{{ __('analytics.value') }}</th></tr></thead><tbody>
                @foreach ($trend as $point)<tr><td dir="ltr">{{ $point['date'] }}</td><td>{{ $point['count'] }}</td><td>{{ number_format($point['value']) }} {{ __('orders.currency') }}</td></tr>@endforeach
            </tbody></table></div>
        </details>
    </section>
    <div class="analytics-breakdowns">
        <section class="analytics-panel"><h3>{{ __('analytics.status') }}</h3>
            @foreach (['received', 'cut', 'stitching', 'ready', 'delivered'] as $status)
                @php($count = (int) $statuses->get($status, 0))
                <div class="analytics-bar-label"><span>{{ __('orderlist.status.' . $status) }}</span><strong>{{ $count }}</strong></div>
                <div class="analytics-track"><span style="width: {{ $count / max(1, $totals->orders) * 100 }}%"></span></div>
            @endforeach
        </section>
        <section class="analytics-panel"><h3>{{ __('analytics.garments') }}</h3>
            @foreach (config('garments.items') as $garment => $config)
                @php($row = $garments->get($garment))
                <div class="analytics-bar-label"><span>{{ __('orders.items.' . $garment) }}</span><strong>{{ $row->quantity ?? 0 }}</strong></div>
                <div class="analytics-track analytics-track--gold"><span style="width: {{ ($row->quantity ?? 0) / max(1, $garments->sum('quantity')) * 100 }}%"></span></div>
                <p class="analytics-note">{{ number_format($row->value ?? 0) }} {{ __('orders.currency') }}</p>
            @endforeach
        </section>
        <section class="analytics-panel"><h3>{{ __('analytics.payment') }}</h3>
            @php($percent = min(100, max(0, $totals->paid / max(1, $totals->value) * 100)))
            <div class="analytics-ring" style="--paid: {{ $percent }}%"><strong>{{ round($percent) }}%</strong></div>
            <p>{{ __('analytics.paid') }} <strong>{{ number_format($totals->paid) }} {{ __('orders.currency') }}</strong></p>
            <p>{{ __('analytics.balance') }} <strong>{{ number_format($totals->balance) }} {{ __('orders.currency') }}</strong></p>
        </section>
    </div>
</section>
