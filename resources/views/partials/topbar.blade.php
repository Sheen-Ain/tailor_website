<header class="topbar">
    <div class="language">
        @foreach (['en' => 'English', 'ur' => 'اردو', 'sd' => 'سنڌي'] as $code => $label)
            <button type="button"
                    class="language__button {{ app()->getLocale() === $code ? 'is-active' : '' }}"
                    data-locale="{{ $code }}">{{ $label }}</button>
        @endforeach
    </div>
</header>