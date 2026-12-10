@props(['name'])
@php
    $path = resource_path("icons/{$name}.svg");
    $svg = file_exists($path) ? file_get_contents($path) : '';
    $svg = preg_replace('/<svg /', '<svg class="icon" aria-hidden="true" ', $svg, 1);
@endphp
{!! $svg !!}