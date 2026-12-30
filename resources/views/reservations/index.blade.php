@extends('layouts.app')

@section('title', 'Riwayat Reservasi')

@php
    use App\Enums\PaymentMethod;
    use App\Enums\PaymentStatus;
    use App\Enums\ReservationStatus;

    $paymentMethods = array_values(array_filter(
        $paymentMethods ?? PaymentMethod::cases(),
        fn (PaymentMethod $method): bool => in_array($method, [PaymentMethod::Transfer, PaymentMethod::Qris], true)
    ));
    $studioAddress = $studioAddress ?? '';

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
    <div class="mx-auto max-w-6xl space-y-8 px-4 py-12 sm:px-6 md:py-16">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-sage-deep">Akun Pelanggan</p>
                <h1 class="mt-2 text-4xl font-bold text-ink sm:text-title">Riwayat Reservasi</h1>
                <p class="mt-2 max-w-2xl text-ink-soft">
                    Pantau status reservasi, riwayat pembayaran, unggah bukti bayar, dan berikan ulasan setelah sesi selesai.
                </p>
            </div>

            <x-button :href="route('reservations.create')" variant="primary">
                Pesan sesi baru
            </x-button>
        </header>

        @if ($errors->any())
            <x-alert type="error" :dismissible="false">
                <p class="font-bold">Terdapat kendala pada pengisian formulir:</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        @if ($reservations->isEmpty())
            <x-card class="py-12 text-center">
                <h2 class="text-sub font-bold text-ink">Belum ada riwayat reservasi</h2>
                <p class="mx-auto mt-2 max-w-md text-sm text-ink-soft">
                    Kamu belum pernah memesan sesi self photo. Yuk pilih paket studio atau On-Demand ke rumah dan abadikan momenmu sendiri.
                </p>
                <div class="mt-6 flex flex-wrap justify-center gap-3">
                    <x-button :href="route('reservations.create')" variant="primary" size="sm">
                        Pesan sesi baru
                    </x-button>
                    <x-button :href="route('services.index')" variant="secondary" size="sm">
                        Lihat layanan &amp; paket
                    </x-button>
                </div>
            </x-card>
        @else
            <div class="space-y-6">
                @foreach ($reservations as $reservation)
                    @php
                        $orderedPayments = $reservation->payments->sortByDesc('id');
                        $latestPayment = $orderedPayments->first();
                        $hasPaidPayment = $orderedPayments->contains(
                            fn ($payment) => $payment->status === PaymentStatus::Paid
                        );
                        $hasUploadedProof = $orderedPayments->contains(
                            fn ($payment) => filled($payment->proof_file)
                        );
                        $isLatestRejected = $latestPayment?->status === PaymentStatus::Rejected;
                        $canUploadProof = $reservation->status !== ReservationStatus::Cancelled
                            && ! $hasPaidPayment
                            && (! $hasUploadedProof || $isLatestRejected);

                        $defaultProofMethod = $latestPayment?->method?->value ?? PaymentMethod::Transfer->value;
                        if (! in_array($defaultProofMethod, [PaymentMethod::Transfer->value, PaymentMethod::Qris->value], true)) {
                            $defaultProofMethod = PaymentMethod::Transfer->value;
                        }
                        $canSimulatePayment = $reservation->status !== ReservationStatus::Cancelled
                            && ! $hasPaidPayment
                            && filled($reservation->tracking_token);
                        $resultFiles = $reservation->relationLoaded('resultFiles')
                            ? $reservation->resultFiles
                            : collect();
                        $showNextSteps = $hasPaidPayment || in_array($reservation->status, [ReservationStatus::Confirmed, ReservationStatus::Completed], true);
                    @endphp

                    <article class="card space-y-6" aria-labelledby="reservation-heading-{{ $reservation->id }}">
                        {{-- Header Kartu Reservasi --}}
                        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-cream-deep pb-4">
                            <div>
                                <div class="flex flex-wrap items-center gap-2.5">
                                    <span class="rounded-full bg-cream-deep px-3 py-1 font-mono text-xs font-bold text-ink">
                                        {{ $reservation->code }}
                                    </span>
                                    <x-status-badge :status="$reservation->status" />
                                    @if ($reservation->isStudio())
                                        <span class="badge badge-success">Studio</span>
                                    @elseif ($reservation->isOnDemand())
                                        <span class="badge badge-info">On-Demand</span>
                                    @endif
                                </div>

                                <h2 id="reservation-heading-{{ $reservation->id }}" class="mt-3 text-sub font-bold text-ink">
                                    {{ $reservation->package?->service?->name ?? 'Self Photo' }} &mdash; {{ $reservation->package?->name ?? 'Paket' }}
                                </h2>

                                @if ($reservation->schedule)
                                    <p class="mt-1 text-sm font-semibold text-sage-deep">
                                        {{ $reservation->schedule->date->translatedFormat('d M Y') }} &bull; {{ $reservation->schedule->time_range }}
                                    </p>
                                @endif
                            </div>

                            <div class="text-left sm:text-right">
                                <p class="text-xs font-bold uppercase tracking-wider text-ink-soft">Total Tagihan</p>
                                <p class="mt-1 font-display text-2xl font-bold text-accent-deep">
                                    Rp {{ number_format($reservation->total_price, 0, ',', '.') }}
                                </p>
                            </div>
                        </div>

                        {{-- Panduan Pasca-Bayar (Studio vs On-Demand) --}}
                        @if ($showNextSteps)
                            @if ($reservation->isStudio())
                                <div class="rounded-xl border-2 border-warn-ink/25 bg-warn-soft p-4 text-sm text-warn-ink space-y-1.5">
                                    <p class="font-bold">
                                        Panduan Sesi Studio: Wajib hadir minimal 15 menit sebelum jadwal dimulai.
                                    </p>
                                    @if (filled($studioAddress))
                                        <p class="text-xs text-warn-ink/90">
                                            <span class="font-bold">Alamat Studio:</span> {{ $studioAddress }}
                                        </p>
                                    @endif
                                </div>
                            @elseif ($reservation->isOnDemand())
                                <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-info-ink/25 bg-info-soft p-4 text-sm text-info-ink">
                                    <div class="space-y-1">
                                        <p class="font-bold">Panduan Sesi On-Demand</p>
                                        <p class="text-xs text-info-ink/90">
                                            Tim hanya datang membawa &amp; memasang peralatan self photo (bukan fotografer). Hasil foto dikirim melalui WhatsApp setelah sesi selesai.
                                        </p>
                                    </div>
                                    <a
                                        href="{{ $reservation->whatsappAdminUrl() }}"
                                        target="_blank"
                                        rel="noopener"
                                        class="btn btn-sm border-ok-ink bg-ok-ink text-white hover:border-ink hover:bg-ink"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z" />
                                        </svg>
                                        <span>Koordinasi &amp; Live Location via WhatsApp</span>
                                    </a>
                                </div>
                            @endif
                        @endif

                        {{-- Hasil Foto Sesi --}}
                        @if ($resultFiles->isNotEmpty())
                            <section class="space-y-3 border-t border-cream-deep pt-4" aria-labelledby="results-heading-{{ $reservation->id }}">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <h3 id="results-heading-{{ $reservation->id }}" class="text-sm font-bold uppercase tracking-wider text-sage-deep">
                                        Hasil Foto Sesi
                                    </h3>
                                    <span class="badge badge-success">{{ $resultFiles->count() }} file tersedia</span>
                                </div>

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
                            </section>
                        @endif

                        {{-- Detail Lokasi On-Demand & Catatan Pelanggan --}}
                        @if ($reservation->location || filled($reservation->customer_note))
                            <div class="grid gap-4 rounded-xl border border-cream-deep bg-cream p-4 md:grid-cols-2">
                                @if ($reservation->location)
                                    <div class="space-y-1.5 text-sm">
                                        <p class="text-xs font-bold uppercase tracking-wider text-sage-deep">Lokasi On-Demand</p>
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
                                        <p class="text-xs font-bold uppercase tracking-wider text-sage-deep">Catatan Pelanggan</p>
                                        <p class="text-ink-soft">{{ $reservation->customer_note }}</p>
                                    </div>
                                @endif
                            </div>
                        @endif

                        {{-- Riwayat Pembayaran & Unggah Bukti Bayar --}}
                        <section class="space-y-4 border-t border-cream-deep pt-4" aria-labelledby="payment-heading-{{ $reservation->id }}">
                            <h3 id="payment-heading-{{ $reservation->id }}" class="text-sm font-bold uppercase tracking-wider text-sage-deep">
                                Riwayat Pembayaran
                            </h3>

                            @if ($orderedPayments->isEmpty())
                                <p class="text-sm text-ink-soft">Belum ada catatan pembayaran untuk reservasi ini.</p>
                            @else
                                <ul class="space-y-2.5">
                                    @foreach ($orderedPayments as $payment)
                                        <li class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-cream-deep bg-white px-4 py-3 text-sm">
                                            <div class="flex flex-wrap items-center gap-3">
                                                <span class="font-semibold text-ink">{{ $payment->method->label() }}</span>
                                                <span class="text-ink-soft">&bull;</span>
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
                                                @if ($payment->proof_file)
                                                    <a
                                                        href="{{ route('reservations.payment-proof.show', [$reservation, $payment]) }}"
                                                        target="_blank"
                                                        rel="noopener"
                                                        class="text-xs font-bold text-sage-deep underline decoration-2 underline-offset-4 hover:text-ink"
                                                    >
                                                        Lihat bukti
                                                    </a>
                                                @else
                                                    <span class="text-xs text-ink-soft">Tanpa bukti unggahan</span>
                                                @endif
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif

                            @if ($canSimulatePayment)
                                <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-accent/30 bg-accent-soft/25 p-4">
                                    <div class="space-y-0.5">
                                        <p class="text-sm font-bold text-ink">Menunggu Pembayaran</p>
                                        <p class="text-xs text-ink-soft">
                                            Mode Simulasi Demo: selesaikan pembayaran Transfer Bank / QRIS secara instan atau lihat instruksi lengkap.
                                        </p>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2">
                                        <form
                                            method="POST"
                                            action="{{ route('reservations.payment.simulate', $reservation->tracking_token) }}"
                                            data-loading
                                        >
                                            @csrf
                                            <input type="hidden" name="return_to" value="index">
                                            <input type="hidden" name="payment_method" value="{{ $defaultProofMethod }}">
                                            <x-button
                                                type="submit"
                                                variant="primary"
                                                size="sm"
                                                data-loading-text="Memproses..."
                                            >
                                                Bayar Sekarang (Simulasi Demo)
                                            </x-button>
                                        </form>

                                        <x-button
                                            :href="route('reservations.track.show', $reservation->tracking_token)"
                                            variant="secondary"
                                            size="sm"
                                        >
                                            Instruksi &amp; Detail
                                        </x-button>
                                    </div>
                                </div>
                            @endif

                            @if ($canUploadProof)
                                <details class="rounded-xl border border-dashed border-sage/50 bg-cream p-4">
                                    <summary class="cursor-pointer select-none text-sm font-semibold text-ink hover:text-sage-deep">
                                        {{ $isLatestRejected ? 'Opsional: unggah ulang bukti pembayaran manual' : 'Opsional: unggah bukti pembayaran manual' }}
                                    </summary>

                                    <form
                                        method="POST"
                                        action="{{ route('reservations.payment-proof.store', $reservation) }}"
                                        enctype="multipart/form-data"
                                        data-loading
                                        class="mt-4 space-y-4 border-t border-cream-deep pt-4"
                                    >
                                        @csrf

                                        <p class="text-xs text-ink-soft">
                                            @if ($isLatestRejected)
                                                Pembayaran sebelumnya ditolak. Silakan kirim ulang bukti pembayaran yang valid (JPG/PNG, maksimal 2 MB).
                                            @else
                                                Lengkapi pembayaran dengan mengunggah bukti bayar manual (JPG/PNG, maksimal 2 MB).
                                            @endif
                                        </p>

                                        <div class="grid gap-4 md:grid-cols-12 md:items-end">
                                            <div class="field md:col-span-4">
                                                <label for="proof-method-{{ $reservation->id }}" class="field-label">Metode bayar</label>
                                                <select
                                                    id="proof-method-{{ $reservation->id }}"
                                                    name="payment_method"
                                                    class="field-input"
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
                                                <label for="proof-file-{{ $reservation->id }}" class="field-label">File bukti (JPG/PNG)</label>
                                                <input
                                                    id="proof-file-{{ $reservation->id }}"
                                                    name="proof_file"
                                                    type="file"
                                                    accept=".jpg,.jpeg,.png"
                                                    class="field-input file:mr-3 file:rounded-full file:border-0 file:bg-sage-soft file:px-3 file:py-1 file:text-xs file:font-semibold file:text-sage-deep"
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
                            @endif
                        </section>

                        {{-- Ulasan Sesi --}}
                        @if ($reservation->testimonial || $reservation->status === ReservationStatus::Completed)
                            <section class="space-y-3 border-t border-cream-deep pt-4" aria-labelledby="review-heading-{{ $reservation->id }}">
                                <h3 id="review-heading-{{ $reservation->id }}" class="text-sm font-bold uppercase tracking-wider text-sage-deep">
                                    Ulasan Sesi
                                </h3>

                                @if ($reservation->testimonial)
                                    <div class="rounded-xl border border-cream-deep bg-cream p-4 space-y-2.5">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div
                                                class="inline-flex items-center gap-1"
                                                role="img"
                                                aria-label="Rating {{ $reservation->testimonial->rating }} dari 5"
                                            >
                                                @for ($star = 1; $star <= 5; $star++)
                                                    <svg
                                                        class="size-5 {{ $star <= $reservation->testimonial->rating ? 'text-accent' : 'text-cream-deep' }}"
                                                        viewBox="0 0 20 20"
                                                        fill="currentColor"
                                                        aria-hidden="true"
                                                    >
                                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.967a1 1 0 00.95.69h4.171c.969 0 1.371 1.24.588 1.81l-3.375 2.452a1 1 0 00-.364 1.118l1.287 3.966c.3.922-.755 1.688-1.538 1.118l-3.376-2.452a1 1 0 00-1.175 0l-3.376 2.452c-.783.57-1.838-.196-1.539-1.118l1.288-3.966a1 1 0 00-.364-1.118L2.054 9.394c-.783-.57-.38-1.81.588-1.81h4.171a1 1 0 00.95-.69l1.286-3.967z" />
                                                    </svg>
                                                @endfor
                                                <span class="ml-1.5 text-xs font-bold text-ink">
                                                    {{ $reservation->testimonial->rating }}/5
                                                </span>
                                            </div>

                                            <span class="badge {{ $reservation->testimonial->is_published ? 'badge-success' : 'badge-warning' }}">
                                                {{ $reservation->testimonial->is_published ? 'Ditampilkan di beranda' : 'Menunggu moderasi admin' }}
                                            </span>
                                        </div>

                                        @if (filled($reservation->testimonial->comment))
                                            <p class="text-sm text-ink">{{ $reservation->testimonial->comment }}</p>
                                        @endif
                                    </div>
                                @elseif ($reservation->status === ReservationStatus::Completed)
                                    <form
                                        method="POST"
                                        action="{{ route('reservations.testimonial.store', $reservation) }}"
                                        data-loading
                                        class="rounded-xl border border-cream-deep bg-cream p-4 space-y-4"
                                    >
                                        @csrf

                                        <p class="text-sm font-semibold text-ink">
                                            Sesi sudah selesai! Bagikan pengalaman self photo Anda.
                                        </p>

                                        <fieldset class="space-y-2">
                                            <legend class="field-label">Rating kepuasan (1&ndash;5)</legend>
                                            <div class="flex flex-wrap gap-2">
                                                @for ($star = 1; $star <= 5; $star++)
                                                    <label
                                                        for="rating-{{ $reservation->id }}-{{ $star }}"
                                                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-full border-2 border-cream-deep bg-white px-3.5 py-1.5 text-xs font-bold text-ink transition hover:border-sage-deep has-[:checked]:border-accent has-[:checked]:bg-accent-soft/30"
                                                    >
                                                        <input
                                                            id="rating-{{ $reservation->id }}-{{ $star }}"
                                                            type="radio"
                                                            name="rating"
                                                            value="{{ $star }}"
                                                            class="size-3.5 accent-accent"
                                                            @checked($star === 5)
                                                            required
                                                        >
                                                        <span>{{ $star }} Bintang</span>
                                                    </label>
                                                @endfor
                                            </div>
                                        </fieldset>

                                        <div class="field">
                                            <label for="comment-{{ $reservation->id }}" class="field-label">
                                                Komentar ulasan <span class="font-normal text-ink-soft">(opsional)</span>
                                            </label>
                                            <textarea
                                                id="comment-{{ $reservation->id }}"
                                                name="comment"
                                                rows="2"
                                                maxlength="1000"
                                                placeholder="Ceritakan suasana, hasil foto, atau pelayanan studio..."
                                                class="field-input"
                                            ></textarea>
                                        </div>

                                        <div>
                                            <x-button
                                                type="submit"
                                                variant="primary"
                                                size="sm"
                                                data-loading-text="Mengirim ulasan..."
                                            >
                                                Kirim Ulasan
                                            </x-button>
                                        </div>
                                    </form>
                                @endif
                            </section>
                        @endif
                    </article>
                @endforeach
            </div>

            @if ($reservations->hasPages())
                <div class="mt-8">
                    {{ $reservations->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
