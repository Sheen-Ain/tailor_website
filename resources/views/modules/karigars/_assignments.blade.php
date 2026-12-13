<h2 class="modal__title">{{ __('team.assign') }} · {{ $order->receipt_number }}</h2>
<p>{{ $order->customer->name }}</p>
<form data-team-form action="{{ route('assignments.update', $order) }}" data-method="PUT">
    @foreach ($order->items as $item)
        @foreach ($item->assignments as $assignment)
            <div class="field">
                <label class="field__label" for="assignment-{{ $assignment->id }}">{{ __('orders.items.'.$item->garment) }} · {{ __('team.dress') }} {{ $assignment->piece }}</label>
                <select class="field__input" id="assignment-{{ $assignment->id }}" name="assignments[{{ $assignment->id }}]" @disabled($order->status === 'delivered')>
                    <option value="">{{ __('team.unassigned') }}</option>
                    @if ($assignment->karigar && !$assignment->karigar->active)<option value="{{ $assignment->karigar_id }}" selected>{{ $assignment->karigar->name }} ({{ __('team.inactive') }})</option>@endif
                    @foreach ($karigars as $karigar)<option value="{{ $karigar->id }}" @selected($assignment->karigar_id === $karigar->id)>{{ $karigar->name }}{{ $karigar->master_slot ? ' ('.__('team.master').')' : '' }}</option>@endforeach
                </select>
            </div>
        @endforeach
    @endforeach
    <p class="field__error" data-error-for="assignments"></p>
    <div class="button-row modal__actions"><x-button variant="secondary" data-modal-close>{{ __('customers.cancel') }}</x-button>@if ($order->status !== 'delivered')<x-button type="submit">{{ __('customers.save') }}</x-button>@endif</div>
</form>
