@php($editing = isset($customer))

<form id="customer-form"
      action="{{ $editing ? route('customers.update', $customer) : route('customers.store') }}"
      data-method="{{ $editing ? 'PUT' : 'POST' }}"
      novalidate>
    <h3 class="modal__title">{{ $editing ? __('customers.edit_title') : __('customers.add') }}</h3>

    <div class="field">
        <label class="field__label" for="customer-name">{{ __('customers.name') }}</label>
        <input class="field__input" id="customer-name" name="name" type="text" autocomplete="off"
               value="{{ $customer->name ?? '' }}">
        <p class="field__error" data-error-for="name"></p>
    </div>

    <div class="field">
        <label class="field__label" for="customer-phone">{{ __('customers.phone') }}</label>
        <input class="field__input" id="customer-phone" name="phone" type="tel" inputmode="tel" autocomplete="off"
               value="{{ $customer->phone ?? '' }}">
        <p class="field__error" data-error-for="phone"></p>
    </div>

    <div class="field">
        <label class="field__label" for="customer-note">{{ __('customers.note') }}</label>
        <textarea class="field__input" id="customer-note" name="note" rows="3">{{ $customer->note ?? '' }}</textarea>
        <p class="field__error" data-error-for="note"></p>
    </div>

    <div class="button-row modal__actions">
        <x-button variant="secondary" data-modal-close>{{ __('customers.cancel') }}</x-button>
        <x-button type="submit">{{ __('customers.save') }}</x-button>
    </div>
</form>