@extends('layouts.app')

@section('title', 'Beranda')

@section('content')
    <section class="mx-auto grid max-w-6xl items-center gap-10 px-4 py-16 sm:px-6 md:grid-cols-2 md:py-24">
        <div class="reveal">
            <p class="text-xs font-bold uppercase tracking-widest text-sage-deep">Self photo studio</p>

            <h1 class="mt-4 text-4xl font-bold sm:text-title">
                Atur pose sendiri. Foto sendiri. Tanpa antre balasan admin.
            </h1>

            <p class="mt-4 max-w-md text-ink-soft">
                Pilih paket, lihat jam yang masih kosong, lalu pesan sesi di studio atau minta kami membawa perlengkapan ke rumahmu.
            </p>

            <div class="mt-8 flex flex-wrap gap-3">
                @auth
                    <x-button :href="route('home')" variant="primary">Beranda lengkap segera hadir</x-button>
                @else
                    <x-button :href="route('register')" variant="primary">Buat akun</x-button>
                    <x-button :href="route('login')" variant="secondary">Masuk</x-button>
                @endauth
            </div>

            <p class="mt-6 text-xs text-ink-soft">Halaman ini sementara. Beranda lengkap dibuat di Tahap 3.</p>
        </div>

        <div class="reveal grid grid-cols-2 gap-4">
            <x-photo class="rounded-card border-2 border-ink" tone="sage" ratio="4 / 5" />
            <x-photo class="mt-8 rounded-card border-2 border-ink" tone="blush" ratio="4 / 5" />
        </div>
    </section>
@endsection
