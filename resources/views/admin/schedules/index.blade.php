@extends('layouts.admin')

@section('title', 'Kelola Jadwal')
@section('heading', 'Kelola Jadwal')

@php
    use Illuminate\Support\Carbon;
    use Illuminate\Support\Collection;

    $services = $services ?? new Collection();
    $schedules = $schedules ?? new Collection();
    $selectedServiceValue = (string) ($selectedServiceId ?? '');
    $todayDate = today()->toDateString();
    $tomorrowDate = today()->addDay()->toDateString();
    $selectedDate = filled($selectedDate ?? null) ? (string) $selectedDate : $todayDate;

    $formattedSelectedDate = rescue(
        fn () => Carbon::parse($selectedDate)->translatedFormat('l, d F Y'),
        $selectedDate,
        false
    );
@endphp

@section('content')
    <div class="space-y-8">
        @if ($errors->any())
            <x-alert type="error" :dismissible="false">
                <p class="font-bold">Gagal menyimpan slot jadwal:</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        {{-- Kartu Tambah Slot Jadwal --}}
        <section aria-labelledby="create-schedule-heading">
            <x-card>
                <div class="mb-5">
                    <h2 id="create-schedule-heading" class="text-sub font-bold text-ink">
                        Tambah slot jadwal
                    </h2>
                    <p class="mt-1 text-sm text-ink-soft">
                        Buat jendela waktu sesi baru. Jam selesai harus lebih besar dari jam mulai dan tidak boleh bertabrakan pada layanan serta tanggal yang sama.
                    </p>
                </div>

                <form
                    method="POST"
                    action="{{ route('admin.schedules.store') }}"
                    class="grid items-end gap-4 sm:grid-cols-2 lg:grid-cols-12"
                    data-loading
                >
                    @csrf

                    <div class="field sm:col-span-2 lg:col-span-3">
                        <label for="create-service-id" class="field-label">Layanan</label>
                        <select
                            id="create-service-id"
                            name="service_id"
                            class="field-input @error('service_id') field-input-error @enderror"
                            required
                        >
                            <option value="">Pilih layanan</option>
                            @foreach ($services as $service)
                                <option
                                    value="{{ $service->id }}"
                                    @selected((string) old('service_id', $selectedServiceValue) === (string) $service->id)
                                >
                                    {{ $service->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('service_id')
                            <p class="field-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="field lg:col-span-3">
                        <label for="create-date" class="field-label">Tanggal</label>
                        <input
                            id="create-date"
                            type="date"
                            name="date"
                            min="{{ $todayDate }}"
                            value="{{ old('date', $selectedDate) }}"
                            class="field-input @error('date') field-input-error @enderror"
                            required
                        >
                        @error('date')
                            <p class="field-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="field lg:col-span-2">
                        <label for="create-start-time" class="field-label">Jam mulai</label>
                        <input
                            id="create-start-time"
                            type="time"
                            name="start_time"
                            value="{{ old('start_time') }}"
                            class="field-input @error('start_time') field-input-error @enderror"
                            required
                        >
                        @error('start_time')
                            <p class="field-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="field lg:col-span-2">
                        <label for="create-end-time" class="field-label">Jam selesai</label>
                        <input
                            id="create-end-time"
                            type="time"
                            name="end_time"
                            value="{{ old('end_time') }}"
                            class="field-input @error('end_time') field-input-error @enderror"
                            required
                        >
                        @error('end_time')
                            <p class="field-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2 lg:col-span-2">
                        <x-button
                            type="submit"
                            variant="primary"
                            class="w-full"
                            data-loading-text="Menyimpan..."
                        >
                            Tambah slot
                        </x-button>
                    </div>
                </form>
            </x-card>
        </section>

        {{-- Bar Filter Jadwal --}}
        <section class="space-y-6" aria-labelledby="schedule-list-heading">
            <div class="card flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <form
                    method="GET"
                    action="{{ route('admin.schedules.index') }}"
                    class="grid flex-1 items-end gap-4 sm:grid-cols-12"
                >
                    <div class="field sm:col-span-5">
                        <label for="filter-schedule-service" class="field-label">Layanan</label>
                        <select id="filter-schedule-service" name="service" class="field-input">
                            <option value="">Semua layanan</option>
                            @foreach ($services as $service)
                                <option value="{{ $service->id }}" @selected($selectedServiceValue === (string) $service->id)>
                                    {{ $service->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field sm:col-span-4">
                        <label for="filter-schedule-date" class="field-label">Tanggal</label>
                        <input
                            id="filter-schedule-date"
                            type="date"
                            name="date"
                            value="{{ $selectedDate }}"
                            class="field-input"
                        >
                    </div>

                    <div class="sm:col-span-3">
                        <x-button type="submit" variant="dark" class="w-full">
                            Tampilkan
                        </x-button>
                    </div>
                </form>

                <div class="flex flex-wrap items-center gap-2 border-t border-cream-deep pt-3 lg:border-t-0 lg:pt-0">
                    <span class="text-xs font-bold uppercase tracking-wider text-ink-soft">Cepat:</span>
                    <a
                        href="{{ route('admin.schedules.index', array_filter(['service' => $selectedServiceValue, 'date' => $todayDate], fn ($value) => filled($value))) }}"
                        class="btn btn-sm {{ $selectedDate === $todayDate ? 'btn-dark' : 'btn-secondary' }}"
                    >
                        Hari ini
                    </a>
                    <a
                        href="{{ route('admin.schedules.index', array_filter(['service' => $selectedServiceValue, 'date' => $tomorrowDate], fn ($value) => filled($value))) }}"
                        class="btn btn-sm {{ $selectedDate === $tomorrowDate ? 'btn-dark' : 'btn-secondary' }}"
                    >
                        Besok
                    </a>
                </div>
            </div>

            {{-- Header & Grid Kartu Slot Jadwal --}}
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 id="schedule-list-heading" class="text-sub font-bold text-ink">
                    Daftar slot &mdash; {{ $formattedSelectedDate }}
                </h2>
                <p class="text-sm text-ink-soft">
                    {{ $schedules->count() }} slot ditemukan
                </p>
            </div>

            @if ($schedules->isEmpty())
                <x-card class="py-12 text-center">
                    <h3 class="text-sub font-bold text-ink">Belum ada slot jadwal pada tanggal ini</h3>
                    <p class="mx-auto mt-2 max-w-md text-sm text-ink-soft">
                        Tambahkan slot baru menggunakan formulir di atas atau pilih tanggal lain untuk melihat jadwal yang tersedia.
                    </p>
                </x-card>
            @else
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($schedules as $schedule)
                        @php
                            $activeReservation = $schedule->activeReservation;
                            $isBooked = (bool) $activeReservation;
                            $reservationsCount = (int) ($schedule->reservations_count ?? 0);

                            if ($isBooked) {
                                $statusLabel = 'Dipesan';
                                $statusBadgeClass = 'badge-info';
                            } elseif ($schedule->is_available) {
                                $statusLabel = 'Tersedia';
                                $statusBadgeClass = 'badge-success';
                            } else {
                                $statusLabel = 'Ditutup';
                                $statusBadgeClass = 'badge-neutral';
                            }
                        @endphp

                        <article class="card flex flex-col justify-between gap-4" aria-labelledby="schedule-card-{{ $schedule->id }}">
                            <div class="space-y-3">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <p class="text-xs font-bold uppercase tracking-wider text-sage-deep">
                                            {{ $schedule->service?->name ?? 'Layanan' }}
                                        </p>
                                        <h3 id="schedule-card-{{ $schedule->id }}" class="mt-1 font-display text-2xl font-bold text-ink">
                                            {{ $schedule->time_range }}
                                        </h3>
                                    </div>

                                    <span class="badge {{ $statusBadgeClass }}">
                                        {{ $statusLabel }}
                                    </span>
                                </div>

                                @if ($isBooked)
                                    <div class="rounded-xl border border-info-ink/20 bg-info-soft/60 px-3 py-2.5 text-xs text-info-ink">
                                        <p class="font-bold">Pemesan: {{ $activeReservation->user?->name ?? 'Pelanggan' }}</p>
                                        <p class="mt-0.5 font-mono font-semibold">Kode: {{ $activeReservation->code }}</p>
                                    </div>
                                @elseif ($reservationsCount > 0)
                                    <p class="text-xs text-ink-soft">
                                        Memiliki {{ $reservationsCount }} riwayat reservasi terdahulu.
                                    </p>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-2 border-t border-cream-deep pt-3">
                                <form method="POST" action="{{ route('admin.schedules.toggle', $schedule) }}" data-loading>
                                    @csrf
                                    @method('PATCH')
                                    <x-button
                                        type="submit"
                                        :variant="$schedule->is_available ? 'secondary' : 'dark'"
                                        size="sm"
                                        :disabled="$isBooked"
                                        :title="$isBooked ? 'Slot sedang dipesan dan tidak dapat diubah' : ''"
                                        data-loading-text="Menyimpan..."
                                    >
                                        {{ $schedule->is_available ? 'Tutup slot' : 'Buka slot' }}
                                    </x-button>
                                </form>

                                @if ($reservationsCount === 0)
                                    <form method="POST" action="{{ route('admin.schedules.destroy', $schedule) }}" data-loading>
                                        @csrf
                                        @method('DELETE')
                                        <x-button
                                            type="submit"
                                            variant="danger"
                                            size="sm"
                                            data-loading-text="Menghapus..."
                                        >
                                            Hapus
                                        </x-button>
                                    </form>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
