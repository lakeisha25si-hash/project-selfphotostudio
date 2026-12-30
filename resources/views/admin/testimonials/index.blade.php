@extends('layouts.admin')

@section('title', 'Kelola Testimoni')
@section('heading', 'Kelola Testimoni')

@php
    use Illuminate\Pagination\AbstractPaginator;
    use Illuminate\Support\Collection;

    $testimonials = $testimonials ?? new Collection();
    $selectedStatus = (string) ($selectedStatus ?? '');
    $selectedSource = (string) ($selectedSource ?? 'all');
    $dummyCount = (int) ($dummyCount ?? 0);
    $realRatingSummary = $realRatingSummary ?? ['average' => null, 'count' => 0];

    $realRatingCount = (int) ($realRatingSummary['count'] ?? 0);
    $realRatingAverage = isset($realRatingSummary['average']) && $realRatingSummary['average'] !== null
        ? (float) $realRatingSummary['average']
        : null;

    if (! in_array($selectedSource, ['all', 'reservation', 'public', 'dummy'], true)) {
        $selectedSource = 'all';
    }

    $hasStatusFilter = in_array($selectedStatus, ['published', 'pending'], true);
    $hasSourceFilter = $selectedSource !== 'all';
    $hasActiveFilter = $hasStatusFilter || $hasSourceFilter;

    $buildFilterUrl = static function (string $status, string $source): string {
        $query = [];

        if (in_array($status, ['published', 'pending'], true)) {
            $query['status'] = $status;
        }

        if ($source !== 'all' && in_array($source, ['reservation', 'public', 'dummy'], true)) {
            $query['source'] = $source;
        }

        return route('admin.testimonials.index', $query);
    };

    $statusTabs = [
        [
            'value' => '',
            'label' => 'Semua',
            'href' => $buildFilterUrl('', $selectedSource),
        ],
        [
            'value' => 'published',
            'label' => 'Ditampilkan',
            'href' => $buildFilterUrl('published', $selectedSource),
        ],
        [
            'value' => 'pending',
            'label' => 'Menunggu moderasi',
            'href' => $buildFilterUrl('pending', $selectedSource),
        ],
    ];

    $sourceTabs = [
        [
            'value' => 'all',
            'label' => 'Semua',
            'href' => $buildFilterUrl($selectedStatus, 'all'),
        ],
        [
            'value' => 'reservation',
            'label' => 'Reservasi',
            'href' => $buildFilterUrl($selectedStatus, 'reservation'),
        ],
        [
            'value' => 'public',
            'label' => 'Publik',
            'href' => $buildFilterUrl($selectedStatus, 'public'),
        ],
        [
            'value' => 'dummy',
            'label' => 'Data Dummy',
            'href' => $buildFilterUrl($selectedStatus, 'dummy'),
        ],
    ];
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

        {{-- Header, Ringkasan Rating Asli & Filter --}}
        <section aria-labelledby="testimonials-filter-heading">
            <x-card class="space-y-5">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div>
                        <h2 id="testimonials-filter-heading" class="text-sub font-bold text-ink">
                            Moderasi ulasan, kritik &amp; saran
                        </h2>
                        <p class="mt-1 text-sm text-ink-soft">
                            Pilih ulasan yang layak tampil di halaman beranda dan halaman ulasan publik, atau hapus masukan yang tidak sesuai.
                        </p>
                    </div>

                    <div class="shrink-0 rounded-xl border border-cream-deep bg-cream px-4 py-3 text-sm">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-sage-deep">Rata-rata Rating Asli</p>
                        @if ($realRatingCount > 0 && $realRatingAverage !== null)
                            <p class="mt-1 flex items-center gap-1.5 font-display text-lg font-bold text-ink">
                                <svg class="size-4 fill-accent text-accent" viewBox="0 0 20 20" aria-hidden="true">
                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.967a1 1 0 00.95.69h4.171c.969 0 1.371 1.24.588 1.81l-3.375 2.452a1 1 0 00-.364 1.118l1.287 3.966c.3.922-.755 1.688-1.538 1.118l-3.376-2.452a1 1 0 00-1.175 0l-3.376 2.452c-.783.57-1.838-.196-1.539-1.118l1.288-3.966a1 1 0 00-.364-1.118L2.054 9.394c-.783-.57-.38-1.81.588-1.81h4.171a1 1 0 00.95-.69l1.286-3.967z" />
                                </svg>
                                <span>{{ number_format($realRatingAverage, 1) }} / 5</span>
                                <span class="font-sans text-xs font-medium text-ink-soft">({{ $realRatingCount }} ulasan asli)</span>
                            </p>
                        @else
                            <p class="mt-1 text-sm font-semibold text-ink">Belum ada rating asli</p>
                        @endif
                        <p class="mt-0.5 text-xs text-ink-soft">Data dummy tidak dihitung dalam rata-rata.</p>
                    </div>
                </div>

                <div class="flex flex-col gap-4 border-t border-cream-deep pt-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="space-y-1.5">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-ink-soft">Status moderasi</p>
                        <nav class="flex flex-wrap items-center gap-2" aria-label="Filter status testimoni">
                            @foreach ($statusTabs as $tab)
                                @php
                                    $isActive = $selectedStatus === $tab['value'];
                                @endphp

                                <a
                                    href="{{ $tab['href'] }}"
                                    class="btn btn-sm {{ $isActive ? 'btn-dark' : 'btn-secondary' }}"
                                    @if ($isActive) aria-current="page" @endif
                                >
                                    {{ $tab['label'] }}
                                </a>
                            @endforeach
                        </nav>
                    </div>

                    <div class="space-y-1.5">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-ink-soft">Sumber ulasan</p>
                        <nav class="flex flex-wrap items-center gap-2" aria-label="Filter sumber testimoni">
                            @foreach ($sourceTabs as $tab)
                                @php
                                    $isActive = $selectedSource === $tab['value'];
                                @endphp

                                <a
                                    href="{{ $tab['href'] }}"
                                    class="inline-flex items-center gap-1.5 rounded-full border-2 px-3.5 py-1.5 text-xs font-semibold leading-none transition {{ $isActive ? 'border-sage-deep bg-sage-deep text-white' : 'border-cream-deep bg-cream text-ink hover:border-sage-deep/40 hover:bg-sage-soft' }}"
                                    @if ($isActive) aria-current="page" @endif
                                >
                                    <span>{{ $tab['label'] }}</span>
                                    @if ($tab['value'] === 'dummy' && $dummyCount > 0)
                                        <span class="rounded-full px-1.5 py-0.5 text-[11px] font-bold leading-none {{ $isActive ? 'bg-white/20 text-white' : 'bg-cream-deep text-ink' }}">
                                            {{ $dummyCount }}
                                        </span>
                                    @endif
                                </a>
                            @endforeach
                        </nav>
                    </div>
                </div>
            </x-card>
        </section>

        {{-- Banner Info Testimoni Dummy --}}
        @if ($dummyCount > 0)
            <div
                role="status"
                class="flex flex-col gap-4 rounded-card border-2 border-warn-ink/25 bg-warn-soft p-4 text-sm text-ink sm:flex-row sm:items-center sm:justify-between sm:p-5"
            >
                <div class="space-y-1">
                    <p class="font-bold text-ink">
                        Terdapat {{ $dummyCount }} testimoni contoh (dummy)
                    </p>
                    <p class="text-ink-soft">
                        Data contoh ditandai <span class="font-semibold text-ink">Data Dummy</span> dan tidak memengaruhi perhitungan rata-rata rating asli. Anda dapat menghapus seluruh data dummy kapan saja tanpa memengaruhi ulasan asli.
                    </p>
                </div>

                <form
                    method="POST"
                    action="{{ route('admin.testimonials.dummy.destroy') }}"
                    class="shrink-0"
                    onsubmit="return confirm('Hapus semua {{ $dummyCount }} testimoni dummy? Ulasan asli tidak akan terpengaruh.');"
                >
                    @csrf
                    @method('DELETE')
                    <x-button
                        type="submit"
                        variant="danger"
                        size="sm"
                        class="w-full sm:w-auto"
                    >
                        Hapus Semua Testimoni Dummy ({{ $dummyCount }})
                    </x-button>
                </form>
            </div>
        @endif

        {{-- Daftar Testimoni --}}
        <section aria-label="Daftar testimoni pelanggan">
            @if ($testimonials->isEmpty())
                <x-card class="py-12 text-center">
                    <h3 class="text-sub font-bold text-ink">
                        @if ($selectedSource === 'dummy')
                            Tidak ada testimoni dummy
                        @elseif ($selectedStatus === 'published')
                            Belum ada testimoni yang ditampilkan
                        @elseif ($selectedStatus === 'pending')
                            Tidak ada testimoni menunggu moderasi
                        @elseif ($selectedSource === 'reservation')
                            Belum ada testimoni dari reservasi
                        @elseif ($selectedSource === 'public')
                            Belum ada ulasan dari pengunjung publik
                        @else
                            Belum ada testimoni pelanggan
                        @endif
                    </h3>
                    <p class="mx-auto mt-2 max-w-md text-sm text-ink-soft">
                        @if ($hasActiveFilter)
                            Tidak ada ulasan dengan kombinasi filter ini saat ini. Anda dapat melihat seluruh ulasan yang masuk.
                        @else
                            Ulasan dari pelanggan reservasi maupun pengunjung publik akan tampil di sini untuk dimoderasi.
                        @endif
                    </p>
                    @if ($hasActiveFilter)
                        <div class="mt-6">
                            <x-button :href="route('admin.testimonials.index')" variant="secondary" size="sm">
                                Lihat semua testimoni
                            </x-button>
                        </div>
                    @endif
                </x-card>
            @else
                <div class="grid gap-4 md:grid-cols-2">
                    @foreach ($testimonials as $testimonial)
                        @php
                            $rating = max(1, min(5, (int) $testimonial->rating));
                            $serviceName = $testimonial->reservation?->package?->service?->name;
                            $packageName = $testimonial->reservation?->package?->name;
                            $reservationCode = $testimonial->reservation?->code;
                            $isFromReservation = $testimonial->isFromReservation();
                        @endphp

                        <article
                            class="card flex flex-col justify-between gap-5"
                            aria-labelledby="testimonial-author-{{ $testimonial->id }}"
                        >
                            <div class="space-y-4">
                                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-cream-deep pb-4">
                                    <div class="space-y-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            @if (filled($reservationCode))
                                                <span class="rounded-full bg-cream-deep px-2.5 py-0.5 font-mono text-xs font-bold text-ink">
                                                    {{ $reservationCode }}
                                                </span>
                                            @endif

                                            @if ($isFromReservation)
                                                <span class="badge badge-success">Reservasi</span>
                                            @else
                                                <span class="badge badge-info">Publik</span>
                                            @endif

                                            @if ($testimonial->is_dummy)
                                                <span class="badge badge-neutral">Data Dummy</span>
                                            @endif

                                            <span class="badge {{ $testimonial->is_published ? 'badge-success' : 'badge-warning' }}">
                                                {{ $testimonial->is_published ? 'Ditampilkan' : 'Menunggu moderasi' }}
                                            </span>
                                        </div>

                                        <h3 id="testimonial-author-{{ $testimonial->id }}" class="pt-1 font-display text-lg font-bold text-ink">
                                            {{ $testimonial->displayAuthorName() }}
                                        </h3>

                                        @if (filled($testimonial->author_email))
                                            <p class="text-xs text-ink-soft">
                                                {{ $testimonial->author_email }}
                                            </p>
                                        @endif

                                        @if (filled($serviceName) || filled($packageName))
                                            <p class="text-xs font-semibold text-sage-deep">
                                                @if (filled($serviceName) && filled($packageName))
                                                    {{ $serviceName }} &mdash; {{ $packageName }}
                                                @else
                                                    {{ $packageName ?? $serviceName }}
                                                @endif
                                            </p>
                                        @endif
                                    </div>

                                    <div
                                        class="inline-flex items-center gap-1 rounded-full border border-cream-deep bg-cream px-3 py-1.5"
                                        role="img"
                                        aria-label="Rating {{ $rating }} dari 5"
                                    >
                                        @for ($star = 1; $star <= 5; $star++)
                                            <svg
                                                class="size-4 {{ $star <= $rating ? 'text-accent' : 'text-cream-deep' }}"
                                                viewBox="0 0 20 20"
                                                fill="currentColor"
                                                aria-hidden="true"
                                            >
                                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.967a1 1 0 00.95.69h4.171c.969 0 1.371 1.24.588 1.81l-3.375 2.452a1 1 0 00-.364 1.118l1.287 3.966c.3.922-.755 1.688-1.538 1.118l-3.376-2.452a1 1 0 00-1.175 0l-3.376 2.452c-.783.57-1.838-.196-1.539-1.118l1.288-3.966a1 1 0 00-.364-1.118L2.054 9.394c-.783-.57-.38-1.81.588-1.81h4.171a1 1 0 00.95-.69l1.286-3.967z" />
                                            </svg>
                                        @endfor
                                        <span class="ml-1 text-xs font-bold text-ink">{{ $rating }}/5</span>
                                    </div>
                                </div>

                                <blockquote class="rounded-xl border border-cream-deep bg-cream p-4 text-sm leading-relaxed text-ink">
                                    @if (filled($testimonial->comment))
                                        &ldquo;{{ $testimonial->comment }}&rdquo;
                                    @else
                                        <span class="italic text-ink-soft">Pelanggan memberikan rating tanpa komentar tertulis.</span>
                                    @endif
                                </blockquote>

                                @if (filled($testimonial->criticism))
                                    <div class="rounded-xl border border-accent/25 bg-accent-soft/50 p-3.5 text-sm">
                                        <p class="text-[11px] font-bold uppercase tracking-wider text-accent-deep">Kritik</p>
                                        <p class="mt-1 leading-relaxed text-ink">{{ $testimonial->criticism }}</p>
                                    </div>
                                @endif

                                @if (filled($testimonial->suggestion))
                                    <div class="rounded-xl border border-cream-deep bg-cream p-3.5 text-sm">
                                        <p class="text-[11px] font-bold uppercase tracking-wider text-sage-deep">Saran</p>
                                        <p class="mt-1 leading-relaxed text-ink">{{ $testimonial->suggestion }}</p>
                                    </div>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-cream-deep pt-4">
                                <span class="text-xs text-ink-soft">
                                    Dikirim {{ $testimonial->created_at?->translatedFormat('d M Y, H:i') ?? '-' }}
                                </span>

                                <div class="flex flex-wrap items-center gap-2">
                                    <form method="POST" action="{{ route('admin.testimonials.toggle', $testimonial) }}" data-loading>
                                        @csrf
                                        @method('PATCH')
                                        <x-button
                                            type="submit"
                                            :variant="$testimonial->is_published ? 'secondary' : 'dark'"
                                            size="sm"
                                            data-loading-text="Menyimpan..."
                                        >
                                            {{ $testimonial->is_published ? 'Sembunyikan' : 'Tampilkan' }}
                                        </x-button>
                                    </form>

                                    <form method="POST" action="{{ route('admin.testimonials.destroy', $testimonial) }}" data-loading>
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
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if ($testimonials instanceof AbstractPaginator && $testimonials->hasPages())
                    <div class="pt-4">
                        {{ $testimonials->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
