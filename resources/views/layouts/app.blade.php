<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Self Photo Studio') | {{ $brandName ?? config('app.name') }}</title>

    <script>document.documentElement.classList.add('js');</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col">
    <a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-full focus:bg-ink focus:px-4 focus:py-2 focus:text-cream">Lewati ke konten</a>

    <header data-shrink-header class="sticky top-0 z-40 border-b-2 border-ink bg-cream/95 backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
            <x-logo />

            <nav class="hidden items-center gap-1 md:flex" aria-label="Navigasi utama">
                @include('layouts.partials.public-nav')
            </nav>

            <button
                type="button"
                class="btn btn-secondary btn-sm md:hidden"
                data-toggle-target="#nav-panel"
                aria-expanded="false"
                aria-controls="nav-panel"
            >Menu</button>
        </div>

        <div id="nav-panel" class="hidden border-t-2 border-cream-deep md:hidden">
            <nav class="flex flex-col gap-1 px-4 py-4" aria-label="Navigasi seluler">
                @include('layouts.partials.public-nav')
            </nav>
        </div>
    </header>

    <main id="konten" class="flex-1">
        <x-flash class="mx-auto w-full max-w-6xl px-4 pt-4 sm:px-6" />

        @yield('content')
    </main>

    <footer class="mt-16 border-t-2 border-ink bg-sage-deep text-cream">
        <div class="mx-auto grid max-w-6xl gap-8 px-4 py-12 sm:px-6 md:grid-cols-2">
            <div>
                <p class="font-display text-2xl font-bold">{{ $brandName ?? config('app.name') }}</p>
                <p class="mt-2 max-w-sm text-sm text-cream/80">{{ $brandTagline ?? 'Atur pose sendiri. Foto sendiri. Pesan sesi di studio atau minta kami membawa perlengkapan ke rumahmu.' }}</p>
            </div>

            <div class="text-sm text-cream/80 md:text-right">
                <p class="font-semibold text-cream">Layanan</p>
                <p class="mt-2">Sesi di Studio</p>
                <p>On-Demand ke Rumah</p>
            </div>
        </div>

        <div class="border-t border-cream/20 py-4 text-center text-xs text-cream/70">
            &copy; {{ date('Y') }} {{ $brandName ?? config('app.name') }}. Layanan self photo, bukan jasa fotografer.
        </div>
    </footer>
</body>
</html>
