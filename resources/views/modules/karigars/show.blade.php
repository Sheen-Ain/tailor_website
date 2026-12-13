<section class="team-detail">
    <x-staff-avatar :karigar="$karigar" class="staff-avatar--large" />
    <header class="page-head"><h2 class="modal__title">{{ $karigar->name }}</h2><div class="button-row"><x-button variant="secondary" data-team-open data-url="{{ route('karigars.edit', $karigar) }}">{{ __('customers.edit') }}</x-button><x-button variant="secondary" data-modal-close>{{ __('team.close') }}</x-button></div></header>
    <span class="team-status {{ $karigar->active ? 'team-status--active' : '' }}">{{ $karigar->active ? __('team.active') : __('team.inactive') }}{{ $karigar->master_slot ? ' · '.__('team.master') : '' }}</span>
    <dl class="order-summary">
        @foreach (['phone', 'specialty', 'address', 'note'] as $field)
            @if ($karigar->$field)<div class="order-summary__row"><dt>{{ __('team.'.$field) }}</dt><dd>{{ $karigar->$field }}</dd></div>@endif
        @endforeach
    </dl>
    <h3 class="section-title team-work-title">{{ __('team.open_dresses') }} ({{ $assignments->count() }})</h3>
    <div class="customer-list">
        @forelse ($assignments as $assignment)
            @php($order = $assignment->item->order)
            <article class="order-card">
                <strong>{{ $order->receipt_number }} · {{ $order->customer->name }}</strong>
                <span>{{ __('orders.items.'.$assignment->item->garment) }} · {{ __('team.dress') }} {{ $assignment->piece }}</span>
                <span>{{ __('orders.delivery_date') }}: {{ $order->delivery_date->format('d-m-Y') }} · {{ __('orderlist.status.'.$order->status) }}</span>
                <div class="button-row"><a class="button button--secondary" data-nav href="{{ route('customers.show', $order->customer) }}">{{ __('team.customer') }}</a><x-button variant="secondary" data-team-open data-url="{{ route('assignments.edit', $order) }}">{{ __('team.assign') }}</x-button></div>
            </article>
        @empty
            <p>{{ __('team.no_work') }}</p>
        @endforelse
    </div>
</section>
