@extends('layouts.app')
@section('title', __('ui.nav.settings'))
@section('content')
<section>
    <header class="page-head"><h2 class="page-head__title">{{ __('ui.nav.settings') }}</h2></header>
    <h3 class="section-title">{{ __('settings.backup') }}</h3>
    <p>{{ __('settings.help') }}</p>
    <a class="button button--primary" href="{{ route('settings.backup') }}" download>{{ __('settings.download') }}</a>
    <form id="restore-form" class="settings-restore" action="{{ route('settings.restore') }}" data-confirm="{{ __('settings.confirm') }}">
        <h3 class="section-title">{{ __('settings.restore') }}</h3>
        <p>{{ __('settings.restore_help') }}</p>
        <div class="field">
            <label class="field__label" for="backup-file">{{ __('settings.file') }}</label>
            <input id="backup-file" class="field__input" name="backup" type="file" accept=".sqlite,.db" required>
            <p class="field__error" data-error-for="backup"></p>
        </div>
        <x-button type="submit" variant="secondary">{{ __('settings.restore') }}</x-button>
        <p id="restore-result" role="status"></p>
    </form>
</section>
@endsection
