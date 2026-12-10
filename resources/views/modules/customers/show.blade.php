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

        <a href="{{ route('new-order', ['customer' => $customer->id]) }}"
           class="button button--primary button--large customer-detail__order"
           data-nav>
            <x-icon name="plus-circle" />
            <span>{{ __('orders.title') }}</span>
        </a>

        <h3 class="section-title">{{ __('measurements.title') }}</h3>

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
    </section>
@endsection