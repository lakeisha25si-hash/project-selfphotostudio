<x-nav-link route="home">Beranda</x-nav-link>
<x-nav-link route="services.index">Layanan</x-nav-link>
<x-nav-link route="gallery.index">Galeri</x-nav-link>
<x-nav-link route="reservations.track" pattern="reservations.track*">Lacak</x-nav-link>

@auth
    @if (auth()->user()->isAdmin())
        <x-nav-link route="admin.dashboard" pattern="admin.*">Panel Admin</x-nav-link>
    @else
        <x-nav-link route="reservations.create">Pesan</x-nav-link>
        <x-nav-link route="reservations.index">Riwayat</x-nav-link>
    @endif

    <form method="POST" action="{{ route('logout') }}" class="contents">
        @csrf
        <button type="submit" class="nav-link">Keluar</button>
    </form>
@else
    <x-button variant="dark" size="sm" :href="route('login')" class="mt-2 md:mt-0">Masuk</x-button>
@endauth
