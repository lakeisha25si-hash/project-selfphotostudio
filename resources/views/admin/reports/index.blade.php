@extends('layouts.admin')

@section('title', 'Laporan Pendapatan')
@section('heading', 'Laporan Pendapatan')

@php
    use Illuminate\Support\Collection;

    $services = $services ?? new Collection();
    $selectedMonth = (string) ($selectedMonth ?? '');
    $selectedServiceValue = (string) ($selectedServiceId ?? '');
    $totalReservations = (int) ($totalReservations ?? 0);
    $totalRevenue = (int) ($totalRevenue ?? 0);
    $paidSessionsCount = (int) ($paidSessionsCount ?? 0);
    $averagePerSession = (int) ($averagePerSession ?? 0);
    $rows = $rows ?? new Collection();
    $hasCustomFilter = filled($selectedServiceValue) || filled($selectedMonth);
@endphp

@section('content')
    <div class="space-y-8">
        {{-- Form Filter Periode & Layanan --}}
        <section aria-labelledby="report-filter-heading">
            <h2 id="report-filter-heading" class="sr-only">Filter laporan reservasi dan pendapatan</h2>

            <form
                method="GET"
                action="{{ route('admin.reports.index') }}"
                class="card grid items-end gap-4 sm:grid-cols-2 lg:grid-cols-12"
            >
                <div class="field lg:col-span-4">
                    <label for="report-month" class="field-label">Bulan</label>
                    <input
                        id="report-month"
                        type="month"
                        name="month"
                        value="{{ $selectedMonth }}"
                        class="field-input"
                    >
                </div>

                <div class="field lg:col-span-4">
                    <label for="report-service" class="field-label">Layanan</label>
                    <select id="report-service" name="service" class="field-input">
                        <option value="">Semua layanan</option>
                        @foreach ($services as $service)
                            <option value="{{ $service->id }}" @selected($selectedServiceValue === (string) $service->id)>
                                {{ $service->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex flex-wrap gap-2 sm:col-span-2 lg:col-span-4 lg:justify-end">
                    <x-button type="submit" variant="dark" class="flex-1 lg:flex-none">
                        Terapkan
                    </x-button>
                    <x-button :href="route('admin.reports.index')" variant="secondary" class="flex-1 lg:flex-none">
                        Reset
                    </x-button>
                </div>
            </form>
        </section>

        {{-- 3 Kartu Ringkasan --}}
        <section aria-labelledby="report-summary-heading">
            <h2 id="report-summary-heading" class="sr-only">Ringkasan laporan periode</h2>

            <div class="grid gap-4 md:grid-cols-3">
                <x-card>
                    <p class="text-xs font-bold uppercase tracking-wider text-ink-soft">Jumlah Reservasi</p>
                    <p class="mt-3 font-display text-3xl font-bold text-ink">
                        {{ number_format($totalReservations, 0, ',', '.') }}
                    </p>
                    <p class="mt-1 text-xs text-ink-soft">
                        Reservasi aktif/selesai pada periode
                    </p>
                </x-card>

                <x-card :featured="$totalRevenue > 0">
                    <p class="text-xs font-bold uppercase tracking-wider text-ink-soft">Total Pendapatan</p>
                    <p class="mt-3 font-display text-3xl font-bold text-sage-deep">
                        Rp {{ number_format($totalRevenue, 0, ',', '.') }}
                    </p>
                    <p class="mt-1 text-xs text-ink-soft">
                        Dari {{ number_format($paidSessionsCount, 0, ',', '.') }} sesi pembayaran lunas
                    </p>
                </x-card>

                <x-card>
                    <p class="text-xs font-bold uppercase tracking-wider text-ink-soft">Rata-rata per Sesi</p>
                    <p class="mt-3 font-display text-3xl font-bold text-accent-deep">
                        Rp {{ number_format($averagePerSession, 0, ',', '.') }}
                    </p>
                    <p class="mt-1 text-xs text-ink-soft">
                        Rata-rata nominal dari sesi pembayaran lunas
                    </p>
                </x-card>
            </div>
        </section>

        {{-- Tabel Rinci Reservasi & Pembayaran --}}
        <section class="space-y-4" aria-labelledby="report-table-heading">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 id="report-table-heading" class="text-sub font-bold text-ink">
                    Rincian transaksi &amp; sesi
                </h2>
                <p class="text-xs text-ink-soft">
                    @if (method_exists($rows, 'total'))
                        Menampilkan {{ $rows->count() }} dari {{ $rows->total() }} reservasi
                    @else
                        {{ $rows->count() }} reservasi
                    @endif
                </p>
            </div>

            @if ($rows->isEmpty())
                <x-card class="py-12 text-center">
                    <h3 class="text-sub font-bold text-ink">Belum ada data reservasi pada periode ini</h3>
                    <p class="mx-auto mt-2 max-w-md text-sm text-ink-soft">
                        Tidak ditemukan reservasi atau pembayaran untuk kombinasi bulan dan layanan yang dipilih. Coba ubah filter atau reset ke periode default.
                    </p>
                    @if ($hasCustomFilter)
                        <div class="mt-6">
                            <x-button :href="route('admin.reports.index')" variant="secondary" size="sm">
                                Reset filter
                            </x-button>
                        </div>
                    @endif
                </x-card>
            @else
                <div class="card overflow-hidden p-0">
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[780px] border-collapse text-left text-sm">
                            <caption class="sr-only">Tabel rincian reservasi dan status pembayaran pada periode laporan</caption>
                            <thead class="border-b-2 border-cream-deep bg-cream text-xs font-bold uppercase tracking-wider text-ink-soft">
                                <tr>
                                    <th scope="col" class="px-5 py-3.5">Kode</th>
                                    <th scope="col" class="px-5 py-3.5">Tanggal Sesi</th>
                                    <th scope="col" class="px-5 py-3.5">Pelanggan</th>
                                    <th scope="col" class="px-5 py-3.5">Layanan &amp; Paket</th>
                                    <th scope="col" class="px-5 py-3.5">Status Reservasi</th>
                                    <th scope="col" class="px-5 py-3.5 text-right">Total Tagihan</th>
                                    <th scope="col" class="px-5 py-3.5">Pembayaran</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-cream-deep bg-paper">
                                @foreach ($rows as $row)
                                    @php
                                        $latestPayment = $row->relationLoaded('latestPayment')
                                            ? $row->getRelation('latestPayment')
                                            : ($row->relationLoaded('payments')
                                                ? $row->payments->sortByDesc('id')->first()
                                                : $row->payments()->latest('id')->first());
                                        $serviceName = $row->package?->service?->name;
                                        $packageName = $row->package?->name;
                                    @endphp

                                    <tr class="transition hover:bg-cream/60">
                                        <td class="whitespace-nowrap px-5 py-4 align-top">
                                            <span class="rounded-full bg-cream-deep px-2.5 py-1 font-mono text-xs font-bold text-ink">
                                                {{ $row->code }}
                                            </span>
                                        </td>

                                        <td class="whitespace-nowrap px-5 py-4 align-top">
                                            @if ($row->schedule)
                                                <p class="font-semibold text-ink">
                                                    {{ $row->schedule->date?->translatedFormat('d M Y') ?? '-' }}
                                                </p>
                                                <p class="text-xs font-semibold text-sage-deep">
                                                    {{ $row->schedule->time_range }}
                                                </p>
                                            @else
                                                <span class="text-xs text-ink-soft">Jadwal tidak tersedia</span>
                                            @endif
                                        </td>

                                        <td class="px-5 py-4 align-top">
                                            @php
                                                $rowCustomerEmail = $row->displayCustomerEmail();
                                            @endphp
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <p class="font-semibold text-ink">{{ $row->displayCustomerName() }}</p>
                                                @if ($row->isGuestBooking())
                                                    <span class="badge badge-neutral text-[10px] px-2 py-0.5">Tamu</span>
                                                @endif
                                            </div>
                                            @if (filled($rowCustomerEmail))
                                                <p class="text-xs text-ink-soft">{{ $rowCustomerEmail }}</p>
                                            @endif
                                        </td>

                                        <td class="px-5 py-4 align-top">
                                            <p class="font-semibold text-ink">{{ $packageName ?? 'Paket' }}</p>
                                            @if (filled($serviceName))
                                                <p class="text-xs text-ink-soft">{{ $serviceName }}</p>
                                            @endif
                                        </td>

                                        <td class="whitespace-nowrap px-5 py-4 align-top">
                                            <x-status-badge :status="$row->status" />
                                        </td>

                                        <td class="whitespace-nowrap px-5 py-4 text-right align-top font-bold text-ink">
                                            Rp {{ number_format($row->total_price, 0, ',', '.') }}
                                        </td>

                                        <td class="whitespace-nowrap px-5 py-4 align-top">
                                            @if ($latestPayment)
                                                <x-status-badge :status="$latestPayment->status" />
                                            @else
                                                <span class="badge badge-neutral">Belum bayar</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                @if (method_exists($rows, 'links'))
                    <div class="pt-4">
                        {{ $rows->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
