@extends('layouts.app')

@section('title', 'Detail Reservasi '.$reservation->code)

@php
    use App\Enums\PaymentMethod;
    use App\Enums\PaymentStatus;
    use App\Enums\ReservationStatus;

    $orderedPayments = $reservation->payments->sortByDesc('id');
    $latestPayment = $orderedPayments->first();
    $hasPaidPayment = $orderedPayments->contains(
        fn ($payment) => $payment->status === PaymentStatus::Paid
    );
    $isLatestRejected = $latestPayment?->status === PaymentStatus::Rejected;
    $canUploadProof = $reservation->status !== ReservationStatus::Cancelled && ! $hasPaidPayment;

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
    $defaultProofMethod = old('payment_method', $latestPayment?->method?->value ?? PaymentMethod::Transfer->value);
    if (! in_array($defaultProofMethod, [PaymentMethod::Transfer->value, PaymentMethod::Qris->value], true)) {
        $defaultProofMethod = PaymentMethod::Transfer->value;
    }

    $maskEmail = static function (?string $email): string {
        if (blank($email) || ! str_contains($email, '@')) {
            return '-';
        }

        [$local, $domain] = explode('@', $email, 2);
        $visible = mb_substr($local, 0, min(2, mb_strlen($local)));

        return $visible.str_repeat('*', max(2, mb_strlen($local) - mb_strlen($visible))).'@'.$domain;
    };

    $maskPhone = static function (?string $phone): string {
        if (blank($phone)) {
            return '-';
        }

        $trimmed = trim($phone);
        $length = mb_strlen($trimmed);

        if ($length <= 4) {
            return str_repeat('*', $length);
        }

        $prefix = mb_substr($trimmed, 0, min(4, $length - 2));
        $suffix = mb_substr($trimmed, -2);

        return $prefix.str_repeat('*', max(2, $length - mb_strlen($prefix) - mb_strlen($suffix))).$suffix;
    };

    $maskedEmail = $maskEmail($reservation->displayCustomerEmail());
    $maskedPhone = $maskPhone($reservation->displayCustomerPhone());
    $canViewProofFile = auth()->check() && (auth()->user()->isAdmin() || $reservation->user_id === auth()->id());

    $studioAddress = $studioAddress ?? '';
    $arrivalPolicy = $arrivalPolicy ?? 'Wajib hadir minimal 15 menit sebelum jadwal sesi dimulai.';
    $resultFiles = $reservation->relationLoaded('resultFiles')
        ? $reservation->resultFiles
        : collect();
    $showNextSteps = $hasPaidPayment || in_array($reservation->status, [ReservationStatus::Confirmed, ReservationStatus::Completed], true);

    $formatFileSize = static function (?int $bytes): string {
        $bytes = max(0, (int) $bytes);

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1, ',', '.').' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1, ',', '.').' KB';
        }

        return $bytes.' B';
    };
@endphp

@section('content')
    <div class="mx-auto max-w-4xl space-y-6 px-4 py-12 sm:px-6 md:py-16">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-sage-deep">Pelacakan Reservasi</p>
                <h1 class="mt-1 text-3xl font-bold text-ink sm:text-title">Detail Reservasi</h1>
            </div>

            <div class="flex flex-wrap gap-2">
                <x-button :href="route('reservations.track')" variant="secondary" size="sm">
                    Lacak kode lain
                </x-button>
                <x-button :href="route('home')" variant="ghost" size="sm">
                    Beranda
                </x-button>
            </div>
        </div>

        @if ($errors->any())
            <x-alert type="error" :dismissible="false">
                <p class="font-bold">Terjadi kendala pada permintaan pembayaran:</p>
                <ul class="mt-1.5 list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        @if ($hasPaidPayment)
            <div class="flex flex-col gap-3 rounded-xl border-2 border-ok-ink/30 bg-ok-soft p-5 text-ok-ink sm:flex-row sm:items-start sm:gap-4" role="status">
                <div class="flex size-10 shrink-0 items-center justify-center rounded-full bg-white/80 text-ok-ink">
                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M20 6 9 17l-5-5" />
                    </svg>
                </div>
                <div class="space-y-1">
                    <h2 class="font-display text-lg font-bold text-ok-ink">
                        Pembayaran Berhasil &mdash; Reservasi Dikonfirmasi
                    </h2>
                    <p class="text-sm text-ok-ink/90">
                        Kode booking <strong class="font-mono">{{ $reservation->code }}</strong> telah lunas dan siap untuk sesi foto Anda.
                    </p>
                    <p class="text-xs font-semibold text-ok-ink/85">
                        {{ $reservation->schedule?->date?->translatedFormat('l, d F Y') ?? '-' }}
                        @if ($reservation->schedule?->time_range)
                            &bull; {{ $reservation->schedule->time_range }}
                        @endif
                    </p>
                </div>
            </div>
        @endif

        @if ($showNextSteps)
            @if ($reservation->isStudio())
                <section
                    class="rounded-card border-2 border-ok-ink/30 bg-paper p-6 space-y-4"
                    aria-labelledby="next-steps-studio-heading"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="space-y-1">
                            <p class="text-xs font-bold uppercase tracking-widest text-ok-ink">Panduan Langkah Selanjutnya</p>
                            <h2 id="next-steps-studio-heading" class="font-display text-xl font-bold text-ink">
                                Persiapan Sesi di Studio
                            </h2>
                        </div>
                        <span class="badge badge-success">Studio</span>
                    </div>

                    <div class="rounded-xl border-2 border-warn-ink/25 bg-warn-soft p-4 text-sm text-warn-ink">
                        <p class="font-bold">
                            Wajib datang minimal 15 menit sebelum jadwal booking dimulai.
                        </p>
                        @if (filled($arrivalPolicy))
                            <p class="mt-1 text-xs leading-relaxed text-warn-ink/90">
                                {{ $arrivalPolicy }}
                            </p>
                        @endif
                    </div>

                    @if (filled($studioAddress))
                        <div class="rounded-xl border border-cream-deep bg-cream p-4 text-sm">
                            <p class="text-xs font-bold uppercase tracking-wider text-sage-deep">Alamat Studio</p>
                            <p class="mt-1 font-semibold text-ink">{{ $studioAddress }}</p>
                        </div>
                    @endif

                    <p class="text-sm text-ink-soft">
                        Setelah sesi selesai, tautan aman untuk mengunduh hasil foto Anda akan dikirimkan ke email pemesan yang terdaftar.
                    </p>
                </section>
            @elseif ($reservation->isOnDemand())
                <section
                    class="rounded-card border-2 border-info-ink/30 bg-paper p-6 space-y-4"
                    aria-labelledby="next-steps-ondemand-heading"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="space-y-1">
                            <p class="text-xs font-bold uppercase tracking-widest text-info-ink">Panduan Langkah Selanjutnya</p>
                            <h2 id="next-steps-ondemand-heading" class="font-display text-xl font-bold text-ink">
                                Koordinasi Sesi On-Demand
                            </h2>
                        </div>
                        <span class="badge badge-info">On-Demand</span>
                    </div>

                    <div class="rounded-xl border border-info-ink/20 bg-info-soft p-4 text-sm text-info-ink">
                        <p class="font-semibold">
                            Tim KOKOROOM hanya datang untuk membawa dan memasang peralatan self photo (<strong class="font-bold">bukan fotografer</strong>). Seluruh sesi berlangsung mandiri sesuai konsep self photo.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-cream-deep bg-cream p-4">
                        <div class="space-y-1 text-sm">
                            <p class="font-bold text-ink">Bagikan Live Location ke Admin</p>
                            <p class="text-xs text-ink-soft">
                                Hubungi admin via WhatsApp untuk konfirmasi lokasi dan pengiriman live location menjelang jadwal sesi.
                            </p>
                        </div>

                        <a
                            href="{{ $reservation->whatsappAdminUrl() }}"
                            target="_blank"
                            rel="noopener"
                            class="btn border-ok-ink bg-ok-ink text-white hover:border-ink hover:bg-ink"
                        >
                            <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z" />
                            </svg>
                            <span>Hubungi Admin via WhatsApp &amp; Bagikan Live Location</span>
                        </a>
                    </div>

                    <p class="text-sm text-ink-soft">
                        Hasil foto sesi On-Demand akan dikirimkan melalui WhatsApp setelah sesi selesai.
                    </p>
                </section>
            @endif
        @endif

        @if ($resultFiles->isNotEmpty())
            <x-card class="space-y-4 bg-paper">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-widest text-sage-deep">Arsip Digital</p>
                        <h2 class="mt-0.5 font-display text-xl font-bold text-ink">Hasil Foto Sesi</h2>
                    </div>
                    <span class="badge badge-success">{{ $resultFiles->count() }} file tersedia</span>
                </div>

                <p class="text-xs text-ink-soft">
                    Gunakan tombol unduh di bawah ini untuk mengambil hasil foto melalui tautan aman yang bersifat sementara.
                </p>

                <ul class="space-y-2.5">
                    @foreach ($resultFiles as $file)
                        <li class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-cream-deep bg-white px-4 py-3 text-sm">
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-semibold text-ink">{{ $file->original_name }}</p>
                                <p class="text-xs text-ink-soft">{{ $formatFileSize($file->file_size) }}</p>
                            </div>

                            <a
                                href="{{ $file->signedDownloadUrl() }}"
                                class="btn btn-dark btn-sm shrink-0"
                            >
                                Unduh Aman
                            </a>
                        </li>
                    @endforeach
                </ul>
            </x-card>
        @endif

        <x-card :featured="true" class="space-y-6 bg-paper">
            {{-- Header Kode Booking & Status --}}
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-cream-deep pb-5">
                <div class="space-y-2">
                    <p class="text-xs font-bold uppercase tracking-wider text-ink-soft">Kode Booking</p>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="rounded-xl border-2 border-cream-deep bg-cream px-4 py-1.5 font-mono text-2xl font-bold tracking-wider text-ink sm:text-3xl">
                            {{ $reservation->code }}
                        </span>
                        <x-status-badge :status="$reservation->status" />
                        @if ($reservation->isStudio())
                            <span class="badge badge-success">Studio</span>
                        @elseif ($reservation->isOnDemand())
                            <span class="badge badge-info">On-Demand</span>
                        @endif
                        @if ($reservation->isGuestBooking())
                            <span class="badge badge-neutral">Tamu</span>
                        @endif
                    </div>
                </div>

                <div class="text-left sm:text-right">
                    <p class="text-xs font-bold uppercase tracking-wider text-ink-soft">Total Tagihan</p>
                    <p class="mt-1 font-display text-2xl font-bold text-accent-deep sm:text-3xl">
                        Rp {{ number_format($reservation->total_price, 0, ',', '.') }}
                    </p>
                </div>
            </div>

            {{-- Info Pemesan & Detail Sesi --}}
            <div class="grid gap-6 md:grid-cols-2">
                <div class="space-y-3 rounded-xl border border-cream-deep bg-cream p-5">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-sage-deep">Informasi Pemesan</h2>
                    <dl class="space-y-2 text-sm">
                        <div class="flex justify-between gap-3">
                            <dt class="text-ink-soft">Nama</dt>
                            <dd class="text-right font-semibold text-ink">{{ $reservation->displayCustomerName() }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-ink-soft">Email</dt>
                            <dd class="text-right font-mono text-xs font-semibold text-ink">{{ $maskedEmail }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-ink-soft">WhatsApp</dt>
                            <dd class="text-right font-mono text-xs font-semibold text-ink">{{ $maskedPhone }}</dd>
                        </div>
                    </dl>
                </div>

                <div class="space-y-3 rounded-xl border border-cream-deep bg-cream p-5">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-sage-deep">Detail Sesi</h2>
                    <dl class="space-y-2 text-sm">
                        <div class="flex justify-between gap-3">
                            <dt class="text-ink-soft">Layanan</dt>
                            <dd class="text-right font-semibold text-ink">{{ $reservation->package?->service?->name ?? 'Self Photo' }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-ink-soft">Paket</dt>
                            <dd class="text-right font-semibold text-ink">{{ $reservation->package?->name ?? 'Paket' }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-ink-soft">Tanggal</dt>
                            <dd class="text-right font-semibold text-ink">
                                {{ $reservation->schedule?->date?->translatedFormat('l, d F Y') ?? '-' }}
                            </dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-ink-soft">Jam sesi</dt>
                            <dd class="text-right font-semibold text-sage-deep">
                                {{ $reservation->schedule?->time_range ?? '-' }}
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>

            {{-- Detail Lokasi On-Demand & Catatan Pelanggan --}}
            @if ($reservation->location || filled($reservation->customer_note))
                <div class="grid gap-4 rounded-xl border border-cream-deep bg-cream p-5 md:grid-cols-2">
                    @if ($reservation->location)
                        <div class="space-y-1.5 text-sm">
                            <h2 class="text-xs font-bold uppercase tracking-wider text-sage-deep">Lokasi On-Demand</h2>
                            <p class="font-semibold text-ink">{{ $reservation->location->address }}</p>
                            <p class="text-xs text-ink-soft">
                                Zona: <strong class="text-ink">{{ $reservation->location->zone_label ?? $reservation->location->district }}</strong>
                                &bull; Tarif transport:
                                <strong class="text-ink">Rp {{ number_format($reservation->location->transport_fee, 0, ',', '.') }}</strong>
                            </p>
                            @if (filled($reservation->location->setup_note))
                                <p class="text-xs text-ink-soft">
                                    Catatan persiapan: {{ $reservation->location->setup_note }}
                                </p>
                            @endif
                        </div>
                    @endif

                    @if (filled($reservation->customer_note))
                        <div class="space-y-1 text-sm">
                            <h2 class="text-xs font-bold uppercase tracking-wider text-sage-deep">Catatan Pelanggan</h2>
                            <p class="text-ink-soft">{{ $reservation->customer_note }}</p>
                        </div>
                    @endif
                </div>
            @endif

            {{-- Riwayat & Status Pembayaran --}}
            <section class="space-y-4 border-t border-cream-deep pt-5" aria-labelledby="track-payments-heading">
                <h2 id="track-payments-heading" class="text-xs font-bold uppercase tracking-wider text-sage-deep">
                    Riwayat &amp; Status Pembayaran
                </h2>

                @if ($orderedPayments->isEmpty())
                    <p class="rounded-xl border border-cream-deep bg-cream px-4 py-3 text-sm text-ink-soft">
                        Belum ada catatan pembayaran untuk reservasi ini.
                    </p>
                @else
                    <ul class="space-y-3">
                        @foreach ($orderedPayments as $payment)
                            <li class="space-y-2 rounded-xl border border-cream-deep bg-white p-4 text-sm">
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <div class="flex flex-wrap items-center gap-2.5">
                                        <span class="font-semibold text-ink">{{ $payment->method?->label() ?? $payment->method }}</span>
                                        <span class="text-ink-soft" aria-hidden="true">&bull;</span>
                                        <span class="font-bold text-ink">
                                            Rp {{ number_format($payment->amount, 0, ',', '.') }}
                                        </span>
                                        <x-status-badge :status="$payment->status" />
                                        @if ($payment->paid_at)
                                            <span class="text-xs text-ink-soft">
                                                Diverifikasi {{ $payment->paid_at->translatedFormat('d M Y, H:i') }}
                                            </span>
                                        @endif
                                    </div>

                                    <div>
                                        @if (filled($payment->proof_file))
                                            @if ($canViewProofFile)
                                                <a
                                                    href="{{ route('reservations.payment-proof.show', [$reservation, $payment]) }}"
                                                    target="_blank"
                                                    rel="noopener"
                                                    class="text-xs font-bold text-sage-deep underline decoration-2 underline-offset-4 hover:text-ink"
                                                >
                                                    Lihat bukti
                                                </a>
                                            @else
                                                <span class="text-xs font-semibold text-ok-ink">Bukti sudah diunggah</span>
                                            @endif
                                        @else
                                            <span class="text-xs text-ink-soft">Tanpa bukti unggahan</span>
                                        @endif
                                    </div>
                                </div>

                                @if ($payment->status === PaymentStatus::Rejected && filled($payment->rejection_reason))
                                    <p class="rounded-lg border border-accent-deep/20 bg-accent-soft px-3 py-2 text-xs text-accent-deep">
                                        <span class="font-bold">Alasan penolakan:</span> {{ $payment->rejection_reason }}
                                    </p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if ($canUploadProof)
                    <div class="space-y-5 rounded-xl border-2 border-accent/30 bg-cream p-5">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <h3 class="font-display text-lg font-bold text-ink">
                                    Instruksi Pembayaran &amp; Konfirmasi Simulasi
                                </h3>
                                <p class="mt-0.5 text-xs text-ink-soft">
                                    Selesaikan pembayaran melalui Transfer Bank atau QRIS, lalu tekan tombol konfirmasi simulasi di bawah ini.
                                </p>
                            </div>
                            <span class="badge badge-info">Mode Simulasi Demo UAS</span>
                        </div>

                        <div class="grid gap-4 md:grid-cols-2">
                            {{-- Kolom Transfer Bank --}}
                            <div class="space-y-3 rounded-xl border border-cream-deep bg-white p-4">
                                <p class="text-xs font-bold uppercase tracking-wider text-sage-deep">Transfer Bank</p>
                                <dl class="space-y-2 text-sm">
                                    <div class="flex items-center justify-between gap-2">
                                        <dt class="text-ink-soft">Bank</dt>
                                        <dd class="font-semibold text-ink">{{ $bankInfo['bank_name'] }}</dd>
                                    </div>
                                    <div class="flex items-center justify-between gap-2">
                                        <dt class="text-ink-soft">Atas nama</dt>
                                        <dd class="text-right font-semibold text-ink">{{ $bankInfo['bank_account_name'] }}</dd>
                                    </div>
                                    <div class="space-y-1.5 border-t border-cream-deep pt-2">
                                        <dt class="text-xs text-ink-soft">Nomor Rekening</dt>
                                        <dd class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="font-mono text-base font-bold tracking-wider text-ink">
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
                                    <div class="flex items-center justify-between gap-2 border-t border-cream-deep pt-2">
                                        <dt class="text-ink-soft">Nominal</dt>
                                        <dd class="font-display text-base font-bold text-accent-deep">
                                            Rp {{ number_format($reservation->total_price, 0, ',', '.') }}
                                        </dd>
                                    </div>
                                </dl>
                            </div>

                            {{-- Kolom QRIS --}}
                            <div class="flex flex-col items-center justify-between gap-3 rounded-xl border border-cream-deep bg-white p-4 text-center">
                                <p class="self-start text-xs font-bold uppercase tracking-wider text-sage-deep">QRIS</p>
                                <img
                                    src="{{ $qrisImageUrl }}"
                                    alt="Kode QRIS Simulasi Demo KOKOROOM"
                                    class="mx-auto w-44 rounded-xl border border-cream-deep bg-white p-2"
                                >
                                <div class="space-y-0.5">
                                    <p class="text-xs text-ink-soft">Nominal pembayaran</p>
                                    <p class="font-display text-base font-bold text-accent-deep">
                                        Rp {{ number_format($reservation->total_price, 0, ',', '.') }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <p class="rounded-lg border border-info-ink/20 bg-info-soft px-3.5 py-2.5 text-xs text-info-ink">
                            <span class="font-bold">Catatan Demo:</span> Ini adalah <span class="font-semibold">Mode Simulasi Demo UAS</span>, bukan transaksi uang sungguhan. Menekan tombol di bawah langsung menandai pembayaran lunas dan mengonfirmasi reservasi.
                        </p>

                        <form
                            method="POST"
                            action="{{ route('reservations.payment.simulate', $reservation->tracking_token) }}"
                            data-loading
                            class="space-y-4 rounded-xl border border-cream-deep bg-white p-4"
                        >
                            @csrf

                            <fieldset class="space-y-2">
                                <legend class="field-label text-xs uppercase tracking-wider text-ink-soft">Pilih metode yang dibayarkan</legend>
                                <div class="grid gap-2.5 sm:grid-cols-2">
                                    @foreach ($paymentMethods as $method)
                                        <label
                                            for="simulate-method-{{ $method->value }}"
                                            class="flex cursor-pointer items-center gap-2.5 rounded-xl border-2 border-cream-deep bg-cream px-3.5 py-2.5 text-sm font-semibold text-ink transition hover:border-sage-deep has-[:checked]:border-accent has-[:checked]:bg-accent-soft/20"
                                        >
                                            <input
                                                id="simulate-method-{{ $method->value }}"
                                                type="radio"
                                                name="payment_method"
                                                value="{{ $method->value }}"
                                                class="size-4 shrink-0 accent-accent"
                                                @checked($defaultProofMethod === $method->value)
                                                required
                                            >
                                            <span>{{ $method->label() }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>

                            <x-button
                                type="submit"
                                variant="primary"
                                class="w-full"
                                data-loading-text="Mengonfirmasi pembayaran..."
                            >
                                Konfirmasi Pembayaran Sekarang (Simulasi Demo)
                            </x-button>
                        </form>

                        <details
                            class="rounded-xl border border-dashed border-sage/50 bg-white/70 p-4"
                            @if ($errors->has('proof_file')) open @endif
                        >
                            <summary class="cursor-pointer select-none text-sm font-semibold text-ink hover:text-sage-deep">
                                Opsional: unggah bukti pembayaran manual
                            </summary>

                            <form
                                method="POST"
                                action="{{ route('reservations.track.payment-proof.store', $reservation->tracking_token) }}"
                                enctype="multipart/form-data"
                                data-loading
                                class="mt-4 space-y-4 border-t border-cream-deep pt-4"
                            >
                                @csrf

                                <p class="text-xs text-ink-soft">
                                    @if ($isLatestRejected)
                                        Pembayaran sebelumnya ditolak. Silakan unggah ulang bukti pembayaran yang valid (JPG/PNG, maksimal 2 MB).
                                    @else
                                        Jika Anda ingin melampirkan bukti pembayaran untuk verifikasi manual admin, unggah file JPG/PNG maksimal 2 MB di bawah ini.
                                    @endif
                                </p>

                                <div class="grid gap-4 md:grid-cols-12 md:items-end">
                                    <div class="field md:col-span-4">
                                        <label for="track-proof-method" class="field-label">Metode pembayaran</label>
                                        <select
                                            id="track-proof-method"
                                            name="payment_method"
                                            class="field-input @error('payment_method') field-input-error @enderror"
                                            required
                                        >
                                            @foreach ($paymentMethods as $method)
                                                <option value="{{ $method->value }}" @selected($defaultProofMethod === $method->value)>
                                                    {{ $method->label() }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="field md:col-span-5">
                                        <label for="track-proof-file" class="field-label">File bukti (JPG/PNG, maks. 2 MB)</label>
                                        <input
                                            id="track-proof-file"
                                            name="proof_file"
                                            type="file"
                                            accept=".jpg,.jpeg,.png"
                                            class="field-input file:mr-3 file:rounded-full file:border-0 file:bg-sage-soft file:px-3 file:py-1 file:text-xs file:font-semibold file:text-sage-deep @error('proof_file') field-input-error @enderror"
                                            required
                                        >
                                    </div>

                                    <div class="md:col-span-3">
                                        <x-button
                                            type="submit"
                                            variant="dark"
                                            size="sm"
                                            class="w-full"
                                            data-loading-text="Mengunggah..."
                                        >
                                            Kirim Bukti
                                        </x-button>
                                    </div>
                                </div>
                            </form>
                        </details>
                    </div>
                @endif
            </section>
        </x-card>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
            <x-button :href="route('reservations.track')" variant="secondary" size="sm">
                &larr; Kembali ke Lacak
            </x-button>
            <x-button :href="route('home')" variant="dark" size="sm">
                Kembali ke Beranda
            </x-button>
        </div>
    </div>
@endsection
