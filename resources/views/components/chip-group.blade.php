@props(['name', 'label', 'options', 'selected' => null])
<fieldset class="chips">
    <legend class="field__label">{{ $label }}</legend>

    <div class="chips__list">
        @foreach ($options as $value => $text)
            <label class="chip">
                <input type="radio" name="{{ $name }}" value="{{ $value }}" @checked($selected === $value)>
                <span class="chip__text">{{ $text }}</span>
            </label>
        @endforeach
    </div>

    <p class="field__error" data-error-for="{{ $name }}"></p>
</fieldset>