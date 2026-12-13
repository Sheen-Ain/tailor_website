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
                <span>{{ $slug === 'karigars' ? __('team.title') : __('ui.nav.' . $slug) }}</span>
            </a>
        @endforeach
    </nav>
    @auth
        @php($masterProfile = \App\Models\Karigar::where('master_slot', 1)->first())
        <form method="POST" action="{{ route('logout') }}" class="sidebar-logout">
            @csrf
            @if ($masterProfile)
                <button type="button" class="sidebar-profile" data-team-open data-url="{{ route('karigars.edit', $masterProfile) }}" aria-label="{{ __('team.edit_profile') }}" title="{{ __('team.edit_profile') }}">
                    <x-staff-avatar :karigar="$masterProfile" />
                    <span>{{ $masterProfile->name }}</span>
                </button>
            @endif
            <button type="submit" class="sidebar__link" aria-label="{{ __('team.logout') }}" title="{{ __('team.logout') }}"><x-icon name="arrow-left" /><span>{{ __('team.logout') }}</span></button>
        </form>
    @endauth
</aside>
