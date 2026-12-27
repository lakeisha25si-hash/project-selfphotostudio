@extends('layouts.admin')

@section('title', 'Kelola Galeri')
@section('heading', 'Kelola Galeri')

@php
    use Illuminate\Pagination\AbstractPaginator;
    use Illuminate\Support\Collection;
    use Illuminate\Support\Facades\Storage;

    $services = $services ?? new Collection();
    $galleries = $galleries ?? new Collection();

    $resolvePublicMedia = static function (?string $path): ?string {
        if (! filled($path)) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return $path;
        }

        return Storage::disk('public')->url($path);
    };

    $fileInputClasses = 'field-input file:mr-4 file:rounded-full file:border-0 file:bg-sage-soft file:px-4 file:py-1.5 file:text-xs file:font-semibold file:text-sage-deep hover:file:bg-sage-deep hover:file:text-white';
@endphp

@section('content')
    <div class="space-y-8">
        @if ($errors->any())
            <x-alert type="error" :dismissible="false">
                <p class="font-bold">Gagal menyimpan data galeri:</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        {{-- Form Buat Album Baru --}}
        <section aria-labelledby="create-gallery-heading">
            <x-card class="space-y-5">
                <div>
                    <h2 id="create-gallery-heading" class="text-sub font-bold text-ink">
                        Buat album baru
                    </h2>
                    <p class="mt-1 text-sm text-ink-soft">
                        Tambahkan album portofolio baru dan unggah foto-foto hasil sesi sekaligus.
                    </p>
                </div>

                <form
                    method="POST"
                    action="{{ route('admin.galleries.store') }}"
                    enctype="multipart/form-data"
                    class="grid gap-4 sm:grid-cols-2 lg:grid-cols-12"
                    data-loading
                >
                    @csrf

                    <div class="field lg:col-span-4">
                        <label for="create-gallery-service" class="field-label">Layanan (opsional)</label>
                        <select
                            id="create-gallery-service"
                            name="service_id"
                            class="field-input @error('service_id') field-input-error @enderror"
                        >
                            <option value="">Umum / Tanpa layanan</option>
                            @foreach ($services as $service)
                                <option value="{{ $service->id }}" @selected((string) old('service_id') === (string) $service->id)>
                                    {{ $service->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field lg:col-span-4">
                        <label for="create-gallery-title" class="field-label">Judul album</label>
                        <input
                            id="create-gallery-title"
                            type="text"
                            name="title"
                            value="{{ old('title') }}"
                            maxlength="150"
                            placeholder="Contoh: Koleksi Wisuda November"
                            class="field-input @error('title') field-input-error @enderror"
                            required
                        >
                    </div>

                    <div class="field lg:col-span-4">
                        <label for="create-gallery-cover" class="field-label">Cover album (opsional)</label>
                        <input
                            id="create-gallery-cover"
                            type="file"
                            name="cover_image"
                            accept=".jpg,.jpeg,.png"
                            class="{{ $fileInputClasses }} @error('cover_image') field-input-error @enderror"
                        >
                        <p class="field-hint">Format JPG/PNG.</p>
                    </div>

                    <div class="field sm:col-span-2 lg:col-span-7">
                        <label for="create-gallery-description" class="field-label">Deskripsi (opsional)</label>
                        <textarea
                            id="create-gallery-description"
                            name="description"
                            rows="2"
                            placeholder="Ceritakan konsep atau tema album ini..."
                            class="field-input @error('description') field-input-error @enderror"
                        >{{ old('description') }}</textarea>
                    </div>

                    <div class="field sm:col-span-2 lg:col-span-5">
                        <label for="create-gallery-images" class="field-label">Foto album (multi-upload, opsional)</label>
                        <input
                            id="create-gallery-images"
                            type="file"
                            name="images[]"
                            multiple
                            accept=".jpg,.jpeg,.png"
                            class="{{ $fileInputClasses }} @error('images') field-input-error @enderror @error('images.*') field-input-error @enderror"
                        >
                        <p class="field-hint">Anda dapat memilih lebih dari satu foto JPG/PNG.</p>
                    </div>

                    <div class="flex justify-end sm:col-span-2 lg:col-span-12">
                        <x-button type="submit" variant="primary" data-loading-text="Menyimpan...">
                            Buat album
                        </x-button>
                    </div>
                </form>
            </x-card>
        </section>

        {{-- Daftar Album Galeri --}}
        <section class="space-y-6" aria-labelledby="gallery-list-heading">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 id="gallery-list-heading" class="text-sub font-bold text-ink">
                    Daftar album galeri
                </h2>
                <span class="badge badge-neutral">
                    {{ $galleries instanceof AbstractPaginator ? $galleries->total() : $galleries->count() }} album
                </span>
            </div>

            @if ($galleries->isEmpty())
                <x-card class="py-12 text-center">
                    <h3 class="text-sub font-bold text-ink">Belum ada album galeri</h3>
                    <p class="mx-auto mt-2 max-w-md text-sm text-ink-soft">
                        Buat album galeri pertama menggunakan formulir di atas untuk menampilkan hasil foto studio kepada pengunjung.
                    </p>
                </x-card>
            @else
                <div class="space-y-6">
                    @foreach ($galleries as $gallery)
                        @php
                            $galleryCover = $resolvePublicMedia($gallery->cover_image);
                            $galleryImages = $gallery->images ?? new Collection();
                        @endphp

                        <x-card class="space-y-6" aria-labelledby="gallery-card-{{ $gallery->id }}">
                            {{-- Ringkasan & Aksi Album --}}
                            <div class="grid gap-6 lg:grid-cols-12">
                                <div class="lg:col-span-4">
                                    <x-photo
                                        :src="$galleryCover"
                                        :alt="$gallery->title"
                                        :tone="$loop->even ? 'sand' : 'sage'"
                                        ratio="4 / 3"
                                        class="rounded-xl border border-cream-deep"
                                    />
                                </div>

                                <div class="flex flex-col justify-between gap-4 lg:col-span-8">
                                    <div class="space-y-2.5">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="badge badge-neutral">
                                                {{ $gallery->service?->name ?? 'Umum / Studio' }}
                                            </span>

                                            <span class="text-xs font-semibold text-ink-soft">
                                                {{ $galleryImages->count() }} foto
                                            </span>
                                        </div>

                                        <h3 id="gallery-card-{{ $gallery->id }}" class="text-sub font-bold text-ink">
                                            {{ $gallery->title }}
                                        </h3>

                                        @if (filled($gallery->description))
                                            <p class="text-sm text-ink-soft">{{ $gallery->description }}</p>
                                        @endif
                                    </div>

                                    <div class="space-y-3 border-t border-cream-deep pt-4">
                                        <div class="flex flex-wrap items-center justify-between gap-3">
                                            <p class="text-xs font-semibold text-ink-soft">
                                                Pengaturan album
                                            </p>

                                            <form method="POST" action="{{ route('admin.galleries.destroy', $gallery) }}" data-loading>
                                                @csrf
                                                @method('DELETE')
                                                <x-button
                                                    type="submit"
                                                    variant="danger"
                                                    size="sm"
                                                    data-loading-text="Menghapus..."
                                                >
                                                    Hapus album
                                                </x-button>
                                            </form>
                                        </div>

                                        <details class="rounded-xl border border-cream-deep bg-cream/50 p-3">
                                            <summary class="cursor-pointer select-none text-sm font-bold text-sage-deep hover:text-ink">
                                                Edit album
                                            </summary>

                                            <form
                                                method="POST"
                                                action="{{ route('admin.galleries.update', $gallery) }}"
                                                enctype="multipart/form-data"
                                                class="mt-4 grid gap-3 sm:grid-cols-2"
                                                data-loading
                                            >
                                                @csrf
                                                @method('PUT')

                                                <div class="field">
                                                    <label for="edit-gallery-{{ $gallery->id }}-service" class="field-label">Layanan (opsional)</label>
                                                    <select
                                                        id="edit-gallery-{{ $gallery->id }}-service"
                                                        name="service_id"
                                                        class="field-input"
                                                    >
                                                        <option value="">Umum / Tanpa layanan</option>
                                                        @foreach ($services as $service)
                                                            <option value="{{ $service->id }}" @selected((string) $gallery->service_id === (string) $service->id)>
                                                                {{ $service->name }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>

                                                <div class="field">
                                                    <label for="edit-gallery-{{ $gallery->id }}-title" class="field-label">Judul album</label>
                                                    <input
                                                        id="edit-gallery-{{ $gallery->id }}-title"
                                                        type="text"
                                                        name="title"
                                                        value="{{ $gallery->title }}"
                                                        maxlength="150"
                                                        class="field-input"
                                                        required
                                                    >
                                                </div>

                                                <div class="field sm:col-span-2">
                                                    <label for="edit-gallery-{{ $gallery->id }}-description" class="field-label">Deskripsi</label>
                                                    <textarea
                                                        id="edit-gallery-{{ $gallery->id }}-description"
                                                        name="description"
                                                        rows="2"
                                                        class="field-input"
                                                    >{{ $gallery->description }}</textarea>
                                                </div>

                                                <div class="field sm:col-span-2">
                                                    <label for="edit-gallery-{{ $gallery->id }}-cover" class="field-label">Ganti cover album (opsional)</label>
                                                    <input
                                                        id="edit-gallery-{{ $gallery->id }}-cover"
                                                        type="file"
                                                        name="cover_image"
                                                        accept=".jpg,.jpeg,.png"
                                                        class="{{ $fileInputClasses }}"
                                                    >
                                                </div>

                                                <div class="flex justify-end sm:col-span-2">
                                                    <x-button type="submit" variant="dark" size="sm" data-loading-text="Menyimpan...">
                                                        Simpan perubahan
                                                    </x-button>
                                                </div>
                                            </form>
                                        </details>
                                    </div>
                                </div>
                            </div>

                            {{-- Form Tambah Foto ke Album --}}
                            <form
                                method="POST"
                                action="{{ route('admin.galleries.images.store', $gallery) }}"
                                enctype="multipart/form-data"
                                class="grid items-end gap-4 rounded-xl border border-cream-deep bg-cream/60 p-4 sm:grid-cols-12"
                                data-loading
                            >
                                @csrf

                                <div class="field sm:col-span-5">
                                    <label for="add-images-{{ $gallery->id }}" class="field-label">Tambah foto ke album</label>
                                    <input
                                        id="add-images-{{ $gallery->id }}"
                                        type="file"
                                        name="images[]"
                                        multiple
                                        accept=".jpg,.jpeg,.png"
                                        class="{{ $fileInputClasses }}"
                                        required
                                    >
                                </div>

                                <div class="field sm:col-span-4">
                                    <label for="add-caption-{{ $gallery->id }}" class="field-label">Keterangan / caption (opsional)</label>
                                    <input
                                        id="add-caption-{{ $gallery->id }}"
                                        type="text"
                                        name="caption"
                                        maxlength="150"
                                        placeholder="Contoh: Pose santai"
                                        class="field-input"
                                    >
                                </div>

                                <div class="sm:col-span-3">
                                    <x-button type="submit" variant="dark" class="w-full" data-loading-text="Mengunggah...">
                                        Unggah foto
                                    </x-button>
                                </div>
                            </form>

                            {{-- Grid Foto Album --}}
                            <section class="space-y-3 border-t border-cream-deep pt-4" aria-label="Daftar foto pada album {{ $gallery->title }}">
                                @if ($galleryImages->isEmpty())
                                    <p class="rounded-xl border border-dashed border-cream-deep bg-cream/30 px-4 py-6 text-center text-sm text-ink-soft">
                                        Belum ada foto di dalam album ini. Unggah foto melalui formulir di atas.
                                    </p>
                                @else
                                    <div class="grid gap-4 grid-cols-2 sm:grid-cols-3 lg:grid-cols-4">
                                        @foreach ($galleryImages as $image)
                                            @php
                                                $imageUrl = $resolvePublicMedia($image->image_path);
                                            @endphp

                                            <figure class="flex flex-col justify-between gap-2.5 rounded-xl border border-cream-deep bg-cream/30 p-2.5">
                                                <div class="space-y-2">
                                                    <x-photo
                                                        :src="$imageUrl"
                                                        :alt="$image->caption ?: $gallery->title"
                                                        tone="sage"
                                                        ratio="1 / 1"
                                                        class="rounded-lg border border-cream-deep"
                                                    />

                                                    @if (filled($image->caption))
                                                        <figcaption class="text-xs font-medium text-ink-soft">
                                                            {{ $image->caption }}
                                                        </figcaption>
                                                    @endif
                                                </div>

                                                <form method="POST" action="{{ route('admin.galleries.images.destroy', $image) }}" data-loading>
                                                    @csrf
                                                    @method('DELETE')
                                                    <x-button
                                                        type="submit"
                                                        variant="danger"
                                                        size="sm"
                                                        class="w-full"
                                                        data-loading-text="Menghapus..."
                                                    >
                                                        Hapus foto
                                                    </x-button>
                                                </form>
                                            </figure>
                                        @endforeach
                                    </div>
                                @endif
                            </section>
                        </x-card>
                    @endforeach
                </div>

                @if ($galleries instanceof AbstractPaginator && $galleries->hasPages())
                    <div class="pt-2">
                        {{ $galleries->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
