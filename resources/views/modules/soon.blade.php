@extends('layouts.app')

@section('title', __('ui.nav.' . $page))

@section('content')
    <section class="home">
        <h2 class="home__title">{{ __('ui.nav.' . $page) }}</h2>
        <p>{{ __('ui.soon') }}</p>
    </section>
@endsection