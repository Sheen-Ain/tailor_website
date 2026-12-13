@extends('layouts.app')

@section('title', $customer->name)

@section('content')
    <section class="customer-detail">
        <a href="{{ route('customers') }}" class="back-link" data-nav>
            <x-icon name="arrow-left" />
            <span>{{ __('ui.nav.customers') }}</span>
        </a>

        <header class="customer-detail__head">
            <span class="customer-detail__initial" aria-hidden="true">{{ mb_strtoupper(mb_substr($customer->name, 0, 1)) }}</span>

            <div>
                <h2 class="customer-detail__name">{{ $customer->name }}</h2>

                @if ($customer->phone)
                    <p class="customer__phone">
                        <x-icon name="phone" />
                        <span dir="ltr">{{ $customer->phone }}</span>
                    </p>
                @endif
            </div>
        <button type="button" data-url="{{ route('customers.order', $customer) }}"
           class="button button--primary button--large customer-detail__order"
           data-order-create>
            <x-icon name="plus-circle" />
            <span>{{ __('orders.title') }}</span>
        </button>
        </header>

        <dl class="customer-detail__stats">
            <div>
                <span class="customer-detail__stat-icon"><x-icon name="list-bullets" /></span>
                <div><dt>{{ __('customers.orders_count') }}</dt><dd>{{ number_format($customer->orders_count) }}</dd></div>
            </div>
            <div>
                <span class="customer-detail__stat-icon"><x-icon name="calendar-blank" /></span>
                <div><dt>{{ __('customers.last_order') }}</dt><dd>{{ $customer->orders_max_created_at ? \Carbon\Carbon::parse($customer->orders_max_created_at)->format('d-m-Y') : '—' }}</dd></div>
            </div>
            <div>
                <span class="customer-detail__stat-icon"><x-icon name="money" /></span>
                <div><dt>{{ __('customers.total_billed') }}</dt><dd>{{ number_format($customer->orders_sum_total ?? 0) }} {{ __('orders.currency') }}</dd></div>
            </div>
        </dl>

        <div class="customer-detail__measurements-head">
            <h3 class="section-title">{{ __('measurements.title') }}</h3>
            @if ($measurements->isNotEmpty())
                <x-button variant="secondary" icon="printer"
                          data-measurements-preview data-url="{{ route('customers.measurement-slip', $customer) }}">
                    {{ __('measurements.print_slip') }}
                </x-button>
            @endif
        </div>

        <div class="measurement-cards">
            @foreach (config('garments.parts') as $part => $config)
                @php
                    $measurement = $measurements->get($part);
                    $total = count($config['fields']);
                    $done = collect($config['fields'])->filter(function ($field) use ($measurement) {
                        $value = $measurement?->sizes[$field] ?? null;
                        return is_numeric($value) && (float) $value > 0;
                    })->count();
                    $complete = $done === $total;
                @endphp

                <button type="button"
                        class="measurement-card {{ $done === 0 ? 'measurement-card--empty' : '' }}"
                        data-measure-edit
                        data-url="{{ route('measurements.edit', [$customer, $part]) }}">
                    {{-- Reserved for a garment photo; set image in config/garments.php when supplied. --}}
                    <span class="measurement-card__photo" aria-hidden="true">
                        @if (!empty($config['image']))
                            <img src="{{ asset($config['image']) }}" alt="" loading="lazy">
                        @else
                            <span>{{ __('measurements.photo', ['garment' => __('measurements.parts.' . $part)]) }}</span>
                        @endif
                    </span>
                    <span class="measurement-card__badge {{ $done > 0 && !$complete ? 'measurement-card__badge--missing' : '' }}">
                        @if ($complete)
                            <x-icon name="check" /> {{ __('measurements.complete') }}
                        @elseif ($done > 0)
                            {{ trans_choice('measurements.missing', $total - $done, ['count' => $total - $done]) }}
                        @else
                            {{ __('measurements.add') }}
                        @endif
                    </span>
                    <span class="measurement-card__details">
                        <span class="measurement-card__name">{{ __('measurements.parts.' . $part) }}</span>
                        <span class="measurement-card__status">{{ $done > 0 ? __('measurements.saved_count', ['done' => $done, 'total' => $total]) : __('measurements.not_saved') }}</span>
                        <span class="measurement-card__progress" aria-hidden="true"><span style="width: {{ round($done / max(1, $total) * 100) }}%"></span></span>
                    </span>
                </button>
            @endforeach
        </div>

        <h3 class="section-title customer-detail__history-title">{{ __('customers.order_history') }}</h3>

        @if ($orders->isEmpty())
            <p class="customer-detail__history-empty">{{ __('customers.no_orders') }}</p>
        @else
            <div class="customer-detail__history">
                @foreach ($orders as $order)
                    <div class="customer-history-entry">
                    <a class="customer-detail__history-row"
                       href="{{ route('orders.receipt', $order) }}"
                       data-receipt-open
                       data-url="{{ route('orders.receipt', $order) }}">
                        <span class="customer-detail__history-main">
                            <span class="customer-detail__history-icon"><x-icon name="t-shirt" /></span>
                            <strong dir="ltr">{{ $order->receipt_number }}</strong>
                            <span>{{ $order->items->map(fn ($item) => __('orders.items.' . $item->garment) . ' × ' . $item->quantity)->join(' · ') }}</span>
                        </span>
                        <span class="customer-detail__history-meta">
                            <span class="status status--{{ $order->status }}">{{ __('orderlist.status.' . $order->status) }}</span>
                            <span dir="ltr">{{ $order->created_at->format('d-m-Y') }}</span>
                            <strong>{{ number_format($order->total) }} {{ __('orders.currency') }}</strong>
                        </span>
                    </a>
                    <x-button variant="secondary" data-team-open data-url="{{ route('assignments.edit', $order) }}">{{ __('team.assign') }}</x-button>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
@endsection
