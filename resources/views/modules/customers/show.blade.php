@extends('layouts.app')

@section('title', $customer->name)

@section('content')
    <section class="customer-detail">
        <a href="{{ route('customers') }}" class="back-link" data-nav>
            <x-icon name="arrow-left" />
            <span>{{ __('ui.nav.customers') }}</span>
        </a>

        <header class="customer-detail__head">
            <span class="customer__avatar"><x-icon name="user" /></span>

            <div>
                <h2 class="customer-detail__name">{{ $customer->name }}</h2>

                @if ($customer->phone)
                    <p class="customer__phone">
                        <x-icon name="phone" />
                        <span dir="ltr">{{ $customer->phone }}</span>
                    </p>
                @endif
            </div>
        </header>

        <button type="button" data-url="{{ route('customers.order', $customer) }}"
           class="button button--primary button--large customer-detail__order"
           data-order-create>
            <x-icon name="plus-circle" />
            <span>{{ __('orders.title') }}</span>
        </button>

        <div class="customer-detail__measurements-head">
            <h3 class="section-title">{{ __('measurements.title') }}</h3>
            @if ($measurements->isNotEmpty())
                <x-button variant="secondary" icon="printer"
                          data-measurements-preview data-url="{{ route('customers.measurement-slip', $customer) }}">
                    {{ __('measurements.print_slip') }}
                </x-button>
            @endif
        </div>

        <div class="part-grid">
            @foreach (config('garments.parts') as $part => $config)
                @php($measurement = $measurements->get($part))

                <button type="button"
                        class="part-card {{ $measurement ? 'part-card--done' : '' }}"
                        data-measure-edit
                        data-url="{{ route('measurements.edit', [$customer, $part]) }}">
                    <span class="part-card__name">{{ __('measurements.parts.' . $part) }}</span>
                    <span class="part-card__status">
                        @if ($measurement)
                            {{ __('measurements.saved_count', ['done' => count($measurement->sizes ?? []), 'total' => count($config['fields'])]) }}
                        @else
                            {{ __('measurements.not_saved') }}
                        @endif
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
                    <a class="customer-detail__history-row"
                       href="{{ route('orders.receipt', $order) }}"
                       data-receipt-open
                       data-url="{{ route('orders.receipt', $order) }}">
                        <span class="customer-detail__history-main">
                            <strong dir="ltr">{{ $order->receipt_number }}</strong>
                            <span>{{ $order->items->map(fn ($item) => __('orders.items.' . $item->garment) . ' × ' . $item->quantity)->join(' · ') }}</span>
                        </span>
                        <span class="customer-detail__history-meta">
                            <span class="status status--{{ $order->status }}">{{ __('orderlist.status.' . $order->status) }}</span>
                            <span dir="ltr">{{ $order->created_at->format('d-m-Y') }}</span>
                            <strong>{{ number_format($order->total) }} {{ __('orders.currency') }}</strong>
                        </span>
                    </a>
                @endforeach
            </div>
        @endif
    </section>
@endsection
