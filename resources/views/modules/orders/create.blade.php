@extends('layouts.app')

@php
    $editing = isset($editOrder) && $editOrder;
    $existingItems = $editing ? $editOrder->items->keyBy('garment') : collect();
@endphp

@section('title', $editing ? __('orders.edit_title') : __('orders.title'))

@section('content')
    <section class="order-flow"
             id="order-flow"
             data-currency="{{ __('orders.currency') }}"
             data-customers-url="{{ route('orders.customers') }}"
             data-measure-url="{{ route('orders.measurements') }}"
             data-store-url="{{ $editing ? route('orders.update', $editOrder) : route('orders.store') }}"
             data-save-method="{{ $editing ? 'PUT' : 'POST' }}"
             data-editing="{{ $editing ? '1' : '0' }}"
             data-after-save-url="{{ $editing ? route('orders') : route('new-order') }}"
             data-customer-create-url="{{ route('customers.create') }}"
             data-reset-url="{{ route('new-order') }}"
             @if ($customer) data-customer-id="{{ $customer->id }}" data-customer-name="{{ $customer->name }}" @endif
             @if ($editing) data-initial-advance="{{ $editOrder->advance }}" @endif>

        <header class="page-head">
            <h2 class="page-head__title">{{ $editing ? __('orders.edit_title') : __('orders.title') }}</h2>
        </header>

        <ol class="wizard">
            @foreach (['customer', 'garments', 'measurements', 'delivery'] as $index => $step)
                <li class="wizard__step" data-step-tab="{{ $index + 1 }}">
                    <span class="wizard__number">{{ $index + 1 }}</span>
                    <span class="wizard__label">{{ __('orders.steps.' . $step) }}</span>
                </li>
            @endforeach
        </ol>

        <div class="order-who" id="order-who" hidden>
            <x-icon name="user" />
            <span class="order-who__name" id="order-who-name"></span>
            @unless ($editing)
                <button type="button" class="order-who__change" data-order-change-customer>
                    {{ __('orders.change') }}
                </button>
            @endunless
        </div>

        {{-- Step 1: customer --}}
        <div class="wizard__panel" data-step="1">
            <h3 class="wizard__heading">{{ __('orders.choose_customer') }}</h3>

            <div class="order-customer-bar">
                <label class="search">
                    <x-icon name="magnifying-glass" />
                    <input type="search"
                           id="order-customer-search"
                           class="search__input"
                           placeholder="{{ __('customers.search_placeholder') }}"
                           autocomplete="off">
                </label>

                <x-button variant="secondary" icon="plus-circle" data-order-new-customer>
                    {{ __('orders.new_customer') }}
                </x-button>
            </div>

            <p class="field__error" data-error-for="customer_id"></p>

            <div id="order-customer-list" class="customer-list"></div>
        </div>

        {{-- Step 2: garments --}}
        <div class="wizard__panel" data-step="2" hidden>
            <h3 class="wizard__heading">{{ __('orders.choose_garments') }}</h3>

            <div class="garment-grid">
                @foreach (config('garments.items') as $key => $item)
                    @php($existingItem = $existingItems->get($key))
                    <x-garment-card :garment="$key"
                                    :name="__('orders.items.' . $key)"
                                    :price="$existingItem?->price ?? $item['price']"
                                    :quantity="$existingItem?->quantity ?? 1"
                                    :checked="(bool) $existingItem" />
                @endforeach
            </div>

            <p class="field__error" data-error-for="items"></p>
        </div>

        {{-- Step 3: measurements --}}
        <div class="wizard__panel" data-step="3" hidden>
            <h3 class="wizard__heading">{{ __('orders.measurements_title') }}</h3>

            <div id="order-measurements"></div>
        </div>

        {{-- Step 4: delivery and payment --}}
        <div class="wizard__panel" data-step="4" hidden>
            <div class="field">
                <span class="field__label">{{ __('orders.delivery_date') }}</span>

                <div class="quick-picks">
                    <x-quick-pick data-days="1">{{ __('orders.date_tomorrow') }}</x-quick-pick>
                    <x-quick-pick data-days="3">{{ __('orders.date_3days') }}</x-quick-pick>
                    <x-quick-pick data-days="7">{{ __('orders.date_1week') }}</x-quick-pick>
                    <x-quick-pick data-days="14">{{ __('orders.date_2weeks') }}</x-quick-pick>
                </div>

                <input class="field__input" type="date" id="order-date" name="delivery_date"
                       value="{{ $editing ? $editOrder->delivery_date->format('Y-m-d') : '' }}">
                <p class="field__error" data-error-for="delivery_date"></p>
            </div>

            <div class="field">
                <span class="field__label">{{ __('orders.advance') }}</span>

                @unless ($editing)
                    <div class="quick-picks">
                        <x-quick-pick data-advance="0">{{ __('orders.advance_none') }}</x-quick-pick>
                        <x-quick-pick data-advance="500">500</x-quick-pick>
                        <x-quick-pick data-advance="1000">1000</x-quick-pick>
                        <x-quick-pick data-advance="1500">1500</x-quick-pick>
                    </div>
                @endunless

                <input class="field__input" type="text" inputmode="numeric" id="order-advance" name="advance"
                       autocomplete="off" value="{{ $editing ? $editOrder->advance : 0 }}" {{ $editing ? 'readonly' : '' }}>
                <p class="field__error" data-error-for="advance"></p>
            </div>

            <div class="field">
                <label class="field__label" for="order-note">{{ __('orders.note') }}</label>
                <textarea class="field__input" id="order-note" name="note" rows="2">{{ $editing ? $editOrder->note : '' }}</textarea>
                <p class="field__error" data-error-for="note"></p>
            </div>

            <dl class="order-summary" id="order-summary"></dl>
        </div>

        <div class="wizard__nav button-row">
            <x-button variant="secondary" size="large" data-wizard-back>{{ __('orders.back') }}</x-button>
            <x-button size="large" data-wizard-next>{{ __('orders.next') }}</x-button>
            <x-button size="large" icon="check-circle" data-wizard-save>{{ $editing ? __('orders.update') : __('orders.save') }}</x-button>
        </div>
    </section>
@endsection
