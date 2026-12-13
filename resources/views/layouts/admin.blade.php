<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Dashboard') | Panel Admin {{ config('app.name') }}</title>

    <script>document.documentElement.classList.add('js');</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
    <a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-full focus:bg-ink focus:px-4 focus:py-2 focus:text-cream">Lewati ke konten</a>

    <div class="flex min-h-screen flex-col lg:flex-row">
        <aside class="border-b-2 border-ink bg-paper lg:min-h-screen lg:w-64 lg:shrink-0 lg:border-b-0 lg:border-r-2">
            <div class="flex items-center justify-between px-4 py-4 lg:px-6 lg:py-6">
                <x-logo />

                <button
                    type="button"
                    class="btn btn-secondary btn-sm lg:hidden"
                    data-toggle-target="#admin-menu"
                    aria-expanded="false"
                    aria-controls="admin-menu"
                >Menu</button>
            </div>

            <nav id="admin-menu" class="hidden px-3 pb-4 lg:block" aria-label="Menu admin">
                <p class="px-3 pb-2 text-xs font-bold uppercase tracking-widest text-ink-soft">Panel Admin</p>

                <div class="flex flex-col gap-1">
                    <x-nav-link variant="side" route="admin.dashboard">Dashboard</x-nav-link>
                    <x-nav-link variant="side" route="admin.reservations.index" pattern="admin.reservations.*">Reservasi</x-nav-link>
                    <x-nav-link variant="side" route="admin.packages.index" pattern="admin.packages.*">Layanan &amp; paket</x-nav-link>
                    <x-nav-link variant="side" route="admin.schedules.index" pattern="admin.schedules.*">Jadwal</x-nav-link>
                    <x-nav-link variant="side" route="admin.galleries.index" pattern="admin.galleries.*">Galeri</x-nav-link>
                    <x-nav-link variant="side" route="admin.testimonials.index" pattern="admin.testimonials.*">Testimoni</x-nav-link>
                    <x-nav-link variant="side" route="admin.reports.index" pattern="admin.reports.*">Laporan</x-nav-link>
                </div>
            </nav>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="flex items-center justify-between gap-4 border-b-2 border-cream-deep px-4 py-4 sm:px-8">
                <h1 class="font-display text-2xl font-bold">@yield('heading', 'Dashboard')</h1>

                <div class="flex items-center gap-2">
                    <span class="hidden text-xs font-semibold text-ink-soft sm:inline">{{ auth()->user()?->name }}</span>

                    <x-button variant="ghost" size="sm" :href="route('home')">Lihat situs</x-button>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-button type="submit" variant="secondary" size="sm">Keluar</x-button>
                    </form>
                </div>
            </header>

            <main id="konten" class="flex-1 px-4 py-6 sm:px-8">
                <x-flash class="mb-6" />

                @yield('content')
            </main>

            <footer class="border-t-2 border-cream-deep px-4 py-4 text-xs text-ink-soft sm:px-8">
                {{ config('app.name') }} Self Photo Studio &middot; Panel admin
            </footer>
        </div>
    </div>
</body>
</html>
