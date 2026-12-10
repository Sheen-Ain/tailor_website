@forelse ($customers as $customer)
    <button type="button"
            class="customer customer--pick"
            data-pick-customer
            data-id="{{ $customer->id }}"
            data-name="{{ $customer->name }}">
        <span class="customer__avatar"><x-icon name="user" /></span>

        <span class="customer__info">
            <span class="customer__name">{{ $customer->name }}</span>

            @if ($customer->phone)
                <span class="customer__phone">
                    <x-icon name="phone" />
                    <span dir="ltr">{{ $customer->phone }}</span>
                </span>
            @endif
        </span>
    </button>
@empty
    <p class="customer-list__empty">{{ __('orders.no_customer') }}</p>
@endforelse