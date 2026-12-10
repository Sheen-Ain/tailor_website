@php
    $locale = app()->getLocale();
    $dir = in_array($locale, ['ur', 'sd'], true) ? 'rtl' : 'ltr';
    $jsLang = require lang_path("{$locale}/js.php");
    $nav = [
        ['home', 'house'],
        ['new-order', 'plus-circle'],
        ['customers', 'users'],
        ['orders', 'package'],
        ['ready', 'check-circle'],
        ['owes', 'coins'],
        ['settings', 'gear'],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $dir }}" data-app="{{ __('ui.app_name') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('ui.nav.home')) · {{ __('ui.app_name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div class="shell">
        @include('partials.sidebar', ['nav' => $nav])

        <div class="shell__main">
            @include('partials.topbar')

            <main id="content" data-error="{{ __('ui.load_error') }}">
                @yield('content')
            </main>
        </div>
    </div>

    <div id="toasts" class="toasts" aria-live="polite"></div>

    <script type="application/json" id="js-lang">@json($jsLang)</script>

    <div id="loader" class="loader" popover="manual" aria-hidden="true">
        <div class="loader__spinner"></div>
    </div>

    <dialog id="modal" class="modal">
        <div id="modal-body" class="modal__body"></div>
    </dialog>
</body>
</html>