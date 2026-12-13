@php
    $summary = $order->items
        ->map(fn ($item) => __('orders.items.' . $item->garment) . ' × ' . $item->quantity)
        ->join(' · ');
@endphp

<article class="order-card order-card--{{ $order->status }}">
    <header class="order-card__head">
        <span class="order-card__number" dir="ltr">{{ $order->receipt_number }}</span>
        <span class="status status--{{ $order->status }}">{{ __('orderlist.status.' . $order->status) }}</span>
    </header>

    <h3 class="order-card__customer">{{ $order->customer->name }}</h3>
    <p class="order-card__items">{{ $summary }}</p>

    <dl class="order-card__facts">
        <div>
            <dt>{{ __('orderlist.list.ordered') }}</dt>
            <dd dir="ltr">{{ $order->created_at->format('d-m-Y') }}</dd>
        </div>
        @if ($order->delivered_at)
            <div>
                <dt>{{ __('orderlist.list.delivered_on') }}</dt>
                <dd dir="ltr">{{ $order->delivered_at->format('d-m-Y') }}</dd>
            </div>
        @endif
        <div class="{{ $order->overdue ? 'is-overdue' : '' }}">
            <dt>{{ __('orderlist.list.due') }}</dt>
            <dd>
                <span dir="ltr">{{ $order->delivery_date->format('d-m-Y') }}</span>
                @if ($order->overdue)
                    <span class="order-card__late">{{ __('orderlist.list.overdue') }}</span>
                @endif
            </dd>
        </div>
        <div>
            <dt>{{ __('orderlist.list.balance') }}</dt>
            <dd>{{ number_format($order->balance) }} {{ __('orders.currency') }}</dd>
        </div>
    </dl>

    <div class="order-card__actions">
        <x-button variant="secondary" data-team-open data-url="{{ route('assignments.edit', $order) }}">{{ __('team.assign') }}</x-button>
        @if ($mode === 'owes')
            <x-button icon="coins"
                      data-order-pay
                      data-url="{{ route('orders.pay', [$order, 'mode' => 'collect']) }}">
                {{ __('orderlist.list.collect') }}
            </x-button>

            @if ($url = $order->whatsappUrl('owes'))
                <a href="{{ $url }}" target="_blank" rel="noopener" class="button button--secondary">
                    <x-icon name="whatsapp-logo" />
                    <span>{{ __('orderlist.list.remind') }}</span>
                </a>
            @endif
        @elseif ($order->status === 'ready')
            <x-button icon="check-circle"
                      data-order-pay
                      data-url="{{ route('orders.pay', [$order, 'mode' => 'deliver']) }}">
                {{ __('orderlist.list.deliver') }}
            </x-button>

            @if ($url = $order->whatsappUrl('ready'))
                <a href="{{ $url }}" target="_blank" rel="noopener" class="button button--secondary">
                    <x-icon name="whatsapp-logo" />
                    <span>{{ __('orderlist.list.tell_ready') }}</span>
                </a>
            @endif
        @elseif ($order->status !== 'delivered')
            <x-button data-order-advance data-url="{{ route('orders.advance', $order) }}">
                {{ __('orderlist.next_action.' . $order->status) }}
            </x-button>

            <x-button variant="secondary"
                      data-order-pay
                      data-url="{{ route('orders.pay', [$order, 'mode' => 'deliver']) }}">
                {{ __('orderlist.list.deliver') }}
            </x-button>
        @endif

        <div class="order-card__tools">
            @if ($order->status !== 'delivered')
                <x-icon-button icon="pencil-simple"
                               :label="__('orderlist.list.edit')"
                               href="{{ route('orders.edit', $order) }}"
                               data-nav />
            @endif

            @if (in_array($order->status, ['cut', 'stitching', 'ready'], true))
                <x-icon-button icon="arrow-counter-clockwise"
                               :label="__('orderlist.list.back_step')"
                               data-order-revert
                               data-url="{{ route('orders.revert', $order) }}" />
            @endif

            <x-icon-button icon="printer"
                           :label="__('orderlist.list.reprint')"
                           data-receipt-open
                           data-url="{{ route('orders.receipt', $order) }}" />

            @if ($order->status !== 'delivered')
                <x-icon-button icon="trash"
                               variant="danger"
                               :label="__('orderlist.list.delete')"
                               data-order-delete
                               data-url="{{ route('orders.destroy', $order) }}"
                               data-confirm="{{ __('orderlist.list.confirm_delete', ['number' => $order->receipt_number, 'name' => $order->customer->name]) }}" />
            @endif
        </div>
    </div>
</article>
