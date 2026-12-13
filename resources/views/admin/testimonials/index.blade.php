@extends('layouts.admin')

@section('title', 'Kelola Testimoni')
@section('heading', 'Kelola Testimoni')

@php
    use Illuminate\Support\Collection;

    $testimonials = $testimonials ?? new Collection();
    $selectedStatus = (string) ($selectedStatus ?? '');
    $hasActiveFilter = in_array($selectedStatus, ['published', 'pending'], true);

    $statusTabs = [
        [
            'value' => '',
            'label' => 'Semua',
            'href' => route('admin.testimonials.index'),
        ],
        [
            'value' => 'published',
            'label' => 'Ditampilkan',
            'href' => route('admin.testimonials.index', ['status' => 'published']),
        ],
        [
            'value' => 'pending',
            'label' => 'Menunggu moderasi',
            'href' => route('admin.testimonials.index', ['status' => 'pending']),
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

        {{-- Header & Tab Filter Status --}}
        <section aria-labelledby="testimonials-filter-heading">
            <x-card class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <div>
                    <h2 id="testimonials-filter-heading" class="text-sub font-bold text-ink">
                        Moderasi ulasan pelanggan
                    </h2>
                    <p class="mt-1 text-sm text-ink-soft">
                        Pilih ulasan yang layak tampil di halaman beranda atau hapus ulasan yang tidak sesuai.
                    </p>
                </div>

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
            </x-card>
        </section>

        {{-- Daftar Testimoni --}}
        <section aria-label="Daftar testimoni pelanggan">
            @if ($testimonials->isEmpty())
                <x-card class="py-12 text-center">
                    <h3 class="text-sub font-bold text-ink">
                        @if ($selectedStatus === 'published')
                            Belum ada testimoni yang ditampilkan
                        @elseif ($selectedStatus === 'pending')
                            Tidak ada testimoni menunggu moderasi
                        @else
                            Belum ada testimoni pelanggan
                        @endif
                    </h3>
                    <p class="mx-auto mt-2 max-w-md text-sm text-ink-soft">
                        @if ($hasActiveFilter)
                            Tidak ada ulasan dengan status ini saat ini. Anda dapat melihat seluruh ulasan yang masuk.
                        @else
                            Ulasan dari pelanggan setelah menyelesaikan sesi foto akan tampil di sini untuk dimoderasi.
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

                                            <span class="badge {{ $testimonial->is_published ? 'badge-success' : 'badge-warning' }}">
                                                {{ $testimonial->is_published ? 'Ditampilkan' : 'Menunggu moderasi' }}
                                            </span>
                                        </div>

                                        <h3 id="testimonial-author-{{ $testimonial->id }}" class="pt-1 font-display text-lg font-bold text-ink">
                                            {{ $testimonial->user?->name ?? 'Pelanggan' }}
                                        </h3>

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

                @if (method_exists($testimonials, 'links'))
                    <div class="pt-4">
                        {{ $testimonials->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
