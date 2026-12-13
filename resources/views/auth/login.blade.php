<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ in_array(app()->getLocale(), ['ur', 'sd']) ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('team.login') }} · {{ __('ui.app_name') }}</title>
    @vite('resources/css/app.css')
</head>
<body class="license-page">
<main class="license-card">
    <h1 class="license-card__title">{{ __('ui.app_name') }}</h1>
    <h2 class="section-title">{{ $setup ? __('team.setup') : __('team.login') }}</h2>
    <p>{{ __('team.master_only') }}</p>
    @if ($errors->any())
        <div class="field__error" role="alert">{{ $errors->first() }}</div>
    @endif
    <form method="POST" action="{{ $setup ? route('master.setup') : route('login') }}">
        @csrf
        @if ($setup)
            <div class="field"><label class="field__label" for="name">{{ __('team.name') }}</label><input class="field__input" id="name" name="name" value="{{ old('name') }}" required maxlength="100" autocomplete="name"></div>
        @endif
        <div class="field"><label class="field__label" for="email">{{ __('team.email') }}</label><input class="field__input" type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="username" dir="ltr"></div>
        <div class="field"><label class="field__label" for="password">{{ __('team.password') }}</label><input class="field__input" type="password" id="password" name="password" required {{ $setup ? 'minlength=10' : '' }} maxlength="128" autocomplete="{{ $setup ? 'new-password' : 'current-password' }}"></div>
        @if ($setup)
            <p>{{ __('team.password_hint') }}</p>
            <div class="field"><label class="field__label" for="password_confirmation">{{ __('team.confirm_password') }}</label><input class="field__input" type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password"></div>
        @endif
        <button class="button button--primary" type="submit">{{ $setup ? __('team.setup') : __('team.login') }}</button>
    </form>
</main>
</body>
</html>
