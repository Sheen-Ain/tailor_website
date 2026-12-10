@extends('layouts.app')

@section('title', __('ui.nav.home'))

@section('content')
    <section class="home">
        <h2 class="home__title">{{ __('ui.welcome') }}</h2>

        <div class="home__tiles">
            <x-action-tile :href="route('new-order')" icon="plus-circle">{{ __('ui.nav.new-order') }}</x-action-tile>
            <x-action-tile :href="route('customers')" icon="users">{{ __('ui.nav.customers') }}</x-action-tile>
            <x-action-tile :href="route('orders')" icon="package">{{ __('ui.nav.orders') }}</x-action-tile>
            <x-action-tile :href="route('ready')" icon="check-circle">{{ __('ui.nav.ready') }}</x-action-tile>
            <x-action-tile :href="route('owes')" icon="coins">{{ __('ui.nav.owes') }}</x-action-tile>
        </div>
    </section>
@endsection