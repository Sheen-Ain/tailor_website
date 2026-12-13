@extends('layouts.app')
@section('title', __('team.title'))
@section('content')
<section>
    <header class="page-head"><h2 class="page-head__title">{{ __('team.title') }}</h2><x-button icon="plus-circle" data-team-open data-url="{{ route('karigars.create') }}">{{ __('team.add') }}</x-button></header>
    <form id="team-filters" class="team-filters" action="{{ route('karigars') }}" method="GET">
        <label class="search"><x-icon name="magnifying-glass" /><input class="search__input" type="search" name="q" maxlength="100" value="{{ $term }}" placeholder="{{ __('team.search') }}" aria-label="{{ __('team.search') }}"></label>
        <label><span class="field__label">{{ __('team.status') }}</span><select class="field__input" name="status">
            @foreach (['all', 'active', 'inactive'] as $value)<option value="{{ $value }}" @selected($status === $value)>{{ __('team.'.$value) }}</option>@endforeach
        </select></label>
        <label><span class="field__label">{{ __('team.workload') }}</span><select class="field__input" name="work">
            @foreach (['all', 'assigned', 'available'] as $value)<option value="{{ $value }}" @selected($work === $value)>{{ __('team.'.$value) }}</option>@endforeach
        </select></label>
        <x-button variant="secondary" data-team-reset>{{ __('team.reset') }}</x-button>
    </form>
    <div id="team-results" aria-live="polite">@include('modules.karigars._table')</div>
</section>
@endsection
