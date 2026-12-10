<form id="payment-form"
      action="{{ route($mode === 'deliver' ? 'orders.deliver' : 'orders.collect', $order) }}"
      novalidate>
    <h3 class="modal__title">
        {{ $mode === 'deliver' ? __('orderlist.pay.deliver_title') : __('orderlist.pay.collect_title') }}
    </h3>
    <p class="modal__hint">{{ $order->customer->name }} · <span dir="ltr">{{ $order->receipt_number }}</span></p>

    <dl class="order-summary payment-summary">
        <div class="order-summary__row">
            <dt>{{ __('orderlist.pay.total') }}</dt>
            <dd>{{ number_format($order->total) }} {{ __('orders.currency') }}</dd>
        </div>
        <div class="order-summary__row">
            <dt>{{ __('orderlist.pay.paid') }}</dt>
            <dd>{{ number_format($order->advance + $order->paid_later) }} {{ __('orders.currency') }}</dd>
        </div>
        <div class="order-summary__row order-summary__total order-summary__balance">
            <dt>{{ __('orderlist.pay.balance') }}</dt>
            <dd>{{ number_format($order->balance) }} {{ __('orders.currency') }}</dd>
        </div>
    </dl>

    <div class="field">
        <span class="field__label">{{ __('orderlist.pay.received') }}</span>

        <div class="quick-picks">
            @if ($order->balance > 0)
                <x-quick-pick data-received="{{ $order->balance }}">
                    {{ __('orderlist.pay.full', ['amount' => number_format($order->balance)]) }}
                </x-quick-pick>
            @endif

            @if ($mode === 'deliver')
                <x-quick-pick data-received="0">{{ __('orderlist.pay.nothing') }}</x-quick-pick>
            @endif
        </div>

        <input class="field__input"
               type="text"
               inputmode="numeric"
               id="payment-received"
               name="received"
               autocomplete="off"
               value="{{ $mode === 'deliver' ? max(0, $order->balance) : '' }}">
        <p class="field__error" data-error-for="received"></p>
    </div>

    <div class="button-row modal__actions">
        <x-button variant="secondary" data-modal-close>{{ __('orderlist.pay.cancel') }}</x-button>
        <x-button type="submit" icon="check-circle">
            {{ $mode === 'deliver' ? __('orderlist.pay.confirm_deliver') : __('orderlist.pay.confirm_collect') }}
        </x-button>
    </div>
</form>