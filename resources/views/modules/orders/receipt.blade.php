<article class="receipt">
    <header class="receipt__head">
        <h3 class="receipt__shop">{{ __('ui.app_name') }}</h3>
        <p>{{ __('ui.tagline') }}</p>
        <p>{{ __('receipt.address') }}</p>
        <p dir="ltr">{{ config('shop.phone') }}</p>
    </header>

    <dl class="receipt__block">
        <div class="receipt__row">
            <dt>{{ __('receipt.number') }}</dt>
            <dd dir="ltr">{{ $order->receipt_number }}</dd>
        </div>
        <div class="receipt__row">
            <dt>{{ __('receipt.date') }}</dt>
            <dd dir="ltr">{{ $order->created_at->format('d-m-Y') }}</dd>
        </div>
        <div class="receipt__row">
            <dt>{{ __('receipt.customer') }}</dt>
            <dd>{{ $order->customer->name }}</dd>
        </div>
        @if ($order->customer->phone)
            <div class="receipt__row">
                <dt>{{ __('receipt.phone') }}</dt>
                <dd dir="ltr">{{ $order->customer->phone }}</dd>
            </div>
        @endif
    </dl>

    <dl class="receipt__block">
        @foreach ($order->items as $item)
            <div class="receipt__row">
                <dt>{{ __('orders.items.' . $item->garment) }} × {{ $item->quantity }}</dt>
                <dd>{{ number_format($item->quantity * $item->price) }} {{ __('orders.currency') }}</dd>
            </div>
        @endforeach
    </dl>

    <dl class="receipt__block">
        <div class="receipt__row receipt__row--strong">
            <dt>{{ __('receipt.total') }}</dt>
            <dd>{{ number_format($order->total) }} {{ __('orders.currency') }}</dd>
        </div>
        <div class="receipt__row">
            <dt>{{ __('receipt.advance') }}</dt>
            <dd>{{ number_format($order->advance) }} {{ __('orders.currency') }}</dd>
        </div>
        @if ($order->paid_later > 0)
            <div class="receipt__row">
                <dt>{{ __('receipt.paid_later') }}</dt>
                <dd>{{ number_format($order->paid_later) }} {{ __('orders.currency') }}</dd>
            </div>
        @endif
        <div class="receipt__row receipt__row--balance">
            <dt>{{ __('receipt.balance') }}</dt>
            <dd>{{ number_format($order->balance) }} {{ __('orders.currency') }}</dd>
        </div>
    </dl>

    <dl class="receipt__block">
        <div class="receipt__row receipt__row--strong">
            <dt>{{ __('receipt.delivery') }}</dt>
            <dd dir="ltr">{{ $order->delivery_date->format('d-m-Y') }}</dd>
        </div>

        @if ($order->note)
            <div class="receipt__row">
                <dt>{{ __('receipt.note') }}</dt>
                <dd>{{ $order->note }}</dd>
            </div>
        @endif
    </dl>

    <footer class="receipt__foot">{{ __('receipt.thanks') }}</footer>
</article>

<div class="receipt-actions button-row modal__actions">
    <x-button variant="secondary" data-modal-close>{{ __('receipt.close') }}</x-button>

    @if ($whatsapp)
        <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="button button--secondary">
            <x-icon name="whatsapp-logo" />
            <span>{{ __('receipt.whatsapp') }}</span>
        </a>
    @endif

    <x-button icon="printer" data-receipt-print>{{ __('receipt.print') }}</x-button>
</div>