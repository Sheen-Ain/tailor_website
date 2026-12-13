<div class="team-table-panel">
    <div class="team-table-scroll" tabindex="0" role="region" aria-label="{{ __('team.title') }}">
        <table class="team-table">
            <thead><tr>
                @foreach (['name', 'phone', 'specialty', 'status', 'open_dresses', 'actions'] as $label)<th scope="col">{{ __('team.'.$label) }}</th>@endforeach
            </tr></thead>
            <tbody>
                @forelse ($karigars as $karigar)
                    <tr>
                        <td><div class="team-person"><x-staff-avatar :karigar="$karigar" /><div><strong>{{ $karigar->name }}</strong>@if ($karigar->master_slot)<small>{{ __('team.master') }}</small>@endif</div></div></td>
                        <td><span dir="ltr">{{ $karigar->phone ?: '—' }}</span></td>
                        <td>{{ $karigar->specialty ?: '—' }}</td>
                        <td><span class="team-status {{ $karigar->active ? 'team-status--active' : '' }}">{{ $karigar->active ? __('team.active') : __('team.inactive') }}</span></td>
                        <td><span class="team-count">{{ $karigar->open_dresses_count }}</span></td>
                        <td><div class="button-row"><x-button variant="secondary" data-team-open data-url="{{ route('karigars.show', $karigar) }}">{{ __('team.view') }}</x-button><x-icon-button icon="pencil-simple" :label="__('customers.edit')" data-team-open data-url="{{ route('karigars.edit', $karigar) }}" /></div></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="team-empty">{{ __('team.no_results') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <footer class="team-table-footer">
        <span>{{ __('team.results', ['from' => $karigars->firstItem() ?? 0, 'to' => $karigars->lastItem() ?? 0, 'total' => $karigars->total()]) }}</span>
        <div class="button-row">
            @if ($karigars->previousPageUrl())<a class="button button--secondary" href="{{ $karigars->previousPageUrl() }}" data-team-page>{{ __('team.previous') }}</a>@endif
            @if ($karigars->hasMorePages())<a class="button button--secondary" href="{{ $karigars->nextPageUrl() }}" data-team-page>{{ __('team.next_page') }}</a>@endif
        </div>
    </footer>
</div>
