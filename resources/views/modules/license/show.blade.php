<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="license-page">
    <main class="license-card">
        <h1 class="license-card__title">{{ config('app.name') }}</h1>
        <p>This copy of the software is not activated on this computer.</p>

        <div class="field">
            <label class="field__label" for="license-code">Computer code</label>
            <input class="field__input license-card__code"
                   id="license-code"
                   type="text"
                   value="{{ $code }}"
                   readonly
                   dir="ltr"
                   data-select-on-focus>
        </div>

        <form id="license-form" action="{{ route('license.store') }}" novalidate>
            <div class="field">
                <label class="field__label" for="license-key">License key</label>
                <textarea class="field__input" id="license-key" name="key" rows="4" autocomplete="off"></textarea>
                <p class="field__error" data-error-for="key"></p>
            </div>

            <x-button type="submit" size="large">Activate</x-button>
        </form>

        <p class="license-card__contact">
            To get a license key, send the computer code above to the developer: {{ config('license.contact') }}
        </p>
    </main>
</body>
</html>