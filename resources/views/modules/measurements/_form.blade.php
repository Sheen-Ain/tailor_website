<form id="measurement-form"
      action="{{ route('measurements.update', [$customer, $part]) }}"
      data-method="PUT"
      novalidate>
    <h3 class="modal__title">{{ __('measurements.parts.' . $part) }} · {{ $customer->name }}</h3>
    <p class="modal__hint">{{ __('measurements.unit_hint') }}</p>

    <div class="measure-grid">
        @foreach ($config['fields'] as $field)
            <x-stepper :name="$field"
                       :label="__('measurements.fields.' . $field)"
                       :value="data_get($measurement, 'sizes.' . $field)"
                       :start="config('garments.starts.' . $field, 20)"
                       :fractions="config('garments.fractions')" />
        @endforeach
    </div>

    @foreach ($config['options'] as $option => $choices)
        @php
            $texts = collect($choices)
                ->mapWithKeys(fn ($choice) => [$choice => __("measurements.options.{$option}.values.{$choice}")])
                ->all();
        @endphp

        <x-chip-group :name="$option"
                      :label="__('measurements.options.' . $option . '.label')"
                      :options="$texts"
                      :selected="data_get($measurement, 'options.' . $option)" />
    @endforeach

    <div class="field">
        <label class="field__label" for="m-note">{{ __('measurements.note') }}</label>
        <textarea class="field__input" id="m-note" name="note" rows="2">{{ $measurement->note ?? '' }}</textarea>
        <p class="field__error" data-error-for="note"></p>
    </div>

    <div class="button-row modal__actions">
        <x-button variant="secondary" data-modal-close>{{ __('measurements.cancel') }}</x-button>
        <x-button type="submit">{{ __('measurements.save') }}</x-button>
    </div>
</form>