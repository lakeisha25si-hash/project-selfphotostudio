@extends('layouts.admin')

@section('title', 'Kelola Reservasi')
@section('heading', 'Kelola Reservasi')

@php
    use App\Enums\PaymentStatus;
    use App\Enums\ReservationStatus;
    use Carbon\CarbonInterface;
    use Illuminate\Support\Collection;

    $reservations = $reservations ?? new Collection();
    $services = $services ?? new Collection();
    $statuses = $statuses ?? ReservationStatus::cases();
    $search = $search ?? '';
    $selectedStatusValue = $selectedStatus instanceof ReservationStatus
        ? $selectedStatus->value
        : (string) ($selectedStatus ?? '');
    $selectedServiceValue = (string) ($selectedServiceId ?? '');
    $hasActiveFilter = filled($search) || filled($selectedStatusValue) || filled($selectedServiceValue);
@endphp

@section('content')
    <div class="space-y-6">
        @if ($errors->any())
            <x-alert type="error" :dismissible="false">
                <p class="font-bold">Terdapat kendala pada permintaan:</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        {{-- Form Filter Pencarian --}}
        <section aria-labelledby="filter-reservations-heading">
            <h2 id="filter-reservations-heading" class="sr-only">Filter daftar reservasi</h2>

            <form
                method="GET"
                action="{{ route('admin.reservations.index') }}"
                class="card grid items-end gap-4 sm:grid-cols-2 lg:grid-cols-12"
            >
                <div class="field sm:col-span-2 lg:col-span-4">
                    <label for="filter-q" class="field-label">Cari reservasi</label>
                    <input
                        id="filter-q"
                        type="search"
                        name="q"
                        value="{{ $search }}"
                        placeholder="Kode BK-..., nama, atau email pelanggan"
                        class="field-input"
                    >
                </div>

                <div class="field lg:col-span-3">
                    <label for="filter-status" class="field-label">Status</label>
                    <select id="filter-status" name="status" class="field-input">
                        <option value="">Semua status</option>
                        @foreach ($statuses as $status)
                            @php
                                $statusValue = $status instanceof ReservationStatus ? $status->value : (string) $status;
                                $statusLabel = $status instanceof ReservationStatus ? $status->label() : (string) $status;
                            @endphp
                            <option value="{{ $statusValue }}" @selected($selectedStatusValue === $statusValue)>
                                {{ $statusLabel }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="field lg:col-span-2">
                    <label for="filter-service" class="field-label">Layanan</label>
                    <select id="filter-service" name="service" class="field-input">
                        <option value="">Semua layanan</option>
                        @foreach ($services as $service)
                            <option value="{{ $service->id }}" @selected($selectedServiceValue === (string) $service->id)>
                                {{ $service->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex flex-wrap gap-2 sm:col-span-2 lg:col-span-3 lg:justify-end">
                    <x-button type="submit" variant="dark" class="flex-1 lg:flex-none">
                        Filter
                    </x-button>
                    <x-button :href="route('admin.reservations.index')" variant="secondary" class="flex-1 lg:flex-none">
                        Reset
                    </x-button>
                </div>
            </form>
        </section>

        {{-- Daftar Reservasi --}}
        <section aria-label="Daftar reservasi pelanggan">
            @if ($reservations->isEmpty())
                <x-card class="py-12 text-center">
                    <h2 class="text-sub font-bold text-ink">
                        {{ $hasActiveFilter ? 'Tidak ada reservasi yang cocok' : 'Belum ada data reservasi' }}
                    </h2>
                    <p class="mx-auto mt-2 max-w-md text-sm text-ink-soft">
                        @if ($hasActiveFilter)
                            Coba ubah kata kunci pencarian atau reset filter status dan layanan untuk melihat seluruh reservasi.
                        @else
                            Reservasi yang dibuat oleh pelanggan akan tampil di halaman ini untuk dikonfirmasi dan diverifikasi pembayarannya.
                        @endif
                    </p>
                    @if ($hasActiveFilter)
                        <div class="mt-6">
                            <x-button :href="route('admin.reservations.index')" variant="secondary" size="sm">
                                Reset filter
                            </x-button>
                        </div>
                    @endif
                </x-card>
            @else
                <div class="space-y-6">
                    @foreach ($reservations as $reservation)
                        @php
                            $orderedPayments = $reservation->payments->sortByDesc('id');
                            $isPending = $reservation->status === ReservationStatus::Pending;
                            $isConfirmed = $reservation->status === ReservationStatus::Confirmed;
                            $canCancel = $isPending || $isConfirmed;
                        @endphp

                        <article class="card space-y-5" aria-labelledby="admin-reservation-{{ $reservation->id }}">
                            {{-- Header Kartu Reservasi --}}
                            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-cream-deep pb-4">
                                <div class="space-y-2">
                                    <div class="flex flex-wrap items-center gap-2.5">
                                        <span class="rounded-full bg-cream-deep px-3 py-1 font-mono text-xs font-bold text-ink">
                                            {{ $reservation->code }}
                                        </span>
                                        <x-status-badge :status="$reservation->status" />
                                    </div>

                                    <h2 id="admin-reservation-{{ $reservation->id }}" class="text-sub font-bold text-ink">
                                        {{ $reservation->package?->service?->name ?? 'Self Photo' }} &mdash; {{ $reservation->package?->name ?? 'Paket' }}
                                    </h2>

                                    @if ($reservation->schedule)
                                        <p class="text-sm font-semibold text-sage-deep">
                                            {{ $reservation->schedule->date?->translatedFormat('d M Y') }} &bull; {{ $reservation->schedule->time_range }}
                                        </p>
                                    @endif

                                    @php
                                        $customerEmail = $reservation->displayCustomerEmail();
                                        $customerPhone = $reservation->displayCustomerPhone();
                                    @endphp
                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-ink-soft">
                                        <span class="inline-flex items-center gap-1.5 font-semibold text-ink">
                                            {{ $reservation->displayCustomerName() }}
                                            @if ($reservation->isGuestBooking())
                                                <span class="badge badge-neutral text-[10px] px-2 py-0.5">Tamu</span>
                                            @endif
                                        </span>
                                        @if (filled($customerEmail))
                                            <span>&bull; {{ $customerEmail }}</span>
                                        @endif
                                        @if (filled($customerPhone))
                                            <span>&bull; {{ $customerPhone }}</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex flex-col items-start gap-3 sm:items-end">
                                    <div class="text-left sm:text-right">
                                        <p class="text-xs font-bold uppercase tracking-wider text-ink-soft">Total Tagihan</p>
                                        <p class="mt-0.5 font-display text-2xl font-bold text-accent-deep">
                                            Rp {{ number_format($reservation->total_price, 0, ',', '.') }}
                                        </p>
                                    </div>

                                    @if ($isPending || $isConfirmed || $canCancel)
                                        <div class="flex flex-wrap items-center gap-2">
                                            @if ($isPending)
                                                <form method="POST" action="{{ route('admin.reservations.confirm', $reservation) }}" data-loading>
                                                    @csrf
                                                    @method('PATCH')
                                                    <x-button
                                                        type="submit"
                                                        variant="dark"
                                                        size="sm"
                                                        data-loading-text="Mengonfirmasi..."
                                                    >
                                                        Konfirmasi
                                                    </x-button>
                                                </form>
                                            @endif

                                            @if ($isConfirmed)
                                                <form method="POST" action="{{ route('admin.reservations.complete', $reservation) }}" data-loading>
                                                    @csrf
                                                    @method('PATCH')
                                                    <x-button
                                                        type="submit"
                                                        variant="dark"
                                                        size="sm"
                                                        data-loading-text="Menyelesaikan..."
                                                    >
                                                        Tandai Selesai
                                                    </x-button>
                                                </form>
                                            @endif

                                            @if ($canCancel)
                                                <form method="POST" action="{{ route('admin.reservations.cancel', $reservation) }}" data-loading>
                                                    @csrf
                                                    @method('PATCH')
                                                    <x-button
                                                        type="submit"
                                                        variant="danger"
                                                        size="sm"
                                                        data-loading-text="Membatalkan..."
                                                    >
                                                        Tolak / Batalkan
                                                    </x-button>
                                                </form>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </div>

                            {{-- Lokasi On-Demand & Catatan Pelanggan --}}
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

                            {{-- Sub-bagian Riwayat Pembayaran --}}
                            <section class="space-y-3 border-t border-cream-deep pt-4" aria-labelledby="payments-heading-{{ $reservation->id }}">
                                <h3 id="payments-heading-{{ $reservation->id }}" class="text-xs font-bold uppercase tracking-wider text-sage-deep">
                                    Riwayat Pembayaran
                                </h3>

                                @if ($orderedPayments->isEmpty())
                                    <p class="text-sm text-ink-soft">Belum ada catatan pembayaran untuk reservasi ini.</p>
                                @else
                                    <ul class="space-y-3">
                                        @foreach ($orderedPayments as $payment)
                                            @php
                                                $verifiedAtDisplay = match (true) {
                                                    $payment->verified_at instanceof CarbonInterface => $payment->verified_at->translatedFormat('d M Y, H:i'),
                                                    filled($payment->verified_at) => (string) $payment->verified_at,
                                                    $payment->paid_at instanceof CarbonInterface => $payment->paid_at->translatedFormat('d M Y, H:i'),
                                                    default => null,
                                                };
                                                $verifierName = $payment->verifier?->name;
                                            @endphp

                                            <li class="space-y-3 rounded-xl border border-cream-deep bg-white p-4 text-sm">
                                                <div class="flex flex-wrap items-center justify-between gap-3">
                                                    <div class="flex flex-wrap items-center gap-2.5">
                                                        <span class="font-semibold text-ink">
                                                            {{ $payment->method?->label() ?? $payment->method }}
                                                        </span>
                                                        <span class="text-ink-soft" aria-hidden="true">&bull;</span>
                                                        <span class="font-bold text-ink">
                                                            Rp {{ number_format($payment->amount, 0, ',', '.') }}
                                                        </span>
                                                        <x-status-badge :status="$payment->status" />

                                                        @if ($verifiedAtDisplay)
                                                            <span class="text-xs text-ink-soft">
                                                                Diverifikasi {{ $verifiedAtDisplay }}@if (filled($verifierName)) oleh <strong class="text-ink">{{ $verifierName }}</strong>@endif
                                                            </span>
                                                        @endif
                                                    </div>

                                                    <div>
                                                        @if (filled($payment->proof_file))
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
                                                </div>

                                                @if ($payment->status === PaymentStatus::Rejected && filled($payment->rejection_reason))
                                                    <p class="rounded-lg border border-accent-deep/20 bg-accent-soft px-3 py-2 text-xs text-accent-deep">
                                                        <span class="font-bold">Alasan penolakan:</span> {{ $payment->rejection_reason }}
                                                    </p>
                                                @endif

                                                @if ($payment->status === PaymentStatus::Pending)
                                                    <div class="flex flex-wrap items-center gap-2 border-t border-cream-deep pt-3">
                                                        <form method="POST" action="{{ route('admin.payments.verify', $payment) }}" data-loading>
                                                            @csrf
                                                            @method('PATCH')
                                                            <input type="hidden" name="status" value="lunas">
                                                            <x-button
                                                                type="submit"
                                                                variant="dark"
                                                                size="sm"
                                                                data-loading-text="Memverifikasi..."
                                                            >
                                                                Tandai Lunas
                                                            </x-button>
                                                        </form>

                                                        <form
                                                            method="POST"
                                                            action="{{ route('admin.payments.verify', $payment) }}"
                                                            class="flex flex-1 flex-wrap items-center gap-2 sm:flex-initial"
                                                            data-loading
                                                        >
                                                            @csrf
                                                            @method('PATCH')
                                                            <input type="hidden" name="status" value="ditolak">

                                                            <label for="rejection-reason-{{ $payment->id }}" class="sr-only">
                                                                Alasan penolakan pembayaran (opsional)
                                                            </label>
                                                            <input
                                                                id="rejection-reason-{{ $payment->id }}"
                                                                type="text"
                                                                name="rejection_reason"
                                                                placeholder="Alasan penolakan (opsional)"
                                                                maxlength="255"
                                                                class="field-input py-1.5 text-xs sm:w-64"
                                                            >

                                                            <x-button
                                                                type="submit"
                                                                variant="danger"
                                                                size="sm"
                                                                data-loading-text="Menolak..."
                                                            >
                                                                Tolak
                                                            </x-button>
                                                        </form>
                                                    </div>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </section>
                        </article>
                    @endforeach
                </div>

                @if (method_exists($reservations, 'links'))
                    <div class="pt-4">
                        {{ $reservations->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
