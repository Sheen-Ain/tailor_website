@forelse ($customers as $customer)
    <article class="customer">
        <a href="{{ route('customers.show', $customer) }}" class="customer__main" data-nav>
            <span class="customer__avatar"><x-icon name="user" /></span>

            <div class="customer__info">
                <h3 class="customer__name">{{ $customer->name }}</h3>

                @if ($customer->phone)
                    <p class="customer__phone">
                        <x-icon name="phone" />
                        <span dir="ltr">{{ $customer->phone }}</span>
                    </p>
                @endif
            </div>
        </a>

        <div class="customer__actions">
            <x-icon-button icon="pencil-simple"
                           :label="__('customers.edit')"
                           data-customer-edit
                           data-url="{{ route('customers.edit', $customer) }}" />

            <x-icon-button icon="trash"
                           variant="danger"
                           :label="__('customers.delete')"
                           data-customer-delete
                           data-url="{{ route('customers.destroy', $customer) }}"
                           data-confirm="{{ __('customers.confirm_delete', ['name' => $customer->name]) }}" />
        </div>
    </article>
@empty
    <p class="customer-list__empty">
        {{ $term !== '' ? __('customers.no_results') : __('customers.empty') }}
    </p>
@endforelse