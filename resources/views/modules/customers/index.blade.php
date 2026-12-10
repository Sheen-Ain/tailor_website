@extends('layouts.app')

@section('title', __('ui.nav.customers'))

@section('content')
    <section class="customers">
        <header class="page-head">
            <h2 class="page-head__title">{{ __('ui.nav.customers') }}</h2>
            <x-button size="large" icon="plus-circle" data-customer-add data-url="{{ route('customers.create') }}">
                {{ __('customers.add') }}
            </x-button>
        </header>

        <label class="search">
            <x-icon name="magnifying-glass" />
            <input type="search"
                   id="customer-search"
                   class="search__input"
                   placeholder="{{ __('customers.search_placeholder') }}"
                   autocomplete="off"
                   data-search-url="{{ route('customers.search') }}">
        </label>

        <div id="customer-list" class="customer-list">
            @include('modules.customers._rows')
        </div>
    </section>
@endsection