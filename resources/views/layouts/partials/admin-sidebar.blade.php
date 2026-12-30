<p class="px-3 pb-2 text-xs font-bold uppercase tracking-widest text-ink-soft">Panel Admin</p>

<div class="flex flex-col gap-1">
    <x-nav-link variant="side" route="admin.dashboard">Dashboard</x-nav-link>
    <x-nav-link variant="side" route="admin.reservations.index" pattern="admin.reservations.*">Reservasi</x-nav-link>
    <x-nav-link variant="side" route="admin.packages.index" pattern="admin.packages.*">Layanan &amp; paket</x-nav-link>
    <x-nav-link variant="side" route="admin.schedules.index" pattern="admin.schedules.*">Jadwal</x-nav-link>
    <x-nav-link variant="side" route="admin.galleries.index" pattern="admin.galleries.*">Galeri</x-nav-link>
    <x-nav-link variant="side" route="admin.testimonials.index" pattern="admin.testimonials.*">Testimoni</x-nav-link>
    <x-nav-link variant="side" route="admin.reports.index" pattern="admin.reports.*">Laporan</x-nav-link>
    <x-nav-link variant="side" route="admin.settings.edit" pattern="admin.settings.*">Pengaturan</x-nav-link>
</div>
