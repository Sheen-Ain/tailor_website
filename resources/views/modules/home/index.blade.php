@extends('layouts.app')

@section('title', __('ui.nav.home'))

@section('content')
    <section class="home">
        <header class="dashboard-head">
            <div><time>{{ today()->locale(app()->getLocale())->translatedFormat('l, j F Y') }}</time><h2>{{ __('analytics.title') }}</h2></div>
            <div class="button-row">
                <a class="button button--primary" href="{{ route('new-order') }}" data-nav><x-icon name="plus-circle" />{{ __('ui.nav.new-order') }}</a>
                <a class="button button--secondary" href="{{ route('customers') }}" data-nav><x-icon name="users" />{{ __('dashboard.find_customer') }}</a>
            </div>
        </header>
        <div class="dashboard-totals">
            @foreach ([['today', $dueToday, route('orders', ['filter' => 'today'])], ['late', $late, route('orders', ['filter' => 'late'])], ['ready', $readyCount, route('ready')], ['owed', $owed, route('owes')]] as [$label, $value, $url])
                <a class="dashboard-total" href="{{ $url }}" data-nav>
                    <span class="dashboard-total__icon dashboard-total__icon--{{ $label }}"><x-icon :name="['today' => 'calendar-blank', 'late' => 'clock', 'ready' => 'shopping-bag', 'owed' => 'money'][$label]" /></span>
                    <div><span>{{ __('dashboard.' . $label) }}</span>
                    <strong>{{ number_format($value) }}@if ($label === 'owed') <small>{{ __('orders.currency') }}</small>@endif</strong></div>
                </a>
            @endforeach
        </div>
        @include('modules.home._analytics', $report)
        <div class="dashboard-panels">
        @foreach ([['work', $work, route('orders', ['filter' => 'attention'])], ['collection', $readyOrders, route('ready')]] as [$section, $rows, $url])
            <section class="dashboard-section">
                <header class="dashboard-head">
                    <h3>{{ __('dashboard.' . $section) }}</h3>
                    <a href="{{ $url }}" class="button button--secondary" data-nav>{{ __('dashboard.view_all') }}<x-icon name="arrow-right" /></a>
                </header>
                <div class="dashboard-list">
                    @forelse ($rows as $order)
                        @include('modules.home._order')
                    @empty
                        <div class="dashboard-empty">
                            <span class="dashboard-empty__icon"><x-icon :name="$section === 'work' ? 'calendar-blank' : 'shopping-bag'" /></span>
                            <h4>{{ __('dashboard.clear_' . $section) }}</h4>
                            <p>{{ __('dashboard.empty_' . $section) }}</p>
                            @if ($section === 'work')
                                <a href="{{ route('new-order') }}" class="button button--primary" data-nav><x-icon name="plus-circle" />{{ __('dashboard.add_order') }}</a>
                            @endif
                        </div>
                    @endforelse
                </div>
            </section>
        @endforeach
        </div>
    </section>
@endsection
