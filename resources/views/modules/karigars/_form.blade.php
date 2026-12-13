<h2 class="modal__title">{{ $karigar->exists ? __('team.edit') : __('team.add') }}</h2>
<form data-team-form action="{{ $karigar->exists ? route('karigars.update', $karigar) : route('karigars.store') }}" data-method="{{ $karigar->exists ? 'PUT' : 'POST' }}">
    <div class="field staff-photo-field">
        @if ($karigar->exists)<x-staff-avatar :karigar="$karigar" class="staff-avatar--large" />@endif
        <img class="staff-photo-preview" data-photo-preview hidden alt="{{ __('team.photo') }}">
        <label class="field__label" for="staff-photo">{{ __('team.photo') }}</label>
        <input class="field__input" type="file" id="staff-photo" name="photo" accept="image/jpeg,image/png,image/webp" data-staff-photo>
        <p>{{ __('team.photo_hint') }}</p>
        <p class="field__error" data-error-for="photo"></p>
        @if ($karigar->exists && $karigar->photo()->exists())
            <label><input type="checkbox" name="remove_photo" value="1"> {{ __('team.remove_photo') }}</label>
        @endif
    </div>
    @foreach (['name', 'phone', 'specialty', 'address', 'note'] as $field)
        <div class="field">
            <label class="field__label" for="karigar-{{ $field }}">{{ __('team.'.$field) }}</label>
            <input class="field__input" id="karigar-{{ $field }}" name="{{ $field }}" value="{{ $karigar->$field }}" {{ $field === 'name' ? 'required' : '' }}>
            <p class="field__error" data-error-for="{{ $field }}"></p>
        </div>
    @endforeach
    <div class="field">
        <label class="field__label" for="karigar-active">{{ __('team.status') }}</label>
        <select class="field__input" id="karigar-active" name="active">
            <option value="1" @selected($karigar->active)>{{ __('team.active') }}</option>
            @unless ($karigar->master_slot)<option value="0" @selected(!$karigar->active)>{{ __('team.inactive') }}</option>@endunless
        </select>
        <p class="field__error" data-error-for="active"></p>
    </div>
    <p>{{ __('team.inactive_hint') }}</p>
    <div class="button-row modal__actions"><x-button variant="secondary" data-modal-close>{{ __('customers.cancel') }}</x-button><x-button type="submit">{{ __('customers.save') }}</x-button></div>
</form>
