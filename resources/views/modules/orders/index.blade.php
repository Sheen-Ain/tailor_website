@extends('layouts.app')

@section('title', __('ui.nav.' . $mode))

@section('content')
    <section class="orders">
        <header class="page-head">
            <h2 class="page-head__title">{{ __('ui.nav.' . $mode) }}</h2>

            @if ($mode === 'owes' && $owedTotal > 0)
                <p class="orders__owed">
                    {{ __('orderlist.list.owed_total') }}:
                    <strong>{{ number_format($owedTotal) }} {{ __('orders.currency') }}</strong>
                </p>
            @endif
        </header>

        @if ($mode === 'orders')
            <nav class="tabs">
                <a href="{{ route('orders', ['tab' => 'all']) }}" class="tabs__link {{ $tab === 'all' ? 'is-active' : '' }}" data-nav>{{ __('analytics.all_orders') }}</a>
                <a href="{{ route('orders') }}"
                   class="tabs__link {{ $tab === 'active' ? 'is-active' : '' }}"
                   data-nav>{{ __('orderlist.tabs.active') }}</a>
                <a href="{{ route('orders', ['tab' => 'delivered']) }}"
                   class="tabs__link {{ $tab === 'delivered' ? 'is-active' : '' }}"
                   data-nav>{{ __('orderlist.tabs.delivered') }}</a>
            </nav>
        @endif

            @if ($mode === 'orders' && $tab === 'active')
                <nav class="tabs" aria-label="{{ __('dashboard.filters') }}">
                    @foreach (['all', 'today', 'late', 'attention'] as $value)
                        <a href="{{ route('orders', ['filter' => $value, 'q' => $term]) }}" data-nav data-order-filter
                           class="tabs__link {{ $filter === $value ? 'is-active' : '' }}">{{ __('dashboard.' . $value) }}</a>
                    @endforeach
                </nav>
            @endif
        <label class="search">
            <x-icon name="magnifying-glass" />
            <input type="search"
                   id="order-search"
                   class="search__input"
                   placeholder="{{ __('orderlist.search_placeholder') }}"
                   autocomplete="off"
                   value="{{ $term }}"
                   data-search-url="{{ route($mode) }}"
                   data-tab="{{ $tab }}"
                   data-filter="{{ $filter }}">
        </label>

        <div id="order-list" class="order-list">
            @include('modules.orders._list')
        </div>
    </section>
@endsection
