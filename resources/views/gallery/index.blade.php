@extends('layouts.app')

@section('title', 'Galeri')

@php
    use Illuminate\Pagination\AbstractPaginator;
    use Illuminate\Support\Facades\Storage;

    $services = $services ?? collect();
    $galleries = $galleries ?? collect();
    $selectedServiceId = $selectedServiceId ?? null;

    $resolveSlotUrl = static function (string $slotKey): ?string {
        $slot = config('assets.slots.'.$slotKey);

        if (is_array($slot)) {
            return $slot['url'] ?? $slot['src'] ?? $slot['path'] ?? null;
        }

        return is_string($slot) && $slot !== '' ? $slot : null;
    };

    $resolveMedia = static function (?string $path, ?string $fallbackSlot = null) use ($resolveSlotUrl): ?string {
        if (filled($path)) {
            if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
                return $path;
            }

            return Storage::disk('public')->url($path);
        }

        return $fallbackSlot ? $resolveSlotUrl($fallbackSlot) : null;
    };
@endphp

@section('content')
    <div class="mx-auto max-w-6xl space-y-10 px-4 py-12 sm:px-6 md:py-16">
        {{-- Header & Filter Layanan --}}
        <section class="reveal" aria-labelledby="heading-galeri-halaman">
            <p class="text-xs font-bold uppercase tracking-widest text-sage-deep">Inspirasi Pose &amp; Hasil Sesi</p>
            <h1 id="heading-galeri-halaman" class="mt-2 text-4xl font-bold text-ink sm:text-title">
                Galeri Self Photo
            </h1>
            <p class="mt-3 max-w-2xl text-ink-soft">
                Kumpulan momen pilihan dari ruang studio maupun sesi On-Demand di rumah pelanggan.
            </p>

            <nav class="mt-8 flex flex-wrap items-center gap-2" aria-label="Filter galeri berdasarkan layanan">
                <a
                    href="{{ route('gallery.index') }}"
                    class="btn btn-sm {{ blank($selectedServiceId) ? 'btn-dark' : 'btn-secondary' }}"
                    @if (blank($selectedServiceId)) aria-current="page" @endif
                >
                    Semua layanan
                </a>

                @foreach ($services as $service)
                    @php
                        $isActiveService = filled($selectedServiceId) && (string) $selectedServiceId === (string) $service->id;
                    @endphp
                    <a
                        href="{{ route('gallery.index', ['service' => $service->id]) }}"
                        class="btn btn-sm {{ $isActiveService ? 'btn-dark' : 'btn-secondary' }}"
                        @if ($isActiveService) aria-current="page" @endif
                    >
                        {{ $service->name }}
                    </a>
                @endforeach
            </nav>
        </section>

        {{-- Grid Album Galeri --}}
        <section aria-label="Daftar album galeri">
            @if ($galleries->isEmpty())
                <x-card class="text-center">
                    <p class="font-display text-sub font-bold text-ink">Belum ada album galeri tersedia</p>
                    <p class="mt-2 text-sm text-ink-soft">
                        @if (filled($selectedServiceId))
                            Belum ada album pada layanan yang dipilih. Tampilkan seluruh album untuk melihat koleksi lainnya.
                        @else
                            Album foto hasil sesi akan segera kami tampilkan di halaman ini.
                        @endif
                    </p>
                    <div class="mt-5 flex flex-wrap justify-center gap-3">
                        @if (filled($selectedServiceId))
                            <x-button :href="route('gallery.index')" variant="primary" size="sm">Tampilkan semua album</x-button>
                        @endif
                        <x-button :href="route('services.index')" variant="secondary" size="sm">Lihat layanan</x-button>
                    </div>
                </x-card>
            @else
                <div class="flex flex-wrap items-stretch justify-center gap-6">
                    @foreach ($galleries as $gallery)
                        @php
                            $previewImages = $gallery->relationLoaded('images') ? $gallery->images->take(4) : collect();
                            $coverPath = $gallery->cover_image ?: $previewImages->first()?->image_path;
                            $galleryCover = $resolveMedia($coverPath, 'gallery_fallback');
                            $photoCount = $gallery->images_count ?? ($gallery->relationLoaded('images') ? $gallery->images->count() : 0);
                        @endphp

                        <x-card class="reveal flex w-full flex-col overflow-hidden p-0 md:w-[calc(50%-0.75rem)] lg:w-[calc((100%-3rem)/3)]">
                            <!-- IMAGE SLOT: gallery_fallback | Posisi: Cover album halaman galeri | Rasio: 4:3 | Sumber: config('assets.slots.gallery_fallback') -->
                            <x-photo
                                :src="$galleryCover"
                                :alt="$gallery->title"
                                :tone="$loop->even ? 'sand' : 'sage'"
                                ratio="4 / 3"
                                class="border-b-2 border-cream-deep"
                            />

                            <div class="flex flex-1 flex-col p-6">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="badge badge-neutral">
                                        {{ $gallery->service?->name ?? 'Studio' }}
                                    </span>
                                    <span class="text-xs font-semibold text-ink-soft">
                                        {{ $photoCount }} foto
                                    </span>
                                </div>

                                <h2 class="mt-3 text-sub font-bold text-ink">{{ $gallery->title }}</h2>

                                @if ($gallery->description)
                                    <p class="mt-2 text-sm text-ink-soft">{{ $gallery->description }}</p>
                                @endif

                                @if ($previewImages->isNotEmpty())
                                    <div class="mt-auto pt-5">
                                        <p class="text-xs font-bold uppercase tracking-wider text-sage-deep">Pratinjau foto</p>
                                        <div class="mt-2 grid grid-cols-4 gap-2">
                                            @foreach ($previewImages as $image)
                                                @php
                                                    $thumbSrc = $resolveMedia($image->image_path, 'gallery_fallback');
                                                @endphp
                                                <x-photo
                                                    :src="$thumbSrc"
                                                    :alt="$image->caption ?: $gallery->title"
                                                    tone="sage"
                                                    ratio="1 / 1"
                                                    class="rounded-lg border border-cream-deep"
                                                    :title="$image->caption"
                                                />
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </x-card>
                    @endforeach
                </div>

                @if ($galleries instanceof AbstractPaginator && $galleries->hasPages())
                    <div class="mt-10">
                        {{ $galleries->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
