<aside class="sidebar">
    <a href="{{ route('home') }}" class="sidebar__brand" data-nav>
        <span class="sidebar__name">{{ __('ui.app_name') }}</span>
        <span class="sidebar__tagline">{{ __('ui.tagline') }}</span>
    </a>

    <nav class="sidebar__nav">
        @foreach ($nav as [$slug, $icon])
            <a href="{{ route($slug) }}" class="sidebar__link" data-nav>
                <x-icon :name="$icon" />
                <span>{{ __('ui.nav.' . $slug) }}</span>
            </a>
        @endforeach
    </nav>
</aside>