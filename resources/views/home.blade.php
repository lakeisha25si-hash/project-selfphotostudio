@extends('layouts.app')

@section('title', 'Beranda')

@php
    use App\Enums\ServiceType;
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Facades\Storage;

    $services = $services ?? collect();
    $featuredPackages = $featuredPackages ?? collect();
    $galleries = $galleries ?? collect();
    $testimonials = $testimonials ?? collect();
    $transportZones = $transportZones ?? [];

    $resolveSlotUrl = static function (string $slotKey): ?string {
        $slot = config('assets.slots.'.$slotKey);

        if (is_array($slot)) {
            return $slot['url'] ?? $slot['src'] ?? $slot['path'] ?? null;
        }

        return is_string($slot) && $slot !== '' ? $slot : null;
    };

    $resolveSlotAlt = static function (string $slotKey, string $fallback): string {
        $slot = config('assets.slots.'.$slotKey);

        if (is_array($slot) && ! empty($slot['alt'])) {
            return (string) $slot['alt'];
        }

        return $fallback;
    };

    $resolveMedia = static function (?string $path, ?string $fallbackSlot = null) use ($resolveSlotUrl): ?string {
        if (filled($path)) {
            if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
                return $path;
            }

            return Storage::disk('public')->url($path);
        }

        return $fallbackSlot ? $resolveSlotUrl($fallbackSlot) : null;
    };

    $bookingUrl = Route::has('reservations.create')
        ? route('reservations.create')
        : route('services.index');

    $studioReelUrl = $resolveSlotUrl('studio_reel');
    $studioReelPoster = is_array(config('assets.slots.studio_reel'))
        ? (config('assets.slots.studio_reel.poster') ?? $resolveSlotUrl('hero_primary'))
        : $resolveSlotUrl('hero_primary');
@endphp

@section('content')
    {{-- 1. Hero Full-Bleed Video Motion Persiapan Studio --}}
    @php
        $heroVideoUrl = $resolveSlotUrl('hero_video');
        $heroPosterUrl = $resolveSlotUrl('hero_primary');
        $heroPosterAlt = $resolveSlotAlt('hero_primary', 'Ruang self photo studio dengan dua softbox dan kursi berlatar bersih');
    @endphp
    <section class="relative isolate flex min-h-[76vh] items-center overflow-hidden border-b-2 border-ink bg-ink sm:min-h-[82vh]">
        <div class="hero-video-wrap" aria-hidden="true">
            <!-- IMAGE SLOT: hero_primary | Posisi: Hero poster & fallback reduced-motion | Rasio: 16:9 | Sumber: config('assets.slots.hero_primary') -->
            <!-- VIDEO SLOT: hero_video | Posisi: Hero video motion latar utama | Rasio: 16:9 | Sumber: config('assets.slots.hero_video') -->
            @if ($heroPosterUrl)
                <img
                    src="{{ $heroPosterUrl }}"
                    alt="{{ $heroPosterAlt }}"
                    class="hero-video-fallback"
                    loading="eager"
                    decoding="async"
                >
            @endif
            @if ($heroVideoUrl)
                <video
                    id="hero-motion-video"
                    data-hero-video
                    class="hero-video-el"
                    autoplay
                    muted
                    loop
                    playsinline
                    preload="metadata"
                    @if ($heroPosterUrl) poster="{{ $heroPosterUrl }}" @endif
                >
                    <source src="{{ $heroVideoUrl }}" type="video/mp4">
                </video>
            @endif
        </div>

        <div class="pointer-events-none absolute inset-0 bg-gradient-to-r from-ink/85 via-ink/60 to-ink/35" aria-hidden="true"></div>
        <div class="pointer-events-none absolute inset-x-0 bottom-0 h-32 bg-gradient-to-t from-ink/65 to-transparent" aria-hidden="true"></div>

        @if ($heroVideoUrl)
            <button
                type="button"
                data-hero-video-toggle="hero-motion-video"
                aria-pressed="false"
                aria-label="Jeda video latar"
                class="absolute bottom-4 right-4 z-20 inline-flex items-center gap-1.5 rounded-full border border-cream/40 bg-ink/70 px-3.5 py-1.5 text-xs font-semibold text-cream backdrop-blur-sm transition hover:bg-ink/90 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cream"
            >
                Jeda video
            </button>
        @endif

        <div class="relative z-10 mx-auto w-full max-w-6xl px-4 py-16 sm:px-6 md:py-24">
            <div class="reveal max-w-2xl">
                <p class="inline-flex items-center gap-2 rounded-full border border-cream/30 bg-petal/90 px-3.5 py-1 text-xs font-bold uppercase tracking-widest text-ink">
                    Self photo studio &bull; Tanpa fotografer
                </p>

                <h1 class="mt-5 text-4xl font-bold text-cream drop-shadow-sm sm:text-title lg:text-display">
                    Atur pose sendiri. Foto sendiri. Tanpa antre balasan admin.
                </h1>

                <p class="mt-5 max-w-xl text-base text-cream/90 sm:text-lg">
                    {{ $brandName ?? config('app.name') }} adalah layanan self photo murni &mdash; bukan jasa fotografer. Pegang remote shutter di ruang studio privat atau minta tim kami memasang peralatan lengkap langsung di rumahmu.
                </p>

                <div class="mt-8 flex flex-wrap items-center gap-3">
                    <x-button :href="$bookingUrl" variant="primary">Pesan sesi</x-button>
                    <x-button :href="route('services.index')" variant="secondary" class="border-cream text-cream hover:bg-cream hover:text-ink">Lihat layanan</x-button>
                </div>

                <div class="mt-10 flex flex-wrap gap-8 border-t border-cream/25 pt-6 text-sm text-cream/85">
                    <div>
                        <p class="font-display text-xl font-bold text-cream">100% Privat</p>
                        <p>Ruang tertutup, kendali tombol di tanganmu.</p>
                    </div>
                    <div>
                        <p class="font-display text-xl font-bold text-cream">2 Mode Sesi</p>
                        <p>Studio Session &amp; On-Demand ke rumah.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. Ticker keunggulan --}}
    <section class="border-y-2 border-ink bg-sage-deep py-4 text-cream" aria-label="Keunggulan layanan {{ $brandName ?? config('app.name') }}">
        <div class="ticker-wrap">
            <div class="ticker-track font-display text-base font-bold tracking-tight sm:text-lg">
                @php
                    $highlights = [
                        'Tanpa fotografer',
                        'Remote shutter bebas pose',
                        'Studio & On-Demand ke rumah',
                        'Hasil cepat & privat',
                    ];
                @endphp

                <div class="flex shrink-0 items-center gap-8 pr-8">
                    @foreach ($highlights as $item)
                        <span class="inline-flex items-center gap-4 whitespace-nowrap">
                            <span>{{ $item }}</span>
                            <span class="inline-block h-2 w-2 rounded-full bg-lovely" aria-hidden="true"></span>
                        </span>
                    @endforeach
                </div>

                <div class="ticker-clone flex shrink-0 items-center gap-8 pr-8" aria-hidden="true">
                    @foreach ($highlights as $item)
                        <span class="inline-flex items-center gap-4 whitespace-nowrap">
                            <span>{{ $item }}</span>
                            <span class="inline-block h-2 w-2 rounded-full bg-lovely"></span>
                        </span>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- 3. Kartu dua layanan --}}
    <section class="mx-auto max-w-6xl px-4 py-16 sm:px-6 md:py-20" aria-labelledby="heading-layanan">
        <div class="reveal flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-sage-deep">Pilihan Layanan</p>
                <h2 id="heading-layanan" class="mt-2 text-heading font-bold text-ink sm:text-title">
                    Datang ke studio atau kami antar peralatannya
                </h2>
            </div>

            <x-button :href="route('services.index')" variant="secondary" size="sm">Semua layanan</x-button>
        </div>

        @if ($services->isEmpty())
            <x-card class="mt-8 text-center">
                <p class="font-display text-sub font-bold text-ink">Layanan belum tersedia saat ini</p>
                <p class="mt-2 text-sm text-ink-soft">Silakan periksa kembali beberapa saat lagi untuk melihat daftar layanan aktif kami.</p>
            </x-card>
        @else
            <div class="mt-10 grid gap-6 md:grid-cols-2">
                @foreach ($services as $service)
                    @php
                        $isOnDemand = $service->type === ServiceType::OnDemand;
                    @endphp

                    <x-card class="reveal stagger-item flex h-full flex-col p-6 sm:p-7" style="--stagger-index: {{ $loop->index }};">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="badge {{ $isOnDemand ? 'badge-info' : 'badge-success' }}">
                                {{ $service->type->label() }}
                            </span>
                            <span class="badge badge-neutral">
                                {{ $service->packages_count ?? 0 }} paket aktif
                            </span>
                        </div>

                        <h3 class="mt-4 text-sub font-bold text-ink">{{ $service->name }}</h3>

                        @if ($service->description)
                            <p class="mt-2 text-sm leading-relaxed text-ink-soft">{{ $service->description }}</p>
                        @endif

                        <div class="mt-auto pt-6">
                            <x-button
                                :href="route('services.index', ['type' => $service->type->value])"
                                variant="dark"
                                size="sm"
                            >
                                Lihat paket {{ $service->type->label() }}
                            </x-button>
                        </div>
                    </x-card>
                @endforeach
            </div>
        @endif
    </section>

    {{-- 4. Cara pesan 4 langkah --}}
    <section class="border-y-2 border-cream-deep bg-paper py-16 md:py-20" aria-labelledby="heading-langkah">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="reveal max-w-2xl">
                <p class="text-xs font-bold uppercase tracking-widest text-sage-deep">Alur Reservasi</p>
                <h2 id="heading-langkah" class="mt-2 text-heading font-bold text-ink sm:text-title">
                    Pesan sesi dalam 4 langkah singkat
                </h2>
                <p class="mt-2 text-sm text-ink-soft sm:text-base">
                    Jadwal tampil real-time sehingga kamu langsung tahu jam mana yang masih tersedia.
                </p>
            </div>

            @php
                $steps = [
                    [
                        'num' => '01',
                        'title' => 'Pilih layanan & paket',
                        'desc' => 'Tentukan sesi di studio atau layanan On-Demand ke rumah, lalu pilih paket yang pas dengan jumlah orang.',
                    ],
                    [
                        'num' => '02',
                        'title' => 'Pilih tanggal & slot kosong',
                        'desc' => 'Lihat ketersediaan jam sesi secara langsung tanpa harus menunggu balasan chat admin.',
                    ],
                    [
                        'num' => '03',
                        'title' => 'Lengkapi detail & bukti bayar',
                        'desc' => 'Isi catatan sesi (atau alamat & zona untuk On-Demand), pilih metode bayar, dan unggah bukti pembayaran.',
                    ],
                    [
                        'num' => '04',
                        'title' => 'Datang atau tunggu tim pasang alat',
                        'desc' => 'Masuk ke ruang studio sesuai jadwal atau sambut tim kami yang memasang kamera, lampu, dan remote shutter di rumahmu.',
                    ],
                ];
            @endphp

            <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($steps as $step)
                    <div class="reveal card flex flex-col bg-cream">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-full border-2 border-ink bg-sage-soft font-display text-sm font-bold text-ink">
                            {{ $step['num'] }}
                        </span>
                        <h3 class="mt-4 text-lg font-bold text-ink">{{ $step['title'] }}</h3>
                        <p class="mt-2 text-sm text-ink-soft">{{ $step['desc'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 5. Paket populer --}}
    <section class="mx-auto max-w-6xl px-4 py-16 sm:px-6 md:py-20" aria-labelledby="heading-paket">
        <div class="reveal flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-sage-deep">Paket Favorit</p>
                <h2 id="heading-paket" class="mt-2 text-heading font-bold text-ink sm:text-title">
                    Paket populer pilihan pelanggan
                </h2>
            </div>

            <x-button :href="route('services.index')" variant="secondary" size="sm">Jelajahi semua paket</x-button>
        </div>

        @if ($featuredPackages->isEmpty())
            <x-card class="mt-8 text-center">
                <p class="font-display text-sub font-bold text-ink">Belum ada paket populer yang ditampilkan</p>
                <p class="mt-2 text-sm text-ink-soft">Lihat seluruh katalog layanan kami untuk memilih paket sesi yang tersedia.</p>
                <div class="mt-5">
                    <x-button :href="route('services.index')" variant="primary" size="sm">Lihat layanan</x-button>
                </div>
            </x-card>
        @else
            <div class="mt-10 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($featuredPackages as $package)
                    @php
                        $packageImage = $resolveMedia($package->cover_image, 'package_fallback');
                        $packageBookUrl = Route::has('reservations.create')
                            ? route('reservations.create', ['package' => $package->id])
                            : route('services.index', array_filter(['type' => $package->service?->type?->value]));
                    @endphp

                    <x-card :featured="$loop->first" class="reveal stagger-item group flex h-full flex-col overflow-hidden p-0" style="--stagger-index: {{ $loop->index }};">
                        <!-- IMAGE SLOT: package_fallback | Posisi: Kartu paket populer | Rasio: 4:3 | Sumber: config('assets.slots.package_fallback') -->
                        <x-photo
                            :src="$packageImage"
                            :alt="$package->name"
                            :tone="$loop->even ? 'blush' : 'sage'"
                            ratio="4 / 3"
                            class="photo-zoom border-b-2 border-cream-deep"
                        />

                        <div class="flex flex-1 flex-col p-6">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="badge badge-neutral">
                                    {{ $package->service?->name ?? 'Self Photo' }}
                                </span>

                                @if ($loop->first || $package->is_featured)
                                    <span class="badge badge-danger">Populer</span>
                                @endif
                            </div>

                            <h3 class="mt-4 text-sub font-bold text-ink">{{ $package->name }}</h3>

                            <p class="mt-2 font-display text-2xl font-bold text-accent-deep">
                                Rp {{ number_format($package->price, 0, ',', '.') }}
                            </p>

                            <div class="mt-3 flex flex-wrap gap-2 text-xs font-semibold text-ink-soft">
                                <span class="rounded-full bg-cream-deep px-3 py-1 text-ink">
                                    {{ $package->duration_minutes }} menit
                                </span>
                                <span class="rounded-full bg-cream-deep px-3 py-1 text-ink">
                                    Maks. {{ $package->max_people }} orang
                                </span>
                            </div>

                            @if ($package->facilities->isNotEmpty())
                                <div class="mt-4 border-t border-cream-deep pt-4">
                                    <p class="text-xs font-bold uppercase tracking-wider text-sage-deep">Fasilitas termasuk</p>
                                    <ul class="mt-2 space-y-1 text-sm text-ink-soft">
                                        @foreach ($package->facilities as $facility)
                                            <li class="flex items-start gap-2">
                                                <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-sage-deep" aria-hidden="true"></span>
                                                <span>{{ $facility->name }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <div class="mt-auto pt-6">
                                <x-button :href="$packageBookUrl" variant="primary" size="sm" class="w-full">
                                    Pesan paket
                                </x-button>
                            </div>
                        </div>
                    </x-card>
                @endforeach
            </div>
        @endif
    </section>

    {{-- 6. Galeri terbaru --}}
    <section class="border-t-2 border-cream-deep bg-paper py-16 md:py-20" aria-labelledby="heading-galeri">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="reveal flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                <div>
                    <p class="text-xs font-bold uppercase tracking-widest text-sage-deep">Portofolio Hasil Sesi</p>
                    <h2 id="heading-galeri" class="mt-2 text-heading font-bold text-ink sm:text-title">
                        Galeri terbaru dari studio &amp; rumah
                    </h2>
                </div>

                <x-button :href="route('gallery.index')" variant="secondary" size="sm">Lihat semua galeri</x-button>
            </div>

            <!-- VIDEO SLOT: studio_reel | Posisi: Cuplikan suasana self photo studio | Rasio: 16:9 | Sumber: config('assets.slots.studio_reel') -->
            @if ($studioReelUrl)
                <div class="reveal mt-8 overflow-hidden rounded-card border-2 border-ink bg-ink text-cream">
                    <div class="grid items-center md:grid-cols-5">
                        <div class="md:col-span-3">
                            <video
                                class="aspect-video w-full object-cover"
                                src="{{ $studioReelUrl }}"
                                @if ($studioReelPoster) poster="{{ $studioReelPoster }}" @endif
                                preload="metadata"
                                playsinline
                                muted
                                loop
                                controls
                            ></video>
                        </div>
                        <div class="p-6 md:col-span-2">
                            <p class="text-xs font-bold uppercase tracking-widest text-sage-soft">Suasana Sesi</p>
                            <h3 class="mt-2 text-sub font-bold text-cream">Intip cara kerja self photo di {{ $brandName ?? config('app.name') }}</h3>
                            <p class="mt-2 text-sm text-cream/80">
                                Pencahayaan sudah kami atur agar kamu tinggal menekan remote shutter dan menikmati momen bersama orang terdekat.
                            </p>
                        </div>
                    </div>
                </div>
            @endif

            @if ($galleries->isEmpty())
                <x-card class="mt-8 bg-cream text-center">
                    <p class="font-display text-sub font-bold text-ink">Belum ada album galeri yang dipublikasikan</p>
                    <p class="mt-2 text-sm text-ink-soft">Album inspirasi pose dan hasil sesi akan segera ditambahkan di sini.</p>
                </x-card>
            @else
                <div class="reveal gallery-marquee-wrap mt-10" aria-label="Galeri foto berjalan">
                    <div class="gallery-marquee-track">
                        <div class="flex shrink-0 items-stretch gap-5 pr-5">
                            @foreach ($galleries as $gallery)
                                @php
                                    $galleryCover = $resolveMedia($gallery->cover_image, 'gallery_fallback');
                                    $photoCount = $gallery->images_count ?? ($gallery->relationLoaded('images') ? $gallery->images->count() : 0);
                                @endphp

                                <a
                                    href="{{ route('gallery.index', $gallery->service_id ? ['service' => $gallery->service_id] : []) }}"
                                    class="group relative block w-72 shrink-0 overflow-hidden rounded-card sm:w-80"
                                >
                                    <!-- IMAGE SLOT: gallery_fallback | Posisi: Slide galeri beranda | Rasio: 4:3 | Sumber: config('assets.slots.gallery_fallback') -->
                                    <x-photo
                                        :src="$galleryCover"
                                        :alt="$gallery->title"
                                        :tone="$loop->even ? 'sand' : 'sage'"
                                        ratio="4 / 3"
                                        class="photo-zoom"
                                    />

                                    <div class="pointer-events-none absolute inset-x-0 bottom-0 bg-gradient-to-t from-ink/85 via-ink/35 to-transparent p-4 pt-12 text-cream">
                                        <div class="flex items-center justify-between gap-2 text-[11px] font-semibold uppercase tracking-wider text-cream/85">
                                            <span>{{ $gallery->service?->name ?? 'Studio' }}</span>
                                            <span>{{ $photoCount }} foto</span>
                                        </div>
                                        <h3 class="mt-1 truncate font-display text-base font-bold text-cream">
                                            {{ $gallery->title }}
                                        </h3>
                                    </div>
                                </a>
                            @endforeach
                        </div>

                        <div class="gallery-marquee-clone flex shrink-0 items-stretch gap-5 pr-5" aria-hidden="true">
                            @foreach ($galleries as $gallery)
                                @php
                                    $galleryCover = $resolveMedia($gallery->cover_image, 'gallery_fallback');
                                    $photoCount = $gallery->images_count ?? ($gallery->relationLoaded('images') ? $gallery->images->count() : 0);
                                @endphp

                                <a
                                    href="{{ route('gallery.index', $gallery->service_id ? ['service' => $gallery->service_id] : []) }}"
                                    tabindex="-1"
                                    class="group relative block w-72 shrink-0 overflow-hidden rounded-card sm:w-80"
                                >
                                    <x-photo
                                        :src="$galleryCover"
                                        :alt="$gallery->title"
                                        :tone="$loop->even ? 'sand' : 'sage'"
                                        ratio="4 / 3"
                                        class="photo-zoom"
                                    />

                                    <div class="pointer-events-none absolute inset-x-0 bottom-0 bg-gradient-to-t from-ink/85 via-ink/35 to-transparent p-4 pt-12 text-cream">
                                        <div class="flex items-center justify-between gap-2 text-[11px] font-semibold uppercase tracking-wider text-cream/85">
                                            <span>{{ $gallery->service?->name ?? 'Studio' }}</span>
                                            <span>{{ $photoCount }} foto</span>
                                        </div>
                                        <p class="mt-1 truncate font-display text-base font-bold text-cream">
                                            {{ $gallery->title }}
                                        </p>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </section>

    {{-- 7. Testimoni terpublikasi --}}
    @php
        $realRatingSummary = $realRatingSummary ?? ['average' => null, 'count' => 0];
        $realRatingCount = (int) ($realRatingSummary['count'] ?? 0);
        $realRatingAverage = isset($realRatingSummary['average']) && $realRatingSummary['average'] !== null
            ? (float) $realRatingSummary['average']
            : null;
        $testimonialFormHasErrors = $errors->hasAny(['author_name', 'author_email', 'rating', 'comment', 'criticism', 'suggestion']);
        $selectedHomeRating = (int) old('rating', 5);
        if ($selectedHomeRating < 1 || $selectedHomeRating > 5) {
            $selectedHomeRating = 5;
        }
    @endphp
    <section id="testimoni" class="py-16 md:py-20" aria-labelledby="heading-testimoni">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="reveal max-w-2xl">
                <p class="text-xs font-bold uppercase tracking-widest text-sage-deep">Cerita Pelanggan</p>
                <h2 id="heading-testimoni" class="mt-2 text-heading font-bold text-ink sm:text-title">
                    Pengalaman mereka berfoto di {{ $brandName ?? config('app.name') }}
                </h2>

                @if ($realRatingCount > 0 && $realRatingAverage !== null)
                    <p class="mt-3 inline-flex items-center gap-1.5 rounded-full border border-cream-deep bg-paper px-3.5 py-1.5 text-xs font-semibold text-ink">
                        <svg class="h-4 w-4 fill-accent text-accent" viewBox="0 0 20 20" aria-hidden="true">
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.958a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.367 2.447a1 1 0 00-.364 1.118l1.287 3.958c.3.921-.755 1.688-1.54 1.118l-3.367-2.447a1 1 0 00-1.175 0l-3.367 2.447c-.784.57-1.838-.197-1.539-1.118l1.286-3.958a1 1 0 00-.364-1.118L2.07 9.385c-.783-.57-.38-1.81.588-1.81h4.162a1 1 0 00.95-.69l1.28-3.958z" />
                        </svg>
                        <span>{{ number_format($realRatingAverage, 1) }} / 5 dari {{ $realRatingCount }} ulasan asli</span>
                    </p>
                @endif
            </div>
        </div>

        @if ($testimonials->isEmpty())
            <div class="mx-auto mt-8 max-w-6xl px-4 sm:px-6">
                <x-card class="text-center">
                    <p class="font-display text-sub font-bold text-ink">Belum ada testimoni yang ditampilkan</p>
                    <p class="mt-2 text-sm text-ink-soft">Ulasan dari pelanggan setelah menyelesaikan sesi akan muncul di bagian ini.</p>
                </x-card>
            </div>
        @else
            <div class="reveal testimonial-marquee-wrap mt-10" aria-label="Ulasan pelanggan berjalan">
                <div class="testimonial-marquee-track">
                    <div class="flex shrink-0 items-stretch gap-5 pr-5">
                        @foreach ($testimonials as $testimonial)
                            @php
                                $rating = max(1, min(5, (int) $testimonial->rating));
                            @endphp

                            <x-card class="flex w-80 shrink-0 flex-col sm:w-96">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-1 text-accent" role="img" aria-label="Rating {{ $rating }} dari 5">
                                        @for ($i = 1; $i <= 5; $i++)
                                            <svg
                                                class="h-4 w-4 {{ $i <= $rating ? 'fill-current' : 'fill-cream-deep text-cream-deep' }}"
                                                viewBox="0 0 20 20"
                                                aria-hidden="true"
                                            >
                                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.958a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.367 2.447a1 1 0 00-.364 1.118l1.287 3.958c.3.921-.755 1.688-1.54 1.118l-3.367-2.447a1 1 0 00-1.175 0l-3.367 2.447c-.784.57-1.838-.197-1.539-1.118l1.286-3.958a1 1 0 00-.364-1.118L2.07 9.385c-.783-.57-.38-1.81.588-1.81h4.162a1 1 0 00.95-.69l1.28-3.958z" />
                                            </svg>
                                        @endfor
                                    </div>

                                    @if ($testimonial->is_dummy)
                                        <span class="badge badge-neutral">Contoh Ulasan</span>
                                    @elseif ($testimonial->isFromReservation())
                                        <span class="badge badge-success">Pelanggan Terverifikasi</span>
                                    @else
                                        <span class="badge badge-info">Pengunjung Publik</span>
                                    @endif
                                </div>

                                <blockquote class="mt-4 flex-1 text-sm leading-relaxed text-ink">
                                    &ldquo;{{ $testimonial->comment }}&rdquo;
                                </blockquote>

                                <div class="mt-5 border-t border-cream-deep pt-4">
                                    <p class="font-display text-sm font-bold text-ink">
                                        {{ $testimonial->displayAuthorName() }}
                                    </p>
                                    @if ($testimonial->reservation?->package)
                                        <p class="text-xs text-ink-soft">
                                            {{ $testimonial->reservation->package->name }}
                                            @if ($testimonial->reservation->package->service)
                                                &bull; {{ $testimonial->reservation->package->service->name }}
                                            @endif
                                        </p>
                                    @endif
                                </div>
                            </x-card>
                        @endforeach
                    </div>

                    <div class="testimonial-marquee-clone flex shrink-0 items-stretch gap-5 pr-5" aria-hidden="true">
                        @foreach ($testimonials as $testimonial)
                            @php
                                $rating = max(1, min(5, (int) $testimonial->rating));
                            @endphp

                            <div class="card flex w-80 shrink-0 flex-col sm:w-96">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-1 text-accent">
                                        @for ($i = 1; $i <= 5; $i++)
                                            <svg
                                                class="h-4 w-4 {{ $i <= $rating ? 'fill-current' : 'fill-cream-deep text-cream-deep' }}"
                                                viewBox="0 0 20 20"
                                                aria-hidden="true"
                                            >
                                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.958a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.367 2.447a1 1 0 00-.364 1.118l1.287 3.958c.3.921-.755 1.688-1.54 1.118l-3.367-2.447a1 1 0 00-1.175 0l-3.367 2.447c-.784.57-1.838-.197-1.539-1.118l1.286-3.958a1 1 0 00-.364-1.118L2.07 9.385c-.783-.57-.38-1.81.588-1.81h4.162a1 1 0 00.95-.69l1.28-3.958z" />
                                            </svg>
                                        @endfor
                                    </div>

                                    @if ($testimonial->is_dummy)
                                        <span class="badge badge-neutral">Contoh Ulasan</span>
                                    @elseif ($testimonial->isFromReservation())
                                        <span class="badge badge-success">Pelanggan Terverifikasi</span>
                                    @else
                                        <span class="badge badge-info">Pengunjung Publik</span>
                                    @endif
                                </div>

                                <blockquote class="mt-4 flex-1 text-sm leading-relaxed text-ink">
                                    &ldquo;{{ $testimonial->comment }}&rdquo;
                                </blockquote>

                                <div class="mt-5 border-t border-cream-deep pt-4">
                                    <p class="font-display text-sm font-bold text-ink">
                                        {{ $testimonial->displayAuthorName() }}
                                    </p>
                                    @if ($testimonial->reservation?->package)
                                        <p class="text-xs text-ink-soft">
                                            {{ $testimonial->reservation->package->name }}
                                            @if ($testimonial->reservation->package->service)
                                                &bull; {{ $testimonial->reservation->package->service->name }}
                                            @endif
                                        </p>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        <div class="mx-auto mt-10 max-w-3xl px-4 text-center sm:px-6">
            <button
                type="button"
                class="btn btn-secondary"
                data-toggle-target="#home-testimonial-form"
                aria-expanded="{{ $testimonialFormHasErrors ? 'true' : 'false' }}"
                aria-controls="home-testimonial-form"
            >
                Tulis ulasan &amp; saran
            </button>

            <div
                id="home-testimonial-form"
                class="{{ $testimonialFormHasErrors ? '' : 'hidden' }} mt-6 text-left"
            >
                <x-card class="bg-paper">
                    <h3 class="font-display text-sub font-bold text-ink">Bagikan ulasan, kritik, atau saranmu</h3>
                    <p class="mt-1 text-sm text-ink-soft">
                        Masukan akan ditinjau admin terlebih dahulu sebelum ditampilkan di beranda.
                    </p>

                    @if ($testimonialFormHasErrors)
                        <x-alert type="error" :dismissible="false" class="mt-4">
                            <p class="font-bold">Periksa kembali isian ulasan Anda:</p>
                            <ul class="mt-1 list-disc space-y-0.5 pl-5 text-xs">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </x-alert>
                    @endif

                    <form method="POST" action="{{ route('testimonials.store') }}" class="mt-5 space-y-4">
                        @csrf
                        <input type="hidden" name="return_to" value="home">

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="field">
                                <label for="home-author-name" class="field-label">Nama</label>
                                <input
                                    id="home-author-name"
                                    type="text"
                                    name="author_name"
                                    value="{{ old('author_name', auth()->user()?->name) }}"
                                    placeholder="Nama kamu"
                                    class="field-input @error('author_name') field-input-error @enderror"
                                    @if (! auth()->check()) required @endif
                                >
                                @error('author_name')
                                    <p class="field-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="field">
                                <label for="home-author-email" class="field-label">
                                    Email <span class="font-normal text-ink-soft">(opsional)</span>
                                </label>
                                <input
                                    id="home-author-email"
                                    type="email"
                                    name="author_email"
                                    value="{{ old('author_email', auth()->user()?->email) }}"
                                    placeholder="nama@email.com"
                                    class="field-input @error('author_email') field-input-error @enderror"
                                >
                                @error('author_email')
                                    <p class="field-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <fieldset class="space-y-2">
                            <legend class="field-label">Rating</legend>
                            <div class="flex flex-wrap gap-2">
                                @for ($star = 1; $star <= 5; $star++)
                                    <label class="cursor-pointer">
                                        <input
                                            type="radio"
                                            name="rating"
                                            value="{{ $star }}"
                                            class="peer sr-only"
                                            @checked($selectedHomeRating === $star)
                                            required
                                        >
                                        <span class="inline-flex items-center gap-1 rounded-full border-2 border-cream-deep bg-white px-3.5 py-1.5 text-sm font-semibold text-ink transition hover:border-sage-deep peer-checked:border-accent peer-checked:bg-accent peer-checked:text-white">
                                            {{ $star }} &#9733;
                                        </span>
                                    </label>
                                @endfor
                            </div>
                            @error('rating')
                                <p class="field-error" role="alert">{{ $message }}</p>
                            @enderror
                        </fieldset>

                        <div class="field">
                            <label for="home-comment" class="field-label">Komentar / Pengalaman</label>
                            <textarea
                                id="home-comment"
                                name="comment"
                                rows="3"
                                placeholder="Ceritakan pengalamanmu atau kesan saat mengunjungi {{ $brandName ?? config('app.name') }}..."
                                class="field-input @error('comment') field-input-error @enderror"
                                required
                            >{{ old('comment') }}</textarea>
                            @error('comment')
                                <p class="field-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="field">
                                <label for="home-criticism" class="field-label">
                                    Kritik <span class="font-normal text-ink-soft">(opsional)</span>
                                </label>
                                <textarea
                                    id="home-criticism"
                                    name="criticism"
                                    rows="2"
                                    placeholder="Hal yang perlu kami perbaiki..."
                                    class="field-input @error('criticism') field-input-error @enderror"
                                >{{ old('criticism') }}</textarea>
                            </div>

                            <div class="field">
                                <label for="home-suggestion" class="field-label">
                                    Saran <span class="font-normal text-ink-soft">(opsional)</span>
                                </label>
                                <textarea
                                    id="home-suggestion"
                                    name="suggestion"
                                    rows="2"
                                    placeholder="Ide atau fasilitas yang kamu harapkan..."
                                    class="field-input @error('suggestion') field-input-error @enderror"
                                >{{ old('suggestion') }}</textarea>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                            <a href="{{ route('testimonials.index') }}" class="text-xs font-semibold text-sage-deep underline underline-offset-4 hover:text-ink">
                                Lihat semua ulasan &rarr;
                            </a>
                            <x-button type="submit" variant="primary" size="sm">
                                Kirim ulasan &amp; masukan
                            </x-button>
                        </div>
                    </form>
                </x-card>
            </div>
        </div>
    </section>
@endsection
