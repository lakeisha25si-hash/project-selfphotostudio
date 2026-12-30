@extends('layouts.admin')

@section('title', 'Dashboard')
@section('heading', 'Dashboard')

@php
    use Illuminate\Support\Collection;

    $monthlyReservationsCount = (int) ($monthlyReservationsCount ?? 0);
    $monthlyRevenue = (int) ($monthlyRevenue ?? 0);
    $pendingReservationsCount = (int) ($pendingReservationsCount ?? 0);
    $activePackagesCount = (int) ($activePackagesCount ?? 0);
    $weeklyStats = collect($weeklyStats ?? [])->values();
    $pendingReservations = $pendingReservations ?? new Collection();
@endphp

@section('content')
    <div class="space-y-8">
        {{-- 4 Kartu Metrik Ringkas --}}
        <section aria-labelledby="metrics-heading">
            <h2 id="metrics-heading" class="sr-only">Ringkasan metrik operasional</h2>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <x-card>
                    <p class="text-xs font-bold uppercase tracking-wider text-ink-soft">Reservasi bulan ini</p>
                    <p class="mt-3 font-display text-3xl font-bold text-ink">
                        {{ number_format($monthlyReservationsCount, 0, ',', '.') }}
                    </p>
                    <p class="mt-1 text-xs text-ink-soft">Sesi aktif pada bulan berjalan</p>
                </x-card>

                <x-card>
                    <p class="text-xs font-bold uppercase tracking-wider text-ink-soft">Pendapatan bulan ini</p>
                    <p class="mt-3 font-display text-3xl font-bold text-sage-deep">
                        Rp {{ number_format($monthlyRevenue, 0, ',', '.') }}
                    </p>
                    <p class="mt-1 text-xs text-ink-soft">Total pembayaran berstatus lunas</p>
                </x-card>

                <x-card :featured="$pendingReservationsCount > 0">
                    <p class="text-xs font-bold uppercase tracking-wider text-ink-soft">Menunggu konfirmasi</p>
                    <p class="mt-3 font-display text-3xl font-bold {{ $pendingReservationsCount > 0 ? 'text-accent-deep' : 'text-ink' }}">
                        {{ number_format($pendingReservationsCount, 0, ',', '.') }}
                    </p>
                    <p class="mt-1 text-xs text-ink-soft">Reservasi perlu ditinjau admin</p>
                </x-card>

                <x-card>
                    <p class="text-xs font-bold uppercase tracking-wider text-ink-soft">Paket aktif</p>
                    <p class="mt-3 font-display text-3xl font-bold text-ink">
                        {{ number_format($activePackagesCount, 0, ',', '.') }}
                    </p>
                    <p class="mt-1 text-xs text-ink-soft">Paket sesi tersedia di katalog</p>
                </x-card>
            </div>
        </section>

        {{-- Grafik Batang & Antrean Konfirmasi --}}
        <div class="grid gap-6 xl:grid-cols-12">
            {{-- Grafik Reservasi per Minggu --}}
            <section class="xl:col-span-7" aria-labelledby="weekly-chart-heading">
                <x-card class="h-full">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 id="weekly-chart-heading" class="text-sub font-bold text-ink">
                                Reservasi per minggu (6 minggu terakhir)
                            </h2>
                            <p class="mt-1 text-xs text-ink-soft">
                                Jumlah reservasi yang masuk pada masing-masing minggu.
                            </p>
                        </div>

                        <div class="flex items-center gap-4 text-xs text-ink-soft">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="size-2.5 rounded-full bg-sage-deep" aria-hidden="true"></span>
                                Minggu sebelumnya
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="size-2.5 rounded-full bg-accent" aria-hidden="true"></span>
                                Minggu terakhir
                            </span>
                        </div>
                    </div>

                    @if ($weeklyStats->isEmpty())
                        <div class="mt-6 rounded-xl border border-dashed border-cream-deep bg-cream px-4 py-10 text-center">
                            <p class="text-sm font-semibold text-ink">Belum ada data statistik mingguan.</p>
                        </div>
                    @else
                        @php
                            $totalBars = max(1, $weeklyStats->count());
                            $slotWidth = 600 / $totalBars;
                            $barWidth = min(56, max(28, $slotWidth * 0.5));
                            $chartSummary = $weeklyStats
                                ->map(fn ($week) => data_get($week, 'label', '-').': '.(int) data_get($week, 'count', 0).' reservasi')
                                ->implode(', ');
                        @endphp

                        <div class="mt-6">
                            <svg
                                viewBox="0 0 660 225"
                                class="h-auto w-full"
                                role="img"
                                aria-label="Grafik batang reservasi per minggu (6 minggu terakhir). {{ $chartSummary }}"
                            >
                                <title>Reservasi per minggu (6 minggu terakhir)</title>

                                {{-- Garis bantu horizontal --}}
                                <line x1="30" y1="45" x2="630" y2="45" stroke="#ebe6d8" stroke-width="1" stroke-dasharray="4 4" />
                                <line x1="30" y1="87" x2="630" y2="87" stroke="#ebe6d8" stroke-width="1" stroke-dasharray="4 4" />
                                <line x1="30" y1="129" x2="630" y2="129" stroke="#ebe6d8" stroke-width="1" stroke-dasharray="4 4" />
                                <line x1="30" y1="170" x2="630" y2="170" stroke="#55625b" stroke-opacity="0.35" stroke-width="1.5" />

                                @foreach ($weeklyStats as $index => $week)
                                    @php
                                        $percent = max(0, min(100, (float) data_get($week, 'heightPercent', 0)));
                                        $count = (int) data_get($week, 'count', 0);
                                        $label = (string) data_get($week, 'label', '');

                                        $centerX = round(30 + ($index * $slotWidth) + ($slotWidth / 2), 2);
                                        $barX = round($centerX - ($barWidth / 2), 2);
                                        $barHeight = $percent > 0
                                            ? max(8, round(($percent / 100) * 120, 2))
                                            : ($count > 0 ? 8 : 4);
                                        $barY = round(170 - $barHeight, 2);

                                        $isLast = $index === ($totalBars - 1);
                                        $barFill = $count === 0
                                            ? '#dde5de'
                                            : ($isLast ? '#c92f16' : '#3e5247');
                                    @endphp

                                    <g>
                                        <rect
                                            x="{{ $barX }}"
                                            y="{{ $barY }}"
                                            width="{{ $barWidth }}"
                                            height="{{ $barHeight }}"
                                            rx="8"
                                            fill="{{ $barFill }}"
                                        />
                                        <text
                                            x="{{ $centerX }}"
                                            y="{{ $barY - 9 }}"
                                            text-anchor="middle"
                                            fill="#1f2a25"
                                            font-size="13"
                                            font-weight="700"
                                        >{{ $count }}</text>
                                        <text
                                            x="{{ $centerX }}"
                                            y="196"
                                            text-anchor="middle"
                                            fill="#55625b"
                                            font-size="11"
                                            font-weight="600"
                                        >{{ $label }}</text>
                                    </g>
                                @endforeach
                            </svg>
                        </div>
                    @endif
                </x-card>
            </section>

            {{-- Menunggu Konfirmasi --}}
            <section class="xl:col-span-5" aria-labelledby="pending-reservations-heading">
                <x-card class="flex h-full flex-col">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-cream-deep pb-4">
                        <div>
                            <h2 id="pending-reservations-heading" class="text-sub font-bold text-ink">
                                Menunggu konfirmasi
                            </h2>
                            <p class="mt-0.5 text-xs text-ink-soft">
                                Tinjau reservasi baru dan konfirmasi slot sesi.
                            </p>
                        </div>

                        <a
                            href="{{ route('admin.reservations.index') }}"
                            class="text-xs font-bold text-sage-deep underline decoration-2 underline-offset-4 hover:text-ink"
                        >
                            Kelola semua reservasi
                        </a>
                    </div>

                    @if ($pendingReservations->isEmpty())
                        <div class="my-auto py-10 text-center">
                            <p class="font-display text-base font-bold text-ink">Semua reservasi sudah ditinjau</p>
                            <p class="mt-1.5 text-sm text-ink-soft">
                                Saat ini tidak ada reservasi yang menunggu konfirmasi.
                            </p>
                            <div class="mt-5">
                                <x-button :href="route('admin.reservations.index')" variant="secondary" size="sm">
                                    Kelola semua reservasi
                                </x-button>
                            </div>
                        </div>
                    @else
                        <ul class="mt-4 divide-y divide-cream-deep">
                            @foreach ($pendingReservations as $reservation)
                                @php
                                    $latestPayment = $reservation->payments->sortByDesc('id')->first();
                                @endphp

                                <li class="flex flex-wrap items-center justify-between gap-4 py-4 first:pt-1 last:pb-1">
                                    <div class="min-w-0 flex-1 space-y-1.5">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="rounded-full bg-cream-deep px-2.5 py-0.5 font-mono text-xs font-bold text-ink">
                                                {{ $reservation->code }}
                                            </span>

                                            @if ($reservation->isStudio())
                                                <span class="badge badge-success">Studio</span>
                                            @elseif ($reservation->isOnDemand())
                                                <span class="badge badge-info">On-Demand</span>
                                            @endif

                                            @if ($latestPayment)
                                                <x-status-badge :status="$latestPayment->status" />
                                            @else
                                                <span class="badge badge-neutral">Belum bayar</span>
                                            @endif
                                        </div>

                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="truncate text-sm font-bold text-ink">
                                                {{ $reservation->displayCustomerName() }}
                                            </p>
                                            @if ($reservation->isGuestBooking())
                                                <span class="badge badge-neutral text-[10px] px-2 py-0.5">Tamu</span>
                                            @endif
                                        </div>

                                        <p class="text-xs text-ink-soft">
                                            {{ $reservation->package?->service?->name ?? 'Self Photo' }} &mdash; {{ $reservation->package?->name ?? 'Paket' }}
                                        </p>

                                        @if ($reservation->schedule)
                                            <p class="text-xs font-semibold text-sage-deep">
                                                {{ $reservation->schedule->date?->translatedFormat('d M Y') }} &bull; {{ $reservation->schedule->time_range }}
                                            </p>
                                        @endif
                                    </div>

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
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-card>
            </section>
        </div>
    </div>
@endsection
