<article class="dashboard-order">
    <div class="dashboard-order__customer">
        <a href="{{ route('customers.show', $order->customer) }}" data-nav><strong>{{ $order->customer->name }}</strong></a>
        <span dir="ltr">{{ $order->receipt_number }}</span>
        <span>{{ $order->items->map(fn ($item) => __('orders.items.' . $item->garment) . ' × ' . $item->quantity)->join(' · ') }}</span>
    </div>
    <div class="dashboard-order__facts">
        <span class="status status--{{ $order->status }}">{{ __('orderlist.status.' . $order->status) }}</span>
        <span><span dir="ltr">{{ $order->delivery_date->format('d-m-Y') }}</span> @if ($order->overdue)<span class="order-card__late">{{ __('orderlist.list.overdue') }}</span>@endif</span>
        <span>{{ __('orderlist.list.balance') }} <strong>{{ number_format($order->balance) }} {{ __('orders.currency') }}</strong></span>
    </div>
    <div class="dashboard-order__actions">
        @if ($order->status === 'ready')
            <x-button data-order-pay data-url="{{ route('orders.pay', [$order, 'mode' => 'deliver']) }}">{{ __('orderlist.list.deliver') }}</x-button>
            @if ($url = $order->whatsappUrl('ready'))
                <a href="{{ $url }}" target="_blank" rel="noopener" class="button button--secondary">{{ __('orderlist.list.tell_ready') }}</a>
            @endif
        @else
            <x-button data-order-advance data-url="{{ route('orders.advance', $order) }}">{{ __('orderlist.next_action.' . $order->status) }}</x-button>
        @endif
        <x-icon-button icon="printer" :label="__('orderlist.list.reprint')" data-receipt-open data-url="{{ route('orders.receipt', $order) }}" />
    </div>
</article>
