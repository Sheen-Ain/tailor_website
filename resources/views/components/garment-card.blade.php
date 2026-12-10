@props(['garment', 'name', 'price' => null, 'quantity' => 1, 'checked' => false])
<div class="garment-card" data-garment="{{ $garment }}" data-name="{{ $name }}">
    <label class="garment-card__pick">
        <input type="checkbox" class="garment-card__check" value="{{ $garment }}" @checked($checked)>
        <span class="garment-card__box"></span>
        <span class="garment-card__name">{{ $name }}</span>
    </label>

    <div class="garment-card__detail">
        <div>
            <span class="field__label">{{ __('orders.quantity') }}</span>

            <div class="qty">
                <button type="button" class="qty__button" data-qty="-1" aria-label="−">−</button>
                <input class="field__input qty__input" type="text" inputmode="numeric" autocomplete="off"
                       data-field="quantity" value="{{ $quantity }}">
                <button type="button" class="qty__button" data-qty="1" aria-label="+">+</button>
            </div>
        </div>

        <div>
            <label class="field__label" for="price-{{ $garment }}">{{ __('orders.price_each') }}</label>
            <input class="field__input" id="price-{{ $garment }}" type="text" inputmode="numeric" autocomplete="off"
                   data-field="price" value="{{ $price ?? '' }}">
        </div>
    </div>
</div>
