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

    $paymentMethods = $paymentMethods ?? PaymentMethod::cases();
    $defaultProofMethod = old('payment_method', $latestPayment?->method?->value ?? PaymentMethod::Transfer->value);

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
                <p class="font-bold">Gagal mengunggah bukti pembayaran:</p>
                <ul class="mt-1.5 list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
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
                    <form
                        method="POST"
                        action="{{ route('reservations.track.payment-proof.store', $reservation->tracking_token) }}"
                        enctype="multipart/form-data"
                        data-loading
                        class="space-y-4 rounded-xl border-2 border-dashed border-sage/50 bg-cream p-5"
                    >
                        @csrf

                        <div>
                            <p class="text-sm font-bold text-ink">
                                {{ $isLatestRejected ? 'Unggah ulang bukti pembayaran' : 'Unggah bukti pembayaran' }}
                            </p>
                            <p class="mt-0.5 text-xs text-ink-soft">
                                @if ($isLatestRejected)
                                    Pembayaran sebelumnya ditolak. Silakan unggah ulang bukti pembayaran yang valid (JPG/PNG, maksimal 2 MB).
                                @else
                                    Lengkapi atau perbarui bukti pembayaran Anda agar segera diverifikasi oleh admin (JPG/PNG, maksimal 2 MB).
                                @endif
                            </p>
                        </div>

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
