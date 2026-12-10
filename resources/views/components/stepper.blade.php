@props(['name', 'label', 'value' => null, 'start' => 20, 'fractions' => []])
@php
    [$whole, $fraction] = \App\Support\Size::split($value);
@endphp
<div class="field stepper">
    <label class="field__label" for="m-{{ $name }}">{{ $label }}</label>

    <div class="stepper__control">
        <button type="button" class="stepper__button" data-step="-1" aria-label="−">−</button>

        <input class="field__input stepper__input"
               id="m-{{ $name }}"
               name="{{ $name }}"
               type="text"
               inputmode="numeric"
               autocomplete="off"
               value="{{ $whole }}"
               data-start="{{ $start }}">

        <button type="button" class="stepper__button" data-step="1" aria-label="+">+</button>

        <select class="field__input stepper__fraction" name="{{ $name }}_fraction">
            <option value="">—</option>
            @foreach ($fractions as $key => $decimal)
                <option value="{{ $key }}" @selected($fraction === $key)>{{ $key }}</option>
            @endforeach
        </select>
    </div>

    <p class="field__error" data-error-for="{{ $name }}"></p>
</div>