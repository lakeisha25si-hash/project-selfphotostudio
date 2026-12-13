@props([
    'route',
    'pattern' => null,
    'variant' => 'top',
])

@php
    $exists = \Illuminate\Support\Facades\Route::has($route);
    $active = $exists && request()->routeIs($pattern ?? $route);
    $base = $variant === 'side' ? 'side-link' : 'nav-link';
@endphp

@if ($exists)
    <a
        href="{{ route($route) }}"
        {{ $attributes->class([$base, $base.'-active' => $active]) }}
        @if ($active) aria-current="page" @endif
    >{{ $slot }}</a>
@else
    <span {{ $attributes->class([$base, $base.'-disabled']) }} aria-disabled="true" title="Segera hadir">{{ $slot }}</span>
@endif
