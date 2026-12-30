@extends('layouts.app')

@section('title', 'Panduan gaya')

@section('content')
    <div class="mx-auto max-w-6xl space-y-12 px-4 py-12 sm:px-6">
        <header>
            <h1 class="text-title font-bold">Panduan gaya</h1>
            <p class="mt-2 text-ink-soft">Halaman pemeriksaan design system. Hanya tersedia di lingkungan lokal.</p>
        </header>

        <section aria-labelledby="ui-warna">
            <h2 id="ui-warna" class="text-heading font-bold">Warna</h2>
            <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-6">
                <div class="rounded-xl border-2 border-cream-deep bg-sage p-4 text-xs font-semibold text-ink">sage</div>
                <div class="rounded-xl bg-sage-deep p-4 text-xs font-semibold text-white">sage-deep</div>
                <div class="rounded-xl bg-sage-soft p-4 text-xs font-semibold text-ink">sage-soft</div>
                <div class="rounded-xl bg-accent p-4 text-xs font-semibold text-white">accent</div>
                <div class="rounded-xl border-2 border-cream-deep bg-cream p-4 text-xs font-semibold text-ink">cream</div>
                <div class="rounded-xl bg-ink p-4 text-xs font-semibold text-cream">ink</div>
            </div>

            <h3 class="mt-6 text-sub font-bold">Palet Resmi KOKOROOM</h3>
            <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-5">
                <div class="rounded-xl border-2 border-cream-deep bg-pearl p-4 text-xs font-semibold text-espresso">pearl</div>
                <div class="rounded-xl border-2 border-cream-deep bg-ivory p-4 text-xs font-semibold text-espresso">ivory</div>
                <div class="rounded-xl bg-beige p-4 text-xs font-semibold text-espresso">beige</div>
                <div class="rounded-xl bg-rose p-4 text-xs font-semibold text-espresso">rose</div>
                <div class="rounded-xl bg-lovely p-4 text-xs font-semibold text-espresso">lovely</div>
                <div class="rounded-xl bg-petal p-4 text-xs font-semibold text-espresso">petal</div>
                <div class="rounded-xl bg-divine p-4 text-xs font-semibold text-pearl">divine</div>
                <div class="rounded-xl bg-espresso p-4 text-xs font-semibold text-pearl">espresso</div>
                <div class="rounded-xl bg-taupe p-4 text-xs font-semibold text-espresso">taupe</div>
                <div class="rounded-xl bg-kokoroom-sage p-4 text-xs font-semibold text-espresso">kokoroom-sage</div>
            </div>
        </section>

        <section aria-labelledby="ui-tipografi">
            <h2 id="ui-tipografi" class="text-heading font-bold">Tipografi</h2>
            <div class="mt-4 space-y-3">
                <p class="font-display text-display font-bold">Display 64</p>
                <p class="font-display text-title font-bold">Title 44</p>
                <p class="font-display text-heading font-bold">Heading 32</p>
                <p class="font-display text-sub font-bold">Sub 22</p>
                <p>Teks isi memakai Figtree 16px dengan jarak baris sekitar 1,6 agar nyaman dibaca.</p>
            </div>
        </section>

        <section aria-labelledby="ui-tombol">
            <h2 id="ui-tombol" class="text-heading font-bold">Tombol</h2>
            <div class="mt-4 flex flex-wrap gap-3">
                <x-button variant="primary">Primer</x-button>
                <x-button variant="secondary">Sekunder</x-button>
                <x-button variant="dark">Gelap</x-button>
                <x-button variant="ghost">Ghost</x-button>
                <x-button variant="danger">Bahaya</x-button>
                <x-button variant="primary" size="sm">Kecil</x-button>
                <button type="button" class="btn btn-primary" disabled>Nonaktif</button>
            </div>
        </section>

        <section aria-labelledby="ui-status">
            <h2 id="ui-status" class="text-heading font-bold">Lencana status</h2>
            <div class="mt-4 flex flex-wrap gap-3">
                @foreach (\App\Enums\ReservationStatus::cases() as $status)
                    <x-status-badge :status="$status" />
                @endforeach

                @foreach (\App\Enums\PaymentStatus::cases() as $status)
                    <x-status-badge :status="$status" />
                @endforeach
            </div>
        </section>

        <section aria-labelledby="ui-notif">
            <h2 id="ui-notif" class="text-heading font-bold">Notifikasi</h2>
            <div class="mt-4 space-y-3">
                <x-alert type="success">Reservasi berhasil diajukan.</x-alert>
                <x-alert type="error">Slot baru saja dipesan orang lain. Silakan pilih jam lain.</x-alert>
                <x-alert type="info">Pembayaranmu sedang menunggu verifikasi admin.</x-alert>
            </div>
        </section>

        <section aria-labelledby="ui-kartu">
            <h2 id="ui-kartu" class="text-heading font-bold">Kartu</h2>
            <div class="mt-4 grid gap-6 md:grid-cols-2">
                <x-card>
                    <h3 class="text-sub font-bold">Kartu biasa</h3>
                    <p class="mt-2 text-sm text-ink-soft">Permukaan krem dengan sudut membulat besar.</p>
                </x-card>

                <x-card :featured="true">
                    <h3 class="text-sub font-bold">Kartu unggulan</h3>
                    <p class="mt-2 text-sm text-ink-soft">Garis tepi aksen dan satu bayangan kecil berwarna aksen.</p>
                </x-card>
            </div>
        </section>

        <section aria-labelledby="ui-form">
            <h2 id="ui-form" class="text-heading font-bold">Form</h2>
            <div class="mt-4 grid max-w-md gap-4">
                <x-field name="contoh_normal" label="Kolom biasa" bag="ui" hint="Teks bantuan di bawah kolom." />
                <x-field name="contoh_sandi" label="Kolom kata sandi" type="password" bag="ui" />
            </div>
        </section>

        <section aria-labelledby="ui-foto">
            <h2 id="ui-foto" class="text-heading font-bold">Foto dan placeholder</h2>
            <p class="mt-1 text-sm text-ink-soft">Kiri: tanpa foto. Tengah: alamat foto rusak, placeholder tetap terlihat. Kanan: nada lain.</p>
            <div class="mt-4 grid max-w-2xl grid-cols-3 gap-4">
                <x-photo class="rounded-card border-2 border-ink" tone="sage" />
                <x-photo class="rounded-card border-2 border-ink" tone="blush" src="/images/tidak-ada.webp" alt="Contoh foto yang gagal dimuat" />
                <x-photo class="rounded-card border-2 border-ink" tone="sand" />
            </div>
        </section>
    </div>
@endsection
