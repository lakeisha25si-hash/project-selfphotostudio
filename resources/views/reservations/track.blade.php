@extends('layouts.app')

@section('title', 'Lacak Reservasi')

@section('content')
    <div class="mx-auto max-w-2xl px-4 py-12 sm:px-6 md:py-20">
        <header class="text-center">
            <p class="text-xs font-bold uppercase tracking-widest text-sage-deep">Cek Status Pemesanan</p>
            <h1 class="mt-2 text-4xl font-bold text-ink sm:text-title">Lacak Reservasi</h1>
            <p class="mx-auto mt-3 max-w-lg text-ink-soft">
                Masukkan kode booking dan email atau nomor WhatsApp yang Anda gunakan saat memesan untuk melihat status sesi dan pembayaran.
            </p>
        </header>

        <x-card class="mt-8 bg-paper">
            @if ($errors->any())
                <x-alert type="error" :dismissible="false" class="mb-6">
                    <p class="font-bold">Data pelacakan belum valid:</p>
                    <ul class="mt-1.5 list-disc space-y-1 pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-alert>
            @endif

            <form
                method="POST"
                action="{{ route('reservations.track.lookup') }}"
                data-loading
                class="space-y-5"
            >
                @csrf

                <div class="field">
                    <label for="track-code" class="field-label">Kode Booking</label>
                    <input
                        id="track-code"
                        type="text"
                        name="code"
                        value="{{ old('code') }}"
                        placeholder="Contoh: BK-123456"
                        autocomplete="off"
                        class="field-input font-mono uppercase tracking-wider @error('code') field-input-error @enderror"
                        required
                    >
                    @error('code')
                        <p class="field-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="track-contact" class="field-label">Email atau Nomor WhatsApp</label>
                    <input
                        id="track-contact"
                        type="text"
                        name="contact"
                        value="{{ old('contact') }}"
                        placeholder="Contoh: nama@email.com atau 08xxxxxxxxxx"
                        autocomplete="email"
                        class="field-input @error('contact') field-input-error @enderror"
                        required
                    >
                    <p class="field-hint">
                        Gunakan kontak yang sama persis saat Anda mengisi formulir reservasi.
                    </p>
                    @error('contact')
                        <p class="field-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-1">
                    <x-button
                        type="submit"
                        variant="primary"
                        class="w-full"
                        data-loading-text="Mencari reservasi..."
                    >
                        Lacak reservasi
                    </x-button>
                </div>
            </form>

            <div class="mt-6 rounded-xl border border-cream-deep bg-cream p-4 text-xs text-ink-soft">
                <p class="font-semibold text-ink">Catatan privasi</p>
                <p class="mt-1">
                    Kode booking dan kontak (email atau nomor WhatsApp) diverifikasi secara bersamaan agar detail reservasi dan data pelanggan tetap aman dari akses pihak lain.
                </p>
            </div>

            <div class="mt-6 flex flex-wrap items-center justify-center gap-4 border-t border-cream-deep pt-5 text-sm">
                <a
                    href="{{ route('reservations.create') }}"
                    class="font-bold text-accent-deep underline decoration-2 underline-offset-4 hover:text-ink"
                >
                    Pesan sesi baru
                </a>
                <span class="text-cream-deep" aria-hidden="true">|</span>
                <a
                    href="{{ route('login') }}"
                    class="font-bold text-sage-deep underline decoration-2 underline-offset-4 hover:text-ink"
                >
                    Masuk ke akun
                </a>
            </div>
        </x-card>
    </div>
@endsection
