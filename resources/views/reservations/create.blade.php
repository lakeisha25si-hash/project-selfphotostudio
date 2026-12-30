@extends('layouts.app')

@section('title', 'Pesan Sesi')

@php
    use App\Enums\PaymentMethod;
    use App\Enums\ServiceType;

    $services = $services ?? collect();
    $transportZones = $transportZones ?? [];
    $paymentMethods = array_values(array_filter(
        $paymentMethods ?? PaymentMethod::cases(),
        fn (PaymentMethod $method): bool => in_array($method, [PaymentMethod::Transfer, PaymentMethod::Qris], true)
    ));
    $bankInfo = $bankInfo ?? [
        'bank_name' => 'BCA',
        'bank_account_name' => ($brandName ?? 'KOKOROOM').' Studio',
        'bank_account_number' => '1234-5678-9012',
    ];
    $qrisImageUrl = $qrisImageUrl ?? asset('images/qris-kokoroom-demo.svg');
    $selectedPackageId = old('package_id', $selectedPackageId ?? null);
    $selectedDate = old('date', $selectedDate ?? today()->toDateString());
    $initialSlotsCollection = collect($initialAllSlots ?? $initialSlots ?? []);
    $isGuest = ! auth()->check();

    $selectedPackage = $services
        ->flatMap(fn ($service) => $service->packages)
        ->first(fn ($package) => (int) $package->id === (int) $selectedPackageId);

    $selectedService = $selectedPackage
        ? ($selectedPackage->service ?? $services->firstWhere('id', $selectedPackage->service_id))
        : null;

    $isOnDemandSelected = $selectedService?->type === ServiceType::OnDemand;

    $selectedDistrictKey = old('district');
    $selectedZone = $selectedDistrictKey && isset($transportZones[$selectedDistrictKey])
        ? $transportZones[$selectedDistrictKey]
        : null;

    $initialPackagePrice = (int) ($selectedPackage?->price ?? 0);
    $initialTransportFee = $isOnDemandSelected ? (int) ($selectedZone['fee'] ?? 0) : 0;
    $initialTotalPrice = $initialPackagePrice + $initialTransportFee;

    $selectedPaymentMethod = old('payment_method', PaymentMethod::Transfer->value);
    if (! in_array($selectedPaymentMethod, [PaymentMethod::Transfer->value, PaymentMethod::Qris->value], true)) {
        $selectedPaymentMethod = PaymentMethod::Transfer->value;
    }
    $isQrisSelected = $selectedPaymentMethod === PaymentMethod::Qris->value;
@endphp

@section('content')
    <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 md:py-16">
        <header class="max-w-2xl">
            <p class="text-xs font-bold uppercase tracking-widest text-sage-deep">Reservasi Sesi</p>
            <h1 class="mt-2 text-4xl font-bold text-ink sm:text-title">Pesan Sesi Self Photo</h1>
            <p class="mt-3 text-ink-soft">
                Pilih paket layanan, tanggal dan jam sesi yang tersedia, serta metode pembayaran. Semua sesi menggunakan remote shutter &mdash; tanpa fotografer.
            </p>
        </header>

        @if ($errors->any())
            <x-alert type="error" :dismissible="false" class="mt-6">
                <p class="font-bold">Periksa kembali isian formulir reservasi Anda:</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        @if ($services->isEmpty())
            <x-card class="mt-8 text-center">
                <h2 class="text-sub font-bold text-ink">Belum ada layanan yang tersedia saat ini</h2>
                <p class="mt-2 text-sm text-ink-soft">
                    Silakan kembali beberapa saat lagi atau jelajahi katalog layanan kami terlebih dahulu.
                </p>
                <div class="mt-5">
                    <x-button :href="route('services.index')" variant="primary" size="sm">Lihat Layanan</x-button>
                </div>
            </x-card>
        @else
            <form
                id="reservation-form"
                method="POST"
                action="{{ route('reservations.store') }}"
                enctype="multipart/form-data"
                data-slots-url="{{ route('reservations.slots') }}"
                data-loading
                class="mt-8 grid items-start gap-8 lg:grid-cols-12"
            >
                @csrf

                <div class="space-y-8 lg:col-span-8">
                    {{-- Bagian 1: Pilih Layanan & Paket --}}
                    <section class="card space-y-6" aria-labelledby="heading-pilih-paket">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-widest text-sage-deep">Langkah 1</p>
                                <h2 id="heading-pilih-paket" class="mt-1 text-heading font-bold text-ink">
                                    {{ $selectedPackage ? 'Paket yang Dipilih' : 'Pilih Layanan & Paket' }}
                                </h2>
                                <p class="mt-1 text-sm text-ink-soft">
                                    {{ $selectedPackage ? 'Pastikan paket di bawah sudah sesuai sebelum memilih tanggal dan jam sesi.' : 'Pilih satu paket dari layanan Sesi di Studio atau On-Demand ke Rumah.' }}
                                </p>
                            </div>

                            @if ($selectedPackage)
                                <button
                                    type="button"
                                    class="btn btn-secondary btn-sm"
                                    data-toggle-target="#change-package-panel"
                                    aria-expanded="false"
                                    aria-controls="change-package-panel"
                                >
                                    Ganti paket
                                </button>
                            @endif
                        </div>

                        @if ($selectedPackage)
                            <div
                                id="selected-package-card"
                                class="rounded-card border-2 border-accent bg-accent-soft/20 p-5 shadow-pop"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <span
                                            id="selected-package-service"
                                            class="badge {{ $isOnDemandSelected ? 'badge-info' : 'badge-success' }}"
                                        >
                                            {{ $selectedService?->name ?? 'Self Photo' }}
                                        </span>
                                        <h3 id="selected-package-name" class="mt-2 font-display text-2xl font-bold text-ink">
                                            {{ $selectedPackage->name }}
                                        </h3>
                                    </div>
                                    <p id="selected-package-price" class="font-display text-2xl font-bold text-accent-deep">
                                        Rp {{ number_format($selectedPackage->price, 0, ',', '.') }}
                                    </p>
                                </div>

                                <div class="mt-3 flex flex-wrap gap-2 text-xs font-semibold">
                                    <span id="selected-package-duration" class="rounded-full bg-white px-3 py-1 text-ink">
                                        {{ $selectedPackage->duration_minutes }} menit
                                    </span>
                                    <span id="selected-package-max-people" class="rounded-full bg-white px-3 py-1 text-ink">
                                        Maks. {{ $selectedPackage->max_people }} orang
                                    </span>
                                </div>

                                <p
                                    id="selected-package-description"
                                    class="mt-3 text-sm text-ink-soft {{ $selectedPackage->description ? '' : 'hidden' }}"
                                >
                                    {{ $selectedPackage->description }}
                                </p>
                            </div>
                        @endif

                        <div id="change-package-panel" class="space-y-6 {{ $selectedPackage ? 'hidden' : '' }}">
                        <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter jenis layanan">
                            <button
                                type="button"
                                data-service-filter="all"
                                aria-pressed="true"
                                class="btn btn-sm btn-dark"
                            >
                                Semua
                            </button>
                            <button
                                type="button"
                                data-service-filter="studio"
                                aria-pressed="false"
                                class="btn btn-sm btn-secondary"
                            >
                                Sesi di Studio
                            </button>
                            <button
                                type="button"
                                data-service-filter="on_demand"
                                aria-pressed="false"
                                class="btn btn-sm btn-secondary"
                            >
                                On-Demand ke Rumah
                            </button>
                        </div>

                        <div class="space-y-8">
                            @foreach ($services as $service)
                                @php
                                    $isOnDemandService = $service->type === ServiceType::OnDemand;
                                    $activePackages = $service->packages->filter(fn ($pkg) => $pkg->is_active ?? true);
                                @endphp

                                <div class="space-y-4" data-service-group="{{ $service->type->value }}">
                                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-cream-deep pb-3">
                                        <div>
                                            <h3 class="text-sub font-bold text-ink">{{ $service->name }}</h3>
                                            @if ($service->description)
                                                <p class="mt-0.5 text-sm text-ink-soft">{{ $service->description }}</p>
                                            @endif
                                        </div>

                                        <span class="badge {{ $isOnDemandService ? 'badge-info' : 'badge-success' }}">
                                            {{ $service->type->label() }}
                                        </span>
                                    </div>

                                    @if ($activePackages->isEmpty())
                                        <p class="rounded-xl border border-cream-deep bg-cream px-4 py-3 text-sm text-ink-soft">
                                            Belum ada paket aktif untuk layanan ini.
                                        </p>
                                    @else
                                        <div class="grid gap-4 sm:grid-cols-2">
                                            @foreach ($activePackages as $package)
                                                <label
                                                    for="package-{{ $package->id }}"
                                                    class="flex h-full cursor-pointer flex-col rounded-card border-2 border-cream-deep bg-white p-5 transition hover:border-sage-deep has-[:checked]:border-accent has-[:checked]:bg-accent-soft/20 has-[:checked]:shadow-pop"
                                                >
                                                    <div class="flex items-start gap-3">
                                                        <input
                                                            id="package-{{ $package->id }}"
                                                            type="radio"
                                                            name="package_id"
                                                            value="{{ $package->id }}"
                                                            data-service-id="{{ $service->id }}"
                                                            data-service-type="{{ $service->type->value }}"
                                                            data-price="{{ $package->price }}"
                                                            data-name="{{ $package->name }}"
                                                            data-service-name="{{ $service->name }}"
                                                            data-duration="{{ $package->duration_minutes }}"
                                                            data-max-people="{{ $package->max_people }}"
                                                            data-description="{{ $package->description ?? '' }}"
                                                            data-facilities="{{ $package->facilities->pluck('name')->implode('|') }}"
                                                            class="mt-1 size-4 shrink-0 accent-accent"
                                                            @checked((int) $selectedPackageId === $package->id)
                                                            required
                                                        >

                                                        <div class="flex-1">
                                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                                <span class="font-display text-lg font-bold text-ink">
                                                                    {{ $package->name }}
                                                                </span>

                                                                @if ($package->is_featured)
                                                                    <span class="badge badge-danger">Populer</span>
                                                                @endif
                                                            </div>

                                                            <p class="mt-1.5 font-display text-xl font-bold text-accent-deep">
                                                                Rp {{ number_format($package->price, 0, ',', '.') }}
                                                            </p>

                                                            <div class="mt-2 flex flex-wrap gap-2 text-xs font-semibold">
                                                                <span class="rounded-full bg-cream-deep px-2.5 py-1 text-ink">
                                                                    {{ $package->duration_minutes }} menit
                                                                </span>
                                                                <span class="rounded-full bg-cream-deep px-2.5 py-1 text-ink">
                                                                    Maks. {{ $package->max_people }} orang
                                                                </span>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    @if ($package->description)
                                                        <p class="mt-3 pl-7 text-sm text-ink-soft">
                                                            {{ $package->description }}
                                                        </p>
                                                    @endif
                                                </label>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                        </div>

                        @error('package_id')
                            <p class="field-error" role="alert">{{ $message }}</p>
                        @enderror
                    </section>

                    {{-- Bagian 2: Pilih Tanggal & Jam Sesi --}}
                    <section class="card space-y-5" aria-labelledby="heading-pilih-jadwal">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-widest text-sage-deep">Langkah 2</p>
                            <h2 id="heading-pilih-jadwal" class="mt-1 text-heading font-bold text-ink">
                                Pilih Tanggal &amp; Jam Sesi
                            </h2>
                            <p class="mt-1 text-sm text-ink-soft">
                                Jam sesi menyesuaikan layanan dari paket yang Anda pilih.
                            </p>
                        </div>

                        <div class="field max-w-xs">
                            <label for="reservation-date" class="field-label">Tanggal sesi</label>
                            <input
                                id="reservation-date"
                                name="date"
                                type="date"
                                min="{{ today()->toDateString() }}"
                                max="{{ today()->addYears((int) config('studio.booking_horizon_years', 5))->toDateString() }}"
                                value="{{ $selectedDate }}"
                                class="field-input @error('date') field-input-error @enderror"
                                required
                            >
                            <p class="field-hint">Jadwal tersedia mulai hari ini hingga {{ (int) config('studio.booking_horizon_years', 5) }} tahun ke depan.</p>
                            @error('date')
                                <p class="field-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <fieldset class="space-y-3">
                            <legend class="field-label">Jam sesi tersedia</legend>

                            <p
                                id="slots-loading"
                                class="hidden rounded-xl border border-cream-deep bg-cream px-4 py-3 text-sm text-ink-soft"
                                role="status"
                                aria-live="polite"
                            >
                                Memuat daftar jam sesi yang tersedia...
                            </p>

                            <div id="slots-container" class="grid gap-3 sm:grid-cols-2 md:grid-cols-3">
                                @foreach ($initialSlotsCollection as $slot)
                                    @if (is_array($slot) && array_key_exists('selectable', $slot))
                                        @php
                                            $slotId = $slot['id'] ?? '';
                                            $slotTimeRange = $slot['time_range']
                                                ?? (isset($slot['start_time'], $slot['end_time'])
                                                    ? substr((string) $slot['start_time'], 0, 5).' - '.substr((string) $slot['end_time'], 0, 5)
                                                    : '');
                                            $isSelectable = (bool) ($slot['selectable'] ?? false);
                                            $isBooked = (bool) ($slot['is_booked'] ?? false);
                                            $isAvailable = (bool) ($slot['is_available'] ?? true);
                                            $isPast = (bool) ($slot['is_past'] ?? false);
                                            $unavailableLabel = $isBooked
                                                ? 'Penuh'
                                                : (! $isAvailable
                                                    ? 'Tutup'
                                                    : ($isPast ? 'Lewat' : 'Tidak tersedia'));
                                        @endphp

                                        @if ($isSelectable)
                                            <label
                                                for="schedule-{{ $slotId }}"
                                                class="flex cursor-pointer items-center gap-2.5 rounded-xl border-2 border-cream-deep bg-white px-4 py-3 text-sm font-semibold text-ink transition hover:border-sage-deep has-[:checked]:border-accent has-[:checked]:bg-accent-soft/20"
                                            >
                                                <input
                                                    id="schedule-{{ $slotId }}"
                                                    type="radio"
                                                    name="schedule_id"
                                                    value="{{ $slotId }}"
                                                    class="size-4 shrink-0 accent-accent"
                                                    @checked((int) old('schedule_id') === (int) $slotId)
                                                    required
                                                >
                                                <span>{{ $slotTimeRange }}</span>
                                            </label>
                                        @else
                                            <div
                                                aria-disabled="true"
                                                class="flex cursor-not-allowed items-center justify-between gap-2 rounded-xl border-2 border-cream-deep bg-cream px-4 py-3 text-sm font-semibold text-ink-soft opacity-55"
                                            >
                                                <span class="line-through">{{ $slotTimeRange }}</span>
                                                <span class="rounded-full bg-cream-deep px-2 py-0.5 text-[11px] font-bold text-ink-soft">
                                                    {{ $unavailableLabel }}
                                                </span>
                                            </div>
                                        @endif
                                    @else
                                        <label
                                            for="schedule-{{ $slot->id }}"
                                            class="flex cursor-pointer items-center gap-2.5 rounded-xl border-2 border-cream-deep bg-white px-4 py-3 text-sm font-semibold text-ink transition hover:border-sage-deep has-[:checked]:border-accent has-[:checked]:bg-accent-soft/20"
                                        >
                                            <input
                                                id="schedule-{{ $slot->id }}"
                                                type="radio"
                                                name="schedule_id"
                                                value="{{ $slot->id }}"
                                                class="size-4 shrink-0 accent-accent"
                                                @checked((int) old('schedule_id') === $slot->id)
                                                required
                                            >
                                            <span>{{ $slot->time_range }}</span>
                                        </label>
                                    @endif
                                @endforeach
                            </div>

                            <p
                                id="slots-empty"
                                class="{{ $initialSlotsCollection->isEmpty() ? '' : 'hidden' }} rounded-xl border border-cream-deep bg-cream px-4 py-3 text-sm text-ink-soft"
                                role="status"
                                aria-live="polite"
                            >
                                @if ($selectedPackage)
                                    Belum ada slot jam yang tersedia untuk layanan dan tanggal ini. Silakan pilih tanggal lain.
                                @else
                                    Pilih paket layanan terlebih dahulu untuk melihat jam sesi yang tersedia.
                                @endif
                            </p>

                            @error('schedule_id')
                                <p class="field-error" role="alert">{{ $message }}</p>
                            @enderror
                        </fieldset>
                    </section>

                    {{-- Bagian Data Pemesan --}}
                    <section class="card space-y-5" aria-labelledby="heading-data-pemesan">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-widest text-sage-deep">Data Pemesan</p>
                            <h2 id="heading-data-pemesan" class="mt-1 text-heading font-bold text-ink">
                                Informasi Pemesan
                            </h2>
                            <p class="mt-1 text-sm italic text-ink-soft">
                                Tidak perlu membuat akun. Simpan kode booking untuk melacak status reservasi kapan saja.
                            </p>
                            @guest
                                <p class="mt-1.5 text-xs text-ink-soft">
                                    Ingin menyimpan seluruh riwayat reservasi di akun?
                                    <a
                                        href="{{ route('login') }}"
                                        class="font-bold text-sage-deep underline decoration-2 underline-offset-4 hover:text-ink"
                                    >
                                        Masuk ke akun
                                    </a>
                                </p>
                            @endguest
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="field sm:col-span-2">
                                <label for="customer-name" class="field-label">Nama lengkap</label>
                                <input
                                    id="customer-name"
                                    type="text"
                                    name="customer_name"
                                    value="{{ old('customer_name', auth()->user()?->name) }}"
                                    autocomplete="name"
                                    placeholder="Masukkan nama lengkap pemesan"
                                    class="field-input @error('customer_name') field-input-error @enderror"
                                    @required($isGuest)
                                >
                                @error('customer_name')
                                    <p class="field-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="field">
                                <label for="customer-email" class="field-label">Email</label>
                                <input
                                    id="customer-email"
                                    type="email"
                                    name="customer_email"
                                    value="{{ old('customer_email', auth()->user()?->email) }}"
                                    autocomplete="email"
                                    placeholder="nama@email.com"
                                    class="field-input @error('customer_email') field-input-error @enderror"
                                    @required($isGuest)
                                >
                                @error('customer_email')
                                    <p class="field-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="field">
                                <label for="customer-phone" class="field-label">Nomor WhatsApp</label>
                                <input
                                    id="customer-phone"
                                    type="tel"
                                    name="customer_phone"
                                    value="{{ old('customer_phone', auth()->user()?->phone) }}"
                                    autocomplete="tel"
                                    placeholder="08xxxxxxxxxx"
                                    class="field-input @error('customer_phone') field-input-error @enderror"
                                    @required($isGuest)
                                >
                                @error('customer_phone')
                                    <p class="field-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </section>

                    {{-- Bagian 3: Lokasi On-Demand --}}
                    <section
                        id="ondemand-section"
                        class="card space-y-5 {{ $isOnDemandSelected ? '' : 'hidden' }}"
                        aria-labelledby="heading-lokasi-ondemand"
                    >
                        <div>
                            <p class="text-xs font-bold uppercase tracking-widest text-sage-deep">Khusus On-Demand</p>
                            <h2 id="heading-lokasi-ondemand" class="mt-1 text-heading font-bold text-ink">
                                Lokasi On-Demand ke Rumah
                            </h2>
                            <p class="mt-1 text-sm text-ink-soft">
                                Tim kami akan membawa dan memasang perlengkapan self photo di alamat Anda.
                            </p>
                        </div>

                        <div class="field">
                            <label for="ondemand-address" class="field-label">Alamat lengkap</label>
                            <textarea
                                id="ondemand-address"
                                name="address"
                                rows="3"
                                placeholder="Tuliskan nama jalan, nomor rumah, RT/RW, patokan, dan kecamatan..."
                                class="field-input @error('address') field-input-error @enderror"
                                @if ($isOnDemandSelected) required @endif
                            >{{ old('address') }}</textarea>
                            @error('address')
                                <p class="field-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <fieldset class="space-y-3">
                            <legend class="field-label">Zona jarak &amp; tarif transport</legend>

                            <div class="grid gap-3 sm:grid-cols-3">
                                @foreach ($transportZones as $zoneKey => $zone)
                                    <label
                                        for="district-{{ $zoneKey }}"
                                        class="flex cursor-pointer flex-col justify-between gap-2 rounded-xl border-2 border-cream-deep bg-white p-4 transition hover:border-sage-deep has-[:checked]:border-accent has-[:checked]:bg-accent-soft/20"
                                    >
                                        <div class="flex items-start gap-2.5">
                                            <input
                                                id="district-{{ $zoneKey }}"
                                                type="radio"
                                                name="district"
                                                value="{{ $zoneKey }}"
                                                data-fee="{{ $zone['fee'] }}"
                                                class="mt-1 size-4 shrink-0 accent-accent"
                                                @checked(old('district') === $zoneKey)
                                                @if ($isOnDemandSelected) required @endif
                                            >
                                            <div>
                                                <span class="block text-sm font-semibold text-ink">{{ $zone['label'] }}</span>
                                                <span class="mt-0.5 block text-xs text-ink-soft">{{ $zone['description'] }}</span>
                                            </div>
                                        </div>

                                        <span class="pl-6 font-display text-base font-bold text-accent-deep">
                                            Rp {{ number_format($zone['fee'], 0, ',', '.') }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>

                            @error('district')
                                <p class="field-error" role="alert">{{ $message }}</p>
                            @enderror
                        </fieldset>

                        <div class="field">
                            <label for="ondemand-setup-note" class="field-label">
                                Catatan persiapan lokasi <span class="font-normal text-ink-soft">(opsional)</span>
                            </label>
                            <textarea
                                id="ondemand-setup-note"
                                name="setup_note"
                                rows="2"
                                placeholder="Contoh: ruang tamu lantai 2, tersedia colokan listrik, atau info akses parkir..."
                                class="field-input @error('setup_note') field-input-error @enderror"
                            >{{ old('setup_note') }}</textarea>
                            @error('setup_note')
                                <p class="field-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                    </section>

                    {{-- Bagian 4: Pembayaran & Catatan --}}
                    <section class="card space-y-5" aria-labelledby="heading-pembayaran">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-widest text-sage-deep">Pembayaran &amp; Catatan</p>
                            <h2 id="heading-pembayaran" class="mt-1 text-heading font-bold text-ink">
                                Metode Pembayaran
                            </h2>
                            <p class="mt-1 text-sm text-ink-soft">
                                Pembayaran dilakukan penuh satu kali sesuai total tagihan.
                            </p>
                        </div>

                        <fieldset class="space-y-3">
                            <legend class="field-label">Pilih metode pembayaran</legend>

                            <div class="grid gap-3 sm:grid-cols-2">
                                @foreach ($paymentMethods as $method)
                                    @php
                                        $methodHint = $method === PaymentMethod::Qris
                                            ? 'Pindai kode QRIS simulasi demo.'
                                            : 'Transfer ke rekening studio yang tertera.';
                                    @endphp

                                    <label
                                        for="payment-method-{{ $method->value }}"
                                        class="flex cursor-pointer items-start gap-2.5 rounded-xl border-2 border-cream-deep bg-white p-4 transition hover:border-sage-deep has-[:checked]:border-accent has-[:checked]:bg-accent-soft/20"
                                    >
                                        <input
                                            id="payment-method-{{ $method->value }}"
                                            type="radio"
                                            name="payment_method"
                                            value="{{ $method->value }}"
                                            class="mt-1 size-4 shrink-0 accent-accent"
                                            @checked($selectedPaymentMethod === $method->value)
                                            required
                                        >
                                        <div>
                                            <span class="block text-sm font-semibold text-ink">{{ $method->label() }}</span>
                                            <span class="mt-0.5 block text-xs text-ink-soft">{{ $methodHint }}</span>
                                        </div>
                                    </label>
                                @endforeach
                            </div>

                            @error('payment_method')
                                <p class="field-error" role="alert">{{ $message }}</p>
                            @enderror
                        </fieldset>

                        {{-- Panel instruksi pembayaran dinamis --}}
                        <div
                            id="payment-panel-transfer"
                            class="space-y-4 rounded-xl border-2 border-cream-deep bg-cream p-5 {{ $isQrisSelected ? 'hidden' : '' }}"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-xs font-bold uppercase tracking-wider text-sage-deep">Instruksi Transfer Bank</p>
                                <span class="badge badge-info">Mode Simulasi Demo</span>
                            </div>

                            <dl class="space-y-2.5 text-sm">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <dt class="text-ink-soft">Nama Bank</dt>
                                    <dd class="font-semibold text-ink">{{ $bankInfo['bank_name'] }}</dd>
                                </div>
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <dt class="text-ink-soft">Nama Pemilik Rekening</dt>
                                    <dd class="font-semibold text-ink">{{ $bankInfo['bank_account_name'] }}</dd>
                                </div>
                                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-cream-deep pt-2.5">
                                    <dt class="text-ink-soft">Nomor Rekening</dt>
                                    <dd class="flex flex-wrap items-center gap-2">
                                        <span class="rounded-lg border border-cream-deep bg-white px-3 py-1 font-mono text-base font-bold tracking-wider text-ink">
                                            {{ $bankInfo['bank_account_number'] }}
                                        </span>
                                        <button
                                            type="button"
                                            data-copy-text="{{ $bankInfo['bank_account_number'] }}"
                                            class="btn btn-secondary btn-sm"
                                        >
                                            Salin
                                        </button>
                                    </dd>
                                </div>
                                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-cream-deep pt-2.5">
                                    <dt class="text-ink-soft">Nominal Pembayaran</dt>
                                    <dd id="transfer-amount" class="font-display text-lg font-bold text-accent-deep">
                                        Rp {{ number_format($initialTotalPrice, 0, ',', '.') }}
                                    </dd>
                                </div>
                            </dl>
                        </div>

                        <div
                            id="payment-panel-qris"
                            class="space-y-4 rounded-xl border-2 border-cream-deep bg-cream p-5 text-center {{ $isQrisSelected ? '' : 'hidden' }}"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-2 text-left">
                                <p class="text-xs font-bold uppercase tracking-wider text-sage-deep">Instruksi Pembayaran QRIS</p>
                                <span class="badge badge-info">Mode Simulasi Demo</span>
                            </div>

                            <img
                                src="{{ $qrisImageUrl }}"
                                alt="Kode QRIS Simulasi Demo KOKOROOM"
                                class="mx-auto w-56 rounded-xl border border-cream-deep bg-white p-2"
                            >

                            <div class="space-y-1">
                                <p class="text-xs font-semibold uppercase tracking-wider text-ink-soft">Nominal Pembayaran</p>
                                <p id="qris-amount" class="font-display text-xl font-bold text-accent-deep">
                                    Rp {{ number_format($initialTotalPrice, 0, ',', '.') }}
                                </p>
                                <p class="mx-auto max-w-md text-xs text-ink-soft">
                                    Pindai kode QRIS di atas melalui aplikasi e-wallet atau mobile banking (ilustrasi demo &mdash; bukan transaksi sungguhan).
                                </p>
                            </div>
                        </div>

                        <p class="rounded-xl border border-info-ink/20 bg-info-soft px-4 py-3 text-xs text-info-ink">
                            <span class="font-bold">Mode Simulasi Demo:</span> setelah mengajukan reservasi, Anda dapat langsung menekan tombol konfirmasi pembayaran simulasi tanpa menunggu verifikasi manual.
                        </p>

                        <div class="field">
                            <label for="proof-file" class="field-label">
                                Bukti pembayaran <span class="font-normal text-ink-soft">(opsional)</span>
                            </label>
                            <input
                                id="proof-file"
                                name="proof_file"
                                type="file"
                                accept=".jpg,.jpeg,.png"
                                aria-describedby="proof-hint"
                                class="field-input file:mr-4 file:rounded-full file:border-0 file:bg-sage-soft file:px-4 file:py-1.5 file:text-xs file:font-semibold file:text-sage-deep hover:file:bg-sage-deep hover:file:text-white @error('proof_file') field-input-error @enderror"
                            >
                            <p id="proof-hint" class="field-hint">
                                Opsional. Anda dapat mengunggah bukti transfer atau QRIS sekarang (format JPG/PNG, maksimal 2 MB) maupun langsung menggunakan tombol konfirmasi pembayaran simulasi demo setelah reservasi dibuat.
                            </p>
                            @error('proof_file')
                                <p class="field-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="field">
                            <label for="customer-note" class="field-label">
                                Catatan tambahan <span class="font-normal text-ink-soft">(opsional)</span>
                            </label>
                            <textarea
                                id="customer-note"
                                name="customer_note"
                                rows="3"
                                placeholder="Contoh: preferensi warna backdrop atau catatan khusus lainnya..."
                                class="field-input @error('customer_note') field-input-error @enderror"
                            >{{ old('customer_note') }}</textarea>
                            @error('customer_note')
                                <p class="field-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                    </section>
                </div>

                {{-- Panel Kanan (Sticky): Ringkasan Biaya --}}
                <aside aria-labelledby="heading-ringkasan" class="lg:col-span-4 lg:sticky lg:top-24">
                    <x-card :featured="true" class="space-y-5">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-widest text-sage-deep">Ringkasan Biaya</p>
                            <h2 id="heading-ringkasan" class="mt-1 text-sub font-bold text-ink">Detail Tagihan</h2>
                        </div>

                        <dl class="space-y-3 border-t border-cream-deep pt-4 text-sm">
                            <div class="flex items-start justify-between gap-4">
                                <dt class="text-ink-soft">Layanan</dt>
                                <dd id="summary-service" class="text-right font-semibold text-ink">
                                    {{ $selectedService?->name ?? 'Belum dipilih' }}
                                </dd>
                            </div>

                            <div class="flex items-start justify-between gap-4">
                                <dt class="text-ink-soft">Paket</dt>
                                <dd id="summary-package" class="text-right font-semibold text-ink">
                                    {{ $selectedPackage?->name ?? 'Belum dipilih' }}
                                </dd>
                            </div>

                            <div class="flex items-start justify-between gap-4">
                                <dt class="text-ink-soft">Harga paket</dt>
                                <dd id="summary-package-price" class="text-right font-semibold text-ink">
                                    Rp {{ number_format($initialPackagePrice, 0, ',', '.') }}
                                </dd>
                            </div>

                            <div class="flex items-start justify-between gap-4">
                                <dt class="text-ink-soft">Biaya transport</dt>
                                <dd id="summary-transport-fee" class="text-right font-semibold text-ink">
                                    Rp {{ number_format($initialTransportFee, 0, ',', '.') }}
                                </dd>
                            </div>
                        </dl>

                        @php
                            $initialFacilities = $selectedPackage?->facilities ?? collect();
                        @endphp
                        <div
                            id="summary-facilities-wrap"
                            class="border-t border-cream-deep pt-4 {{ $initialFacilities->isEmpty() ? 'hidden' : '' }}"
                        >
                            <p class="text-xs font-bold uppercase tracking-wider text-sage-deep">Yang Anda dapatkan</p>
                            <ul id="summary-facilities" class="mt-2 space-y-1 text-xs text-ink-soft">
                                @foreach ($initialFacilities as $facility)
                                    <li class="flex items-start gap-2">
                                        <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-sage-deep" aria-hidden="true"></span>
                                        <span>{{ $facility->name }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="flex items-baseline justify-between gap-4 border-t-2 border-cream-deep pt-4">
                            <span class="font-semibold text-ink">Total Tagihan</span>
                            <span id="summary-total" class="font-display text-2xl font-bold text-accent-deep">
                                Rp {{ number_format($initialTotalPrice, 0, ',', '.') }}
                            </span>
                        </div>

                        <p class="text-xs text-ink-soft">
                            Total akhir dihitung dan diverifikasi oleh sistem di server saat pengajuan dikirim.
                        </p>

                        <x-button
                            type="submit"
                            variant="primary"
                            class="w-full"
                            data-loading-text="Mengajukan reservasi..."
                        >
                            Ajukan Reservasi
                        </x-button>
                    </x-card>
                </aside>
            </form>
        @endif
    </div>
@endsection
