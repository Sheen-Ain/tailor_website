<header class="topbar">
    <form class="home-search" action="{{ route('orders') }}" data-home-search>
        <x-icon name="magnifying-glass" />
        <input type="search" name="q" aria-label="{{ __('dashboard.search') }}" placeholder="{{ __('dashboard.search') }}">
    </form>
    <div class="language">
        @foreach (['en' => 'English', 'ur' => 'اردو', 'sd' => 'سنڌي'] as $code => $label)
            <button type="button"
                    class="language__button {{ app()->getLocale() === $code ? 'is-active' : '' }}"
                    data-locale="{{ $code }}">{{ $label }}</button>
        @endforeach
    </div>
    <a class="home-alert" href="{{ route('orders', ['filter' => 'attention']) }}" data-nav aria-label="{{ __('dashboard.attention') }}"><x-icon name="bell" /></a>
</header>
