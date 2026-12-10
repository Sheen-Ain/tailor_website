@forelse ($orders as $order)
    @include('modules.orders._card', ['order' => $order, 'mode' => $mode])
@empty
    <p class="customer-list__empty">
        {{ $term !== '' ? __('orderlist.no_results') : __('orderlist.empty.' . ($mode === 'orders' && $tab === 'delivered' ? 'delivered' : $mode)) }}
    </p>
@endforelse