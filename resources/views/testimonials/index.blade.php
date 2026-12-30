@extends('layouts.app')

@section('title', 'Ulasan & Masukan')

@php
    use Illuminate\Pagination\AbstractPaginator;

    $testimonials = $testimonials ?? collect();
    $realRatingSummary = $realRatingSummary ?? ['average' => null, 'count' => 0];
    $hasDummyTestimonials = (bool) ($hasDummyTestimonials ?? false);

    $realRatingCount = (int) ($realRatingSummary['count'] ?? 0);
    $realRatingAverage = isset($realRatingSummary['average']) && $realRatingSummary['average'] !== null
        ? (float) $realRatingSummary['average']
        : null;
    $roundedAverage = $realRatingAverage !== null ? (int) round($realRatingAverage) : 0;

    $selectedRating = (int) old('rating', 5);
    if ($selectedRating < 1 || $selectedRating > 5) {
        $selectedRating = 5;
    }

    $ratingLabels = [
        1 => 'Kurang',
        2 => 'Cukup',
        3 => 'Baik',
        4 => 'Puas',
        5 => 'Sangat puas',
    ];
@endphp

@section('content')
    <div class="mx-auto max-w-6xl space-y-12 px-4 py-12 sm:px-6 md:py-16">
        {{-- Header & Ringkasan Rating Asli --}}
        <section class="reveal flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between" aria-labelledby="heading-ulasan">
            <div class="max-w-2xl">
                <p class="text-xs font-bold uppercase tracking-widest text-sage-deep">Suara Pelanggan &amp; Pengunjung</p>
                <h1 id="heading-ulasan" class="mt-2 text-4xl font-bold text-ink sm:text-title">
                    Ulasan, Kritik &amp; Saran
                </h1>
                <p class="mt-3 text-ink-soft">
                    Bagikan pengalamanmu bersama {{ $brandName ?? config('app.name') }} atau sampaikan kritik dan saran agar ruang self photo kami terus lebih nyaman.
                </p>
            </div>

            <div class="w-full shrink-0 rounded-card border-2 border-cream-deep bg-paper p-5 lg:max-w-sm">
                <p class="text-xs font-bold uppercase tracking-widest text-sage-deep">Ringkasan Rating Asli</p>

                @if ($realRatingCount > 0 && $realRatingAverage !== null)
                    <div class="mt-3 flex flex-wrap items-center gap-3">
                        <div class="inline-flex items-center gap-0.5 text-accent" role="img" aria-label="Rata-rata rating {{ number_format($realRatingAverage, 1) }} dari 5">
                            @for ($star = 1; $star <= 5; $star++)
                                <svg
                                    class="h-5 w-5 {{ $star <= $roundedAverage ? 'fill-current' : 'fill-cream-deep text-cream-deep' }}"
                                    viewBox="0 0 20 20"
                                    aria-hidden="true"
                                >
                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.958a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.367 2.447a1 1 0 00-.364 1.118l1.287 3.958c.3.921-.755 1.688-1.54 1.118l-3.367-2.447a1 1 0 00-1.175 0l-3.367 2.447c-.784.57-1.838-.197-1.539-1.118l1.286-3.958a1 1 0 00-.364-1.118L2.07 9.385c-.783-.57-.38-1.81.588-1.81h4.162a1 1 0 00.95-.69l1.28-3.958z" />
                                </svg>
                            @endfor
                        </div>

                        <p class="font-display text-2xl font-bold text-ink">
                            {{ number_format($realRatingAverage, 1) }} <span class="text-base font-semibold text-ink-soft">/ 5</span>
                        </p>
                    </div>

                    <p class="mt-2 text-xs text-ink-soft">
                        Berdasarkan <span class="font-semibold text-ink">{{ $realRatingCount }} ulasan asli</span>. Perhitungan ini tidak mencampur data contoh.
                    </p>
                @else
                    <p class="mt-2 text-sm leading-relaxed text-ink-soft">
                        Belum ada rating asli terverifikasi. Ulasan bertanda Contoh Ulasan di bawah hanya contoh tampilan dan tidak masuk hitungan rating.
                    </p>
                @endif
            </div>
        </section>

        {{-- Form Kirim Rating, Testimoni, Kritik & Saran --}}
        <section aria-labelledby="heading-form-ulasan">
            <x-card class="reveal space-y-6 p-6 sm:p-8">
                <div class="max-w-2xl">
                    <h2 id="heading-form-ulasan" class="text-heading font-bold text-ink">
                        Tulis ulasan atau masukanmu
                    </h2>
                    <p class="mt-1 text-sm text-ink-soft">
                        Ceritakan pengalaman sesi, hal yang paling kamu sukai, maupun kritik dan saran untuk layanan kami.
                    </p>
                </div>

                @if ($errors->any())
                    <x-alert type="error" :dismissible="false">
                        <p class="font-bold">Periksa kembali data masukanmu:</p>
                        <ul class="mt-2 list-disc space-y-1 pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </x-alert>
                @endif

                <form method="POST" action="{{ route('testimonials.store') }}" class="space-y-6" data-loading>
                    @csrf

                    <div class="grid gap-5 md:grid-cols-2">
                        <div class="field">
                            <label for="testimonial-author-name" class="field-label">
                                Nama <span class="text-accent-deep">*</span>
                            </label>
                            <input
                                id="testimonial-author-name"
                                type="text"
                                name="author_name"
                                value="{{ old('author_name', auth()->user()?->name) }}"
                                maxlength="100"
                                autocomplete="name"
                                placeholder="Nama lengkap atau panggilanmu"
                                class="field-input @error('author_name') field-input-error @enderror"
                                required
                            >
                            @error('author_name')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="field">
                            <label for="testimonial-author-email" class="field-label">
                                Email <span class="font-normal text-ink-soft">(opsional)</span>
                            </label>
                            <input
                                id="testimonial-author-email"
                                type="email"
                                name="author_email"
                                value="{{ old('author_email', auth()->user()?->email) }}"
                                maxlength="150"
                                autocomplete="email"
                                placeholder="nama@email.com"
                                class="field-input @error('author_email') field-input-error @enderror"
                            >
                            <p class="field-hint">Tidak akan ditampilkan ke publik, hanya untuk keperluan verifikasi admin bila diperlukan.</p>
                            @error('author_email')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <fieldset class="field">
                        <legend class="field-label">
                            Rating pengalaman <span class="text-accent-deep">*</span>
                        </legend>
                        <div class="mt-1 flex flex-wrap gap-2.5">
                            @for ($star = 1; $star <= 5; $star++)
                                <label
                                    for="testimonial-rating-{{ $star }}"
                                    class="cursor-pointer"
                                >
                                    <input
                                        id="testimonial-rating-{{ $star }}"
                                        type="radio"
                                        name="rating"
                                        value="{{ $star }}"
                                        class="peer sr-only"
                                        @checked($selectedRating === $star)
                                        required
                                    >
                                    <span class="inline-flex items-center gap-1.5 rounded-full border-2 border-cream-deep bg-cream px-4 py-2 text-sm font-semibold text-ink transition hover:border-accent/50 hover:bg-accent-soft/60 peer-checked:border-accent peer-checked:bg-accent-soft peer-checked:text-accent-deep peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-sage-deep">
                                        <svg class="h-4 w-4 fill-accent text-accent" viewBox="0 0 20 20" aria-hidden="true">
                                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.958a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.367 2.447a1 1 0 00-.364 1.118l1.287 3.958c.3.921-.755 1.688-1.54 1.118l-3.367-2.447a1 1 0 00-1.175 0l-3.367 2.447c-.784.57-1.838-.197-1.539-1.118l1.286-3.958a1 1 0 00-.364-1.118L2.07 9.385c-.783-.57-.38-1.81.588-1.81h4.162a1 1 0 00.95-.69l1.28-3.958z" />
                                        </svg>
                                        <span>{{ $star }}</span>
                                        <span class="hidden text-xs font-medium opacity-80 sm:inline">&middot; {{ $ratingLabels[$star] }}</span>
                                    </span>
                                </label>
                            @endfor
                        </div>
                        @error('rating')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </fieldset>

                    <div class="field">
                        <label for="testimonial-comment" class="field-label">
                            Komentar / Pengalaman <span class="text-accent-deep">*</span>
                        </label>
                        <textarea
                            id="testimonial-comment"
                            name="comment"
                            rows="4"
                            minlength="5"
                            placeholder="Ceritakan bagaimana suasana ruang, hasil foto, atau kemudahan reservasi menurutmu..."
                            class="field-input @error('comment') field-input-error @enderror"
                            required
                        >{{ old('comment') }}</textarea>
                        <p class="field-hint">Minimal 5 karakter.</p>
                        @error('comment')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid gap-5 md:grid-cols-2">
                        <div class="field">
                            <label for="testimonial-criticism" class="field-label">
                                Kritik (opsional)
                            </label>
                            <textarea
                                id="testimonial-criticism"
                                name="criticism"
                                rows="3"
                                placeholder="Hal apa yang menurutmu perlu kami perbaiki?"
                                class="field-input @error('criticism') field-input-error @enderror"
                            >{{ old('criticism') }}</textarea>
                            @error('criticism')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="field">
                            <label for="testimonial-suggestion" class="field-label">
                                Saran (opsional)
                            </label>
                            <textarea
                                id="testimonial-suggestion"
                                name="suggestion"
                                rows="3"
                                placeholder="Ide properti, warna backdrop, atau fitur yang ingin kamu lihat berikutnya..."
                                class="field-input @error('suggestion') field-input-error @enderror"
                            >{{ old('suggestion') }}</textarea>
                            @error('suggestion')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="flex flex-col gap-3 border-t border-cream-deep pt-5 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-xs text-ink-soft">
                            Masukan akan ditinjau admin terlebih dahulu sebelum ditampilkan.
                        </p>

                        <x-button
                            type="submit"
                            variant="primary"
                            class="w-full shrink-0 sm:w-auto"
                            data-loading-text="Mengirim..."
                        >
                            Kirim ulasan &amp; masukan
                        </x-button>
                    </div>
                </form>
            </x-card>
        </section>

        {{-- Daftar Ulasan Terpublikasi --}}
        <section class="space-y-6" aria-labelledby="heading-daftar-ulasan">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-widest text-sage-deep">Cerita Terpublikasi</p>
                    <h2 id="heading-daftar-ulasan" class="mt-1 text-heading font-bold text-ink">
                        Apa kata mereka
                    </h2>
                </div>

                @if ($hasDummyTestimonials)
                    <p class="text-xs text-ink-soft">
                        Kartu bertanda <span class="font-semibold text-ink">Contoh Ulasan</span> tidak dihitung dalam rating asli.
                    </p>
                @endif
            </div>

            @if ($testimonials->isEmpty())
                <x-card class="py-12 text-center">
                    <h3 class="text-sub font-bold text-ink">Belum ada ulasan yang ditampilkan</h3>
                    <p class="mx-auto mt-2 max-w-md text-sm text-ink-soft">
                        Jadilah yang pertama berbagi pengalaman, kritik, atau saran menggunakan formulir di atas.
                    </p>
                </x-card>
            @else
                <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($testimonials as $testimonial)
                        @php
                            $rating = max(1, min(5, (int) $testimonial->rating));
                            $isDummy = (bool) $testimonial->is_dummy;
                            $isFromReservation = $testimonial->isFromReservation();
                        @endphp

                        <x-card class="reveal flex h-full flex-col gap-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-0.5 text-accent" role="img" aria-label="Rating {{ $rating }} dari 5">
                                    @for ($star = 1; $star <= 5; $star++)
                                        <svg
                                            class="h-4 w-4 {{ $star <= $rating ? 'fill-current' : 'fill-cream-deep text-cream-deep' }}"
                                            viewBox="0 0 20 20"
                                            aria-hidden="true"
                                        >
                                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.958a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.367 2.447a1 1 0 00-.364 1.118l1.287 3.958c.3.921-.755 1.688-1.54 1.118l-3.367-2.447a1 1 0 00-1.175 0l-3.367 2.447c-.784.57-1.838-.197-1.539-1.118l1.286-3.958a1 1 0 00-.364-1.118L2.07 9.385c-.783-.57-.38-1.81.588-1.81h4.162a1 1 0 00.95-.69l1.28-3.958z" />
                                        </svg>
                                    @endfor
                                </div>

                                @if ($isDummy)
                                    <span class="badge badge-neutral">Contoh Ulasan</span>
                                @elseif ($isFromReservation)
                                    <span class="badge badge-success">Pelanggan Terverifikasi</span>
                                @else
                                    <span class="badge badge-info">Pengunjung Publik</span>
                                @endif
                            </div>

                            <blockquote class="flex-1 text-sm leading-relaxed text-ink">
                                &ldquo;{{ $testimonial->comment }}&rdquo;
                            </blockquote>

                            @if (filled($testimonial->criticism) || filled($testimonial->suggestion))
                                <div class="space-y-2 rounded-xl border border-cream-deep bg-cream p-3.5 text-xs">
                                    @if (filled($testimonial->criticism))
                                        <div>
                                            <p class="font-bold uppercase tracking-wider text-accent-deep">Kritik</p>
                                            <p class="mt-0.5 leading-relaxed text-ink-soft">{{ $testimonial->criticism }}</p>
                                        </div>
                                    @endif

                                    @if (filled($testimonial->suggestion))
                                        <div @class(['border-t border-cream-deep pt-2' => filled($testimonial->criticism)])>
                                            <p class="font-bold uppercase tracking-wider text-sage-deep">Saran</p>
                                            <p class="mt-0.5 leading-relaxed text-ink-soft">{{ $testimonial->suggestion }}</p>
                                        </div>
                                    @endif
                                </div>
                            @endif

                            <div class="border-t border-cream-deep pt-4">
                                <p class="font-display text-sm font-bold text-ink">
                                    {{ $testimonial->displayAuthorName() }}
                                </p>
                                @if ($testimonial->reservation?->package)
                                    <p class="text-xs text-ink-soft">
                                        {{ $testimonial->reservation->package->name }}
                                        @if ($testimonial->reservation->package->service)
                                            &bull; {{ $testimonial->reservation->package->service->name }}
                                        @endif
                                    </p>
                                @endif
                            </div>
                        </x-card>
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
