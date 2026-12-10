<aside class="sidebar">
    <a href="{{ route('home') }}" class="sidebar__brand" data-nav>
        <span class="sidebar__monogram" aria-hidden="true">G</span>
        <span>
        <span class="sidebar__name">{{ __('ui.app_name') }}</span>
        <span class="sidebar__tagline">{{ __('ui.tagline') }}</span>
        </span>
    </a>

    <nav class="sidebar__nav">
        @foreach ($nav as [$slug, $icon])
            <a href="{{ route($slug) }}" class="sidebar__link" data-nav>
                <x-icon :name="$icon" />
                <span>{{ __('ui.nav.' . $slug) }}</span>
            </a>
        @endforeach
    </nav>
    <div class="sidebar__owner"><span class="sidebar__avatar" aria-hidden="true">GS</span><div><strong>{{ __('dashboard.owner') }}</strong><span>{{ __('dashboard.counter') }}</span></div></div>
</aside>
