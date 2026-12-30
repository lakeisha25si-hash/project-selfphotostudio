@extends('layouts.app')

@section('title', 'Layanan & Paket')

@php
    use App\Enums\ServiceType;
    use Illuminate\Pagination\AbstractPaginator;
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Facades\Storage;

    $services = $services ?? collect();
    $packages = $packages ?? collect();
    $search = $search ?? '';
    $selectedTypeValue = $selectedType instanceof ServiceType ? $selectedType->value : (string) ($selectedType ?? '');
    $serviceTypes = $serviceTypes ?? ServiceType::cases();
    $transportZones = $transportZones ?? [];

    $resolveSlotUrl = static function (string $slotKey): ?string {
        $slot = config('assets.slots.'.$slotKey);

        if (is_array($slot)) {
            return $slot['url'] ?? $slot['src'] ?? $slot['path'] ?? null;
        }

        return is_string($slot) && $slot !== '' ? $slot : null;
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

    $hasActiveFilter = filled($search) || filled($selectedTypeValue);
@endphp

@section('content')
    <div class="mx-auto max-w-6xl space-y-12 px-4 py-12 sm:px-6 md:py-16">
        {{-- Header & Form Pencarian --}}
        <section class="reveal" aria-labelledby="heading-katalog">
            <p class="text-xs font-bold uppercase tracking-widest text-sage-deep">Katalog Self Photo</p>
            <h1 id="heading-katalog" class="mt-2 text-4xl font-bold text-ink sm:text-title">
                Layanan &amp; Paket Sesi
            </h1>
            <p class="mt-3 max-w-2xl text-ink-soft">
                Pilih sesi privat di studio atau layanan On-Demand ke rumah dengan perlengkapan lengkap. Semua sesi menggunakan remote shutter &mdash; tanpa fotografer.
            </p>

            <form
                method="GET"
                action="{{ route('services.index') }}"
                class="card mt-8 grid items-end gap-4 bg-paper md:grid-cols-12"
            >
                <div class="field md:col-span-5">
                    <label for="filter-q" class="field-label">Cari paket</label>
                    <input
                        id="filter-q"
                        type="search"
                        name="q"
                        value="{{ $search }}"
                        placeholder="Contoh: Duo, Group, Home..."
                        class="field-input"
                    >
                </div>

                <div class="field md:col-span-4">
                    <label for="filter-type" class="field-label">Jenis layanan</label>
                    <select id="filter-type" name="type" class="field-input">
                        <option value="">Semua jenis layanan</option>
                        @foreach ($serviceTypes as $type)
                            <option value="{{ $type->value }}" @selected($selectedTypeValue === $type->value)>
                                {{ $type->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex flex-wrap gap-2 md:col-span-3 md:justify-end">
                    <button type="submit" class="btn btn-primary flex-1 md:flex-none">Cari</button>
                    <a href="{{ route('services.index') }}" class="btn btn-secondary flex-1 md:flex-none">Reset</a>
                </div>
            </form>
        </section>

        {{-- Ringkasan Layanan Aktif & Tarif Transport On-Demand --}}
        @if ($services->isNotEmpty() || ! empty($transportZones))
            <section class="reveal grid gap-6 lg:grid-cols-12" aria-labelledby="heading-ringkasan-layanan">
                <div class="space-y-4 lg:col-span-7">
                    <h2 id="heading-ringkasan-layanan" class="text-sub font-bold text-ink">
                        Ringkasan layanan aktif
                    </h2>

                    @if ($services->isEmpty())
                        <x-card>
                            <p class="text-sm text-ink-soft">Belum ada layanan aktif yang tersedia.</p>
                        </x-card>
                    @else
                        <div class="grid gap-4 sm:grid-cols-2">
                            @foreach ($services as $service)
                                @php
                                    $isOnDemand = $service->type === ServiceType::OnDemand;
                                    $fallbackSlot = $isOnDemand ? 'service_on_demand' : 'service_studio';
                                    $serviceThumb = $resolveMedia($service->thumbnail, $fallbackSlot);
                                @endphp

                                <x-card class="flex h-full flex-col overflow-hidden p-0">
                                    @if ($isOnDemand)
                                        <!-- IMAGE SLOT: service_on_demand | Posisi: Ringkasan layanan On-Demand | Rasio: 16:9 | Sumber: config('assets.slots.service_on_demand') -->
                                    @else
                                        <!-- IMAGE SLOT: service_studio | Posisi: Ringkasan layanan Studio | Rasio: 16:9 | Sumber: config('assets.slots.service_studio') -->
                                    @endif
                                    <x-photo
                                        :src="$serviceThumb"
                                        :alt="$service->name"
                                        :tone="$isOnDemand ? 'blush' : 'sage'"
                                        ratio="16 / 9"
                                        class="border-b-2 border-cream-deep"
                                    />

                                    <div class="flex flex-1 flex-col p-5">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="badge {{ $isOnDemand ? 'badge-info' : 'badge-success' }}">
                                                {{ $service->type->label() }}
                                            </span>

                                            @if (isset($service->packages_count))
                                                <span class="text-xs font-semibold text-ink-soft">
                                                    {{ $service->packages_count }} paket
                                                </span>
                                            @endif
                                        </div>

                                        <h3 class="mt-3 text-lg font-bold text-ink">{{ $service->name }}</h3>

                                        @if ($service->description)
                                            <p class="mt-1.5 text-sm text-ink-soft">{{ $service->description }}</p>
                                        @endif

                                        <div class="mt-auto pt-4">
                                            <a
                                                href="{{ route('services.index', array_filter(['type' => $service->type->value, 'q' => $search])) }}"
                                                class="text-xs font-bold text-sage-deep underline decoration-2 underline-offset-4 hover:text-ink"
                                            >
                                                Filter paket {{ $service->type->label() }} &rarr;
                                            </a>
                                        </div>
                                    </div>
                                </x-card>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="space-y-4 lg:col-span-5">
                    <h2 class="text-sub font-bold text-ink">Tarif zona transport On-Demand</h2>

                    <x-card class="bg-cream">
                        <p class="text-sm text-ink-soft">
                            Biaya transport hanya berlaku untuk layanan <strong class="text-ink">On-Demand ke Rumah</strong>, menyesuaikan jarak lokasi dari studio.
                        </p>

                        @if (empty($transportZones))
                            <p class="mt-4 text-sm text-ink-soft">Data zona transport belum dikonfigurasi.</p>
                        @else
                            <div class="mt-4 overflow-hidden rounded-xl border border-cream-deep bg-paper">
                                <table class="w-full text-left text-sm">
                                    <thead class="border-b border-cream-deep bg-sage-soft text-xs font-bold uppercase tracking-wider text-sage-deep">
                                        <tr>
                                            <th class="px-4 py-3">Zona &amp; Jarak</th>
                                            <th class="px-4 py-3 text-right">Biaya</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-cream-deep">
                                        @foreach ($transportZones as $zone)
                                            <tr>
                                                <td class="px-4 py-3">
                                                    <p class="font-semibold text-ink">{{ $zone['label'] }}</p>
                                                    <p class="text-xs text-ink-soft">{{ $zone['description'] }}</p>
                                                </td>
                                                <td class="px-4 py-3 text-right font-bold whitespace-nowrap text-ink">
                                                    Rp {{ number_format($zone['fee'], 0, ',', '.') }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </x-card>
                </div>
            </section>
        @endif

        {{-- Daftar Paket --}}
        <section aria-labelledby="heading-daftar-paket">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 id="heading-daftar-paket" class="text-heading font-bold text-ink">
                        Daftar Paket Tersedia
                    </h2>
                    @if ($hasActiveFilter)
                        <p class="mt-1 text-sm text-ink-soft">
                            Menampilkan hasil
                            @if (filled($search))
                                untuk kata kunci <strong class="text-ink">&ldquo;{{ $search }}&rdquo;</strong>
                            @endif
                            @if (filled($selectedTypeValue))
                                @php
                                    $matchedType = collect($serviceTypes)->first(fn ($t) => $t->value === $selectedTypeValue);
                                @endphp
                                @if ($matchedType)
                                    pada layanan <strong class="text-ink">{{ $matchedType->label() }}</strong>
                                @endif
                            @endif
                        </p>
                    @endif
                </div>

                <span class="badge badge-neutral">
                    {{ $packages instanceof AbstractPaginator ? $packages->total() : $packages->count() }} paket ditemukan
                </span>
            </div>

            @if ($packages->isEmpty())
                <x-card class="mt-6 text-center">
                    <p class="font-display text-sub font-bold text-ink">Tidak ada paket yang cocok dengan pencarianmu</p>
                    <p class="mt-2 text-sm text-ink-soft">
                        Coba gunakan kata kunci lain atau tampilkan kembali seluruh paket layanan yang aktif.
                    </p>
                    <div class="mt-5">
                        <x-button :href="route('services.index')" variant="primary" size="sm">Reset filter</x-button>
                    </div>
                </x-card>
            @else
                <div class="mt-6 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($packages as $package)
                        @php
                            $packageImage = $resolveMedia($package->cover_image, 'package_fallback');
                            $isOnDemand = $package->service?->type === ServiceType::OnDemand;
                        @endphp

                        <x-card :featured="$package->is_featured" class="reveal flex h-full flex-col overflow-hidden p-0">
                            <!-- IMAGE SLOT: package_fallback | Posisi: Kartu paket katalog layanan | Rasio: 4:3 | Sumber: config('assets.slots.package_fallback') -->
                            <x-photo
                                :src="$packageImage"
                                :alt="$package->name"
                                :tone="$isOnDemand ? 'blush' : 'sage'"
                                ratio="4 / 3"
                                class="border-b-2 border-cream-deep"
                            />

                            <div class="flex flex-1 flex-col p-6">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="badge {{ $isOnDemand ? 'badge-info' : 'badge-neutral' }}">
                                        {{ $package->service?->name ?? 'Self Photo' }}
                                    </span>

                                    @if ($package->is_featured)
                                        <span class="badge badge-danger">Populer</span>
                                    @endif
                                </div>

                                <h3 class="mt-4 text-sub font-bold text-ink">{{ $package->name }}</h3>

                                <p class="mt-2 font-display text-2xl font-bold text-accent-deep">
                                    Rp {{ number_format($package->price, 0, ',', '.') }}
                                </p>

                                <div class="mt-3 flex flex-wrap gap-2 text-xs font-semibold">
                                    <span class="rounded-full bg-cream-deep px-3 py-1 text-ink">
                                        {{ $package->duration_minutes }} menit
                                    </span>
                                    <span class="rounded-full bg-cream-deep px-3 py-1 text-ink">
                                        Maks. {{ $package->max_people }} orang
                                    </span>
                                </div>

                                @if ($package->description)
                                    <p class="mt-3 text-sm text-ink-soft">{{ $package->description }}</p>
                                @endif

                                @if ($package->facilities->isNotEmpty())
                                    <div class="mt-4 border-t border-cream-deep pt-4">
                                        <p class="text-xs font-bold uppercase tracking-wider text-sage-deep">Fasilitas</p>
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
                                    @if (Route::has('reservations.create'))
                                        <x-button
                                            :href="route('reservations.create', ['package' => $package->id])"
                                            variant="primary"
                                            size="sm"
                                            class="w-full"
                                        >
                                            Pesan paket
                                        </x-button>
                                    @else
                                        <x-button
                                            variant="primary"
                                            size="sm"
                                            class="w-full"
                                            disabled
                                            aria-disabled="true"
                                            title="Pemesanan online segera hadir pada tahap berikutnya"
                                        >
                                            Pesan paket
                                        </x-button>
                                    @endif
                                </div>
                            </div>
                        </x-card>
                    @endforeach
                </div>

                @if ($packages instanceof AbstractPaginator && $packages->hasPages())
                    <div class="mt-10">
                        {{ $packages->links() }}
                    </div>
                @endif
            @endif
        </section>

        {{-- Syarat & Ketentuan Reservasi --}}
        <section class="reveal" aria-labelledby="heading-syarat-reservasi">
            <x-card class="bg-paper">
                <div class="flex flex-wrap items-end justify-between gap-4 border-b border-cream-deep pb-5">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-widest text-sage-deep">Informasi Penting</p>
                        <h2 id="heading-syarat-reservasi" class="mt-1.5 text-heading font-bold text-ink">
                            Syarat &amp; Ketentuan Reservasi
                        </h2>
                        <p class="mt-1.5 max-w-2xl text-sm text-ink-soft">
                            Mohon perhatikan ketentuan berikut sebelum memesan sesi agar pengalaman self photo berjalan nyaman dan tepat waktu.
                        </p>
                    </div>

                    @if (Route::has('reservations.create'))
                        <x-button :href="route('reservations.create')" variant="primary" size="sm">
                            Pesan sesi sekarang
                        </x-button>
                    @endif
                </div>

                <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div class="rounded-xl border border-cream-deep bg-cream p-5">
                        <span class="inline-flex size-8 items-center justify-center rounded-full bg-sage-soft font-display text-sm font-bold text-accent-deep">1</span>
                        <h3 class="mt-3 text-base font-bold text-ink">Waktu Kehadiran</h3>
                        <p class="mt-1.5 text-sm text-ink-soft">
                            Mohon datang minimal <strong class="text-ink">15 menit sebelum jadwal studio</strong> dimulai untuk persiapan singkat dan pemilihan properti.
                        </p>
                    </div>

                    <div class="rounded-xl border border-cream-deep bg-cream p-5">
                        <span class="inline-flex size-8 items-center justify-center rounded-full bg-sage-soft font-display text-sm font-bold text-accent-deep">2</span>
                        <h3 class="mt-3 text-base font-bold text-ink">Konsep Self Photo Murni</h3>
                        <p class="mt-1.5 text-sm text-ink-soft">
                            Seluruh sesi berlangsung privat <strong class="text-ink">tanpa fotografer</strong> menggunakan remote shutter. Bebas berekspresi dengan nyaman.
                        </p>
                    </div>

                    <div class="rounded-xl border border-cream-deep bg-cream p-5">
                        <span class="inline-flex size-8 items-center justify-center rounded-full bg-sage-soft font-display text-sm font-bold text-accent-deep">3</span>
                        <h3 class="mt-3 text-base font-bold text-ink">Pembayaran Penuh Satu Kali</h3>
                        <p class="mt-1.5 text-sm text-ink-soft">
                            Pembayaran dilakukan <strong class="text-ink">penuh satu kali</strong> melalui <strong class="text-ink">Transfer Bank / QRIS</strong> saat pengajuan reservasi untuk diverifikasi admin.
                        </p>
                    </div>

                    <div class="rounded-xl border border-cream-deep bg-cream p-5">
                        <span class="inline-flex size-8 items-center justify-center rounded-full bg-sage-soft font-display text-sm font-bold text-accent-deep">4</span>
                        <h3 class="mt-3 text-base font-bold text-ink">Keterlambatan &amp; Pembatalan</h3>
                        <p class="mt-1.5 text-sm text-ink-soft">
                            Keterlambatan kedatangan akan mengurangi durasi sesi tanpa pengembalian selisih waktu. Pembatalan atau penjadwalan ulang wajib dikonfirmasi ke admin sebelum jadwal dimulai.
                        </p>
                    </div>

                    <div class="rounded-xl border border-cream-deep bg-cream p-5 sm:col-span-2">
                        <span class="inline-flex size-8 items-center justify-center rounded-full bg-sage-soft font-display text-sm font-bold text-accent-deep">5</span>
                        <h3 class="mt-3 text-base font-bold text-ink">Tarif Zona Transport On-Demand</h3>
                        <p class="mt-1.5 text-sm text-ink-soft">
                            Untuk layanan <strong class="text-ink">On-Demand ke Rumah</strong>, dikenakan tambahan biaya transport sesuai zona jarak lokasi dari studio. Total akhir beserta biaya transport akan ditampilkan otomatis saat memilih paket dan zona di formulir reservasi.
                        </p>
                        @if (! empty($transportZones))
                            <div class="mt-3 flex flex-wrap gap-2">
                                @foreach ($transportZones as $zone)
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-cream-deep bg-paper px-3 py-1 text-xs font-semibold text-ink">
                                        <span>{{ $zone['label'] }}</span>
                                        <span class="text-accent-deep">Rp {{ number_format($zone['fee'], 0, ',', '.') }}</span>
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </x-card>
        </section>
    </div>
@endsection
