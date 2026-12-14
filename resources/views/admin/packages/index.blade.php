@extends('layouts.admin')

@section('title', 'Kelola Layanan & Paket')
@section('heading', 'Kelola Layanan & Paket')

@php
    use App\Enums\ServiceType;
    use Illuminate\Support\Collection;
    use Illuminate\Support\Facades\Storage;

    $services = $services ?? new Collection();
    $packages = $packages ?? new Collection();
    $facilities = $facilities ?? new Collection();
    $serviceTypes = $serviceTypes ?? ServiceType::cases();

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
                <p class="font-bold">Gagal menyimpan perubahan:</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        {{-- Bagian 1: Layanan --}}
        <section aria-labelledby="services-section-heading">
            <x-card class="space-y-6">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-cream-deep pb-4">
                    <div>
                        <h2 id="services-section-heading" class="text-sub font-bold text-ink">
                            Layanan
                        </h2>
                        <p class="mt-1 text-sm text-ink-soft">
                            Kelola jenis layanan studio dan on-demand beserta status keaktifannya.
                        </p>
                    </div>

                    <span class="badge badge-neutral">
                        {{ $services->count() }} layanan
                    </span>
                </div>

                {{-- Form Tambah Layanan --}}
                <form
                    method="POST"
                    action="{{ route('admin.services.store') }}"
                    enctype="multipart/form-data"
                    class="grid gap-4 rounded-xl border border-cream-deep bg-cream/60 p-4 sm:grid-cols-2 lg:grid-cols-12"
                    data-loading
                >
                    @csrf

                    <div class="sm:col-span-2 lg:col-span-12">
                        <h3 class="text-sm font-bold uppercase tracking-wider text-sage-deep">Tambah layanan baru</h3>
                    </div>

                    <div class="field lg:col-span-4">
                        <label for="create-service-name" class="field-label">Nama layanan</label>
                        <input
                            id="create-service-name"
                            type="text"
                            name="name"
                            value="{{ old('name') }}"
                            maxlength="100"
                            placeholder="Contoh: Self Photo Studio"
                            class="field-input @error('name') field-input-error @enderror"
                            required
                        >
                    </div>

                    <div class="field lg:col-span-4">
                        <label for="create-service-type" class="field-label">Tipe layanan</label>
                        <select
                            id="create-service-type"
                            name="type"
                            class="field-input @error('type') field-input-error @enderror"
                            required
                        >
                            <option value="">Pilih tipe layanan</option>
                            @foreach ($serviceTypes as $type)
                                <option value="{{ $type->value }}" @selected(old('type') === $type->value)>
                                    {{ $type->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field lg:col-span-4">
                        <label for="create-service-thumbnail" class="field-label">Thumbnail (opsional)</label>
                        <input
                            id="create-service-thumbnail"
                            type="file"
                            name="thumbnail"
                            accept=".jpg,.jpeg,.png"
                            class="{{ $fileInputClasses }} @error('thumbnail') field-input-error @enderror"
                        >
                        <p class="field-hint">Format JPG/PNG.</p>
                    </div>

                    <div class="field sm:col-span-2 lg:col-span-8">
                        <label for="create-service-description" class="field-label">Deskripsi (opsional)</label>
                        <textarea
                            id="create-service-description"
                            name="description"
                            rows="2"
                            placeholder="Deskripsi singkat tentang layanan ini..."
                            class="field-input @error('description') field-input-error @enderror"
                        >{{ old('description') }}</textarea>
                    </div>

                    <div class="flex flex-col justify-between gap-3 sm:col-span-2 lg:col-span-4">
                        <label for="create-service-active" class="flex cursor-pointer items-center gap-2.5 pt-2 text-sm font-semibold text-ink">
                            <input
                                id="create-service-active"
                                type="checkbox"
                                name="is_active"
                                value="1"
                                class="size-4 accent-sage-deep"
                                @checked((bool) old('is_active', true))
                            >
                            <span>Aktifkan layanan</span>
                        </label>

                        <x-button type="submit" variant="primary" class="w-full" data-loading-text="Menyimpan...">
                            Tambah layanan
                        </x-button>
                    </div>
                </form>

                {{-- Daftar Kartu Layanan --}}
                @if ($services->isEmpty())
                    <div class="rounded-xl border border-dashed border-cream-deep bg-cream/40 px-6 py-10 text-center">
                        <p class="text-sub font-bold text-ink">Belum ada layanan</p>
                        <p class="mx-auto mt-1 max-w-md text-sm text-ink-soft">
                            Tambahkan layanan pertama Anda melalui formulir di atas untuk mulai membuat paket sesi.
                        </p>
                    </div>
                @else
                    <div class="grid gap-4 md:grid-cols-2">
                        @foreach ($services as $service)
                            @php
                                $serviceThumbnail = $resolvePublicMedia($service->thumbnail);
                                $serviceTypeLabel = $service->type instanceof ServiceType
                                    ? $service->type->label()
                                    : (string) $service->type;
                                $isOnDemand = $service->type === ServiceType::OnDemand;
                                $packagesCount = (int) ($service->packages_count ?? ($service->relationLoaded('packages') ? $service->packages->count() : 0));
                                $schedulesCount = (int) ($service->schedules_count ?? ($service->relationLoaded('schedules') ? $service->schedules->count() : 0));
                                $galleriesCount = (int) ($service->galleries_count ?? ($service->relationLoaded('galleries') ? $service->galleries->count() : 0));
                                $canDeleteService = $packagesCount === 0 && $schedulesCount === 0 && $galleriesCount === 0;
                            @endphp

                            <article
                                class="flex flex-col justify-between gap-4 rounded-xl border-2 border-cream-deep bg-cream/30 p-5"
                                aria-labelledby="service-card-{{ $service->id }}"
                            >
                                <div class="space-y-4">
                                    <x-photo
                                        :src="$serviceThumbnail"
                                        :alt="$service->name"
                                        :tone="$isOnDemand ? 'blush' : 'sage'"
                                        ratio="16 / 9"
                                        class="rounded-xl border border-cream-deep"
                                    />

                                    <div class="space-y-2">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="badge {{ $isOnDemand ? 'badge-info' : 'badge-neutral' }}">
                                                {{ $serviceTypeLabel }}
                                            </span>

                                            <span class="badge {{ $service->is_active ? 'badge-success' : 'badge-neutral' }}">
                                                {{ $service->is_active ? 'Aktif' : 'Nonaktif' }}
                                            </span>
                                        </div>

                                        <h3 id="service-card-{{ $service->id }}" class="text-lg font-bold text-ink">
                                            {{ $service->name }}
                                        </h3>

                                        @if (filled($service->description))
                                            <p class="text-sm text-ink-soft">{{ $service->description }}</p>
                                        @endif

                                        <p class="text-xs font-semibold text-ink-soft">
                                            {{ $packagesCount }} paket &bull; {{ $schedulesCount }} jadwal &bull; {{ $galleriesCount }} galeri
                                        </p>
                                    </div>
                                </div>

                                <div class="space-y-3 border-t border-cream-deep pt-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <form method="POST" action="{{ route('admin.services.toggle', $service) }}" data-loading>
                                            @csrf
                                            @method('PATCH')
                                            <x-button
                                                type="submit"
                                                :variant="$service->is_active ? 'secondary' : 'dark'"
                                                size="sm"
                                                data-loading-text="Menyimpan..."
                                            >
                                                {{ $service->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </x-button>
                                        </form>

                                        @if ($canDeleteService)
                                            <form method="POST" action="{{ route('admin.services.destroy', $service) }}" data-loading>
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
                                        @else
                                            <span class="text-xs text-ink-soft">
                                                Hapus dinonaktifkan karena masih memiliki paket/jadwal/galeri.
                                            </span>
                                        @endif
                                    </div>

                                    <details class="rounded-xl border border-cream-deep bg-paper p-3">
                                        <summary class="cursor-pointer select-none text-sm font-bold text-sage-deep hover:text-ink">
                                            Edit layanan
                                        </summary>

                                        <form
                                            method="POST"
                                            action="{{ route('admin.services.update', $service) }}"
                                            enctype="multipart/form-data"
                                            class="mt-4 grid gap-3 sm:grid-cols-2"
                                            data-loading
                                        >
                                            @csrf
                                            @method('PUT')

                                            <div class="field">
                                                <label for="edit-service-{{ $service->id }}-name" class="field-label">Nama layanan</label>
                                                <input
                                                    id="edit-service-{{ $service->id }}-name"
                                                    type="text"
                                                    name="name"
                                                    value="{{ $service->name }}"
                                                    maxlength="100"
                                                    class="field-input"
                                                    required
                                                >
                                            </div>

                                            <div class="field">
                                                <label for="edit-service-{{ $service->id }}-type" class="field-label">Tipe layanan</label>
                                                <select
                                                    id="edit-service-{{ $service->id }}-type"
                                                    name="type"
                                                    class="field-input"
                                                    required
                                                >
                                                    @foreach ($serviceTypes as $type)
                                                        <option
                                                            value="{{ $type->value }}"
                                                            @selected(($service->type instanceof ServiceType ? $service->type->value : (string) $service->type) === $type->value)
                                                        >
                                                            {{ $type->label() }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div class="field sm:col-span-2">
                                                <label for="edit-service-{{ $service->id }}-description" class="field-label">Deskripsi</label>
                                                <textarea
                                                    id="edit-service-{{ $service->id }}-description"
                                                    name="description"
                                                    rows="2"
                                                    class="field-input"
                                                >{{ $service->description }}</textarea>
                                            </div>

                                            <div class="field sm:col-span-2">
                                                <label for="edit-service-{{ $service->id }}-thumbnail" class="field-label">Ganti thumbnail (opsional)</label>
                                                <input
                                                    id="edit-service-{{ $service->id }}-thumbnail"
                                                    type="file"
                                                    name="thumbnail"
                                                    accept=".jpg,.jpeg,.png"
                                                    class="{{ $fileInputClasses }}"
                                                >
                                            </div>

                                            <div class="flex flex-wrap items-center justify-between gap-3 sm:col-span-2">
                                                <label for="edit-service-{{ $service->id }}-active" class="flex cursor-pointer items-center gap-2 text-sm font-semibold text-ink">
                                                    <input
                                                        id="edit-service-{{ $service->id }}-active"
                                                        type="checkbox"
                                                        name="is_active"
                                                        value="1"
                                                        class="size-4 accent-sage-deep"
                                                        @checked($service->is_active)
                                                    >
                                                    <span>Layanan aktif</span>
                                                </label>

                                                <x-button type="submit" variant="dark" size="sm" data-loading-text="Menyimpan...">
                                                    Simpan perubahan
                                                </x-button>
                                            </div>
                                        </form>
                                    </details>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </x-card>
        </section>

        {{-- Bagian 2: Paket Layanan --}}
        <section aria-labelledby="packages-section-heading">
            <x-card class="space-y-6">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-cream-deep pb-4">
                    <div>
                        <h2 id="packages-section-heading" class="text-sub font-bold text-ink">
                            Paket Layanan
                        </h2>
                        <p class="mt-1 text-sm text-ink-soft">
                            Atur harga, durasi sesi, batas jumlah orang, fasilitas, dan status unggulan paket.
                        </p>
                    </div>

                    <span class="badge badge-neutral">
                        {{ $packages->count() }} paket
                    </span>
                </div>

                {{-- Form Tambah Paket --}}
                <form
                    method="POST"
                    action="{{ route('admin.packages.store') }}"
                    enctype="multipart/form-data"
                    class="grid gap-4 rounded-xl border border-cream-deep bg-cream/60 p-4 sm:grid-cols-2 lg:grid-cols-12"
                    data-loading
                >
                    @csrf

                    <div class="sm:col-span-2 lg:col-span-12">
                        <h3 class="text-sm font-bold uppercase tracking-wider text-sage-deep">Tambah paket baru</h3>
                    </div>

                    <div class="field lg:col-span-4">
                        <label for="create-package-service" class="field-label">Layanan</label>
                        <select
                            id="create-package-service"
                            name="service_id"
                            class="field-input @error('service_id') field-input-error @enderror"
                            required
                        >
                            <option value="">Pilih layanan</option>
                            @foreach ($services as $service)
                                <option value="{{ $service->id }}" @selected((string) old('service_id') === (string) $service->id)>
                                    {{ $service->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field lg:col-span-4">
                        <label for="create-package-name" class="field-label">Nama paket</label>
                        <input
                            id="create-package-name"
                            type="text"
                            name="name"
                            value="{{ old('name') }}"
                            maxlength="100"
                            placeholder="Contoh: Paket Duo"
                            class="field-input @error('name') field-input-error @enderror"
                            required
                        >
                    </div>

                    <div class="field lg:col-span-4">
                        <label for="create-package-price" class="field-label">Harga (Rp)</label>
                        <input
                            id="create-package-price"
                            type="number"
                            name="price"
                            value="{{ old('price') }}"
                            min="0"
                            placeholder="120000"
                            class="field-input @error('price') field-input-error @enderror"
                            required
                        >
                    </div>

                    <div class="field lg:col-span-3">
                        <label for="create-package-duration" class="field-label">Durasi (menit)</label>
                        <input
                            id="create-package-duration"
                            type="number"
                            name="duration_minutes"
                            value="{{ old('duration_minutes') }}"
                            min="1"
                            placeholder="30"
                            class="field-input @error('duration_minutes') field-input-error @enderror"
                            required
                        >
                    </div>

                    <div class="field lg:col-span-3">
                        <label for="create-package-max-people" class="field-label">Maks. orang</label>
                        <input
                            id="create-package-max-people"
                            type="number"
                            name="max_people"
                            value="{{ old('max_people') }}"
                            min="1"
                            placeholder="4"
                            class="field-input @error('max_people') field-input-error @enderror"
                            required
                        >
                    </div>

                    <div class="field sm:col-span-2 lg:col-span-6">
                        <label for="create-package-cover" class="field-label">Gambar sampul (opsional)</label>
                        <input
                            id="create-package-cover"
                            type="file"
                            name="cover_image"
                            accept=".jpg,.jpeg,.png"
                            class="{{ $fileInputClasses }} @error('cover_image') field-input-error @enderror"
                        >
                        <p class="field-hint">Format JPG/PNG.</p>
                    </div>

                    <div class="field sm:col-span-2 lg:col-span-12">
                        <label for="create-package-description" class="field-label">Deskripsi (opsional)</label>
                        <textarea
                            id="create-package-description"
                            name="description"
                            rows="2"
                            placeholder="Jelaskan detail isi paket dan benefitnya..."
                            class="field-input @error('description') field-input-error @enderror"
                        >{{ old('description') }}</textarea>
                    </div>

                    @if ($facilities->isNotEmpty())
                        <fieldset class="sm:col-span-2 lg:col-span-12">
                            <legend class="field-label mb-2">Fasilitas yang termasuk</legend>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($facilities as $facility)
                                    @php
                                        $checkedCreateFacility = in_array(
                                            (string) $facility->id,
                                            array_map('strval', (array) old('facility_ids', [])),
                                            true
                                        );
                                    @endphp
                                    <label
                                        for="create-package-facility-{{ $facility->id }}"
                                        class="inline-flex cursor-pointer items-center gap-2 rounded-full border border-cream-deep bg-paper px-3.5 py-1.5 text-xs font-semibold text-ink transition hover:border-sage-deep has-[:checked]:border-sage-deep has-[:checked]:bg-sage-soft"
                                    >
                                        <input
                                            id="create-package-facility-{{ $facility->id }}"
                                            type="checkbox"
                                            name="facility_ids[]"
                                            value="{{ $facility->id }}"
                                            class="size-3.5 accent-sage-deep"
                                            @checked($checkedCreateFacility)
                                        >
                                        <span>{{ $facility->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @endif

                    <div class="flex flex-wrap items-center justify-between gap-4 sm:col-span-2 lg:col-span-12">
                        <div class="flex flex-wrap items-center gap-5">
                            <label for="create-package-active" class="flex cursor-pointer items-center gap-2 text-sm font-semibold text-ink">
                                <input
                                    id="create-package-active"
                                    type="checkbox"
                                    name="is_active"
                                    value="1"
                                    class="size-4 accent-sage-deep"
                                    @checked((bool) old('is_active', true))
                                >
                                <span>Aktifkan paket</span>
                            </label>

                            <label for="create-package-featured" class="flex cursor-pointer items-center gap-2 text-sm font-semibold text-ink">
                                <input
                                    id="create-package-featured"
                                    type="checkbox"
                                    name="is_featured"
                                    value="1"
                                    class="size-4 accent-accent"
                                    @checked((bool) old('is_featured', false))
                                >
                                <span>Tandai sebagai unggulan</span>
                            </label>
                        </div>

                        <x-button type="submit" variant="primary" data-loading-text="Menyimpan...">
                            Tambah paket
                        </x-button>
                    </div>
                </form>

                {{-- Daftar Kartu Paket --}}
                @if ($packages->isEmpty())
                    <div class="rounded-xl border border-dashed border-cream-deep bg-cream/40 px-6 py-10 text-center">
                        <p class="text-sub font-bold text-ink">Belum ada paket layanan</p>
                        <p class="mx-auto mt-1 max-w-md text-sm text-ink-soft">
                            Buat paket layanan baru menggunakan formulir di atas agar pelanggan dapat memilih paket saat reservasi.
                        </p>
                    </div>
                @else
                    <div class="grid gap-5 md:grid-cols-2">
                        @foreach ($packages as $package)
                            @php
                                $packageCover = $resolvePublicMedia($package->cover_image);
                                $isOnDemandPackage = $package->service?->type === ServiceType::OnDemand;
                                $reservationsCount = (int) ($package->reservations_count ?? ($package->relationLoaded('reservations') ? $package->reservations->count() : 0));
                                $packageFacilityIds = $package->facilities
                                    ->pluck('id')
                                    ->map(fn ($id) => (string) $id)
                                    ->all();
                            @endphp

                            <article
                                class="flex flex-col justify-between gap-4 rounded-xl border-2 p-5 {{ $package->is_featured ? 'border-accent bg-paper shadow-pop' : 'border-cream-deep bg-cream/30' }}"
                                aria-labelledby="package-card-{{ $package->id }}"
                            >
                                <div class="space-y-4">
                                    <x-photo
                                        :src="$packageCover"
                                        :alt="$package->name"
                                        :tone="$isOnDemandPackage ? 'blush' : 'sage'"
                                        ratio="4 / 3"
                                        class="rounded-xl border border-cream-deep"
                                    />

                                    <div class="space-y-2.5">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="text-xs font-bold uppercase tracking-wider text-sage-deep">
                                                {{ $package->service?->name ?? 'Layanan' }}
                                            </span>

                                            <div class="flex flex-wrap items-center gap-1.5">
                                                @if ($package->is_featured)
                                                    <span class="badge border-accent bg-accent text-white">Unggulan</span>
                                                @endif

                                                <span class="badge {{ $package->is_active ? 'badge-success' : 'badge-neutral' }}">
                                                    {{ $package->is_active ? 'Aktif' : 'Nonaktif' }}
                                                </span>
                                            </div>
                                        </div>

                                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                                            <h3 id="package-card-{{ $package->id }}" class="text-lg font-bold text-ink">
                                                {{ $package->name }}
                                            </h3>

                                            <p class="font-display text-xl font-bold text-accent-deep">
                                                Rp {{ number_format($package->price, 0, ',', '.') }}
                                            </p>
                                        </div>

                                        <p class="text-xs font-semibold text-ink-soft">
                                            {{ $package->duration_minutes }} menit &bull; Maks. {{ $package->max_people }} orang
                                        </p>

                                        @if (filled($package->description))
                                            <p class="text-sm text-ink-soft">{{ $package->description }}</p>
                                        @endif

                                        @if ($package->facilities->isNotEmpty())
                                            <ul class="flex flex-wrap gap-1.5 pt-1" aria-label="Fasilitas paket {{ $package->name }}">
                                                @foreach ($package->facilities as $facility)
                                                    <li class="badge badge-neutral">
                                                        {{ $facility->name }}
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @else
                                            <p class="text-xs text-ink-soft">Belum ada fasilitas dipilih.</p>
                                        @endif
                                    </div>
                                </div>

                                <div class="space-y-3 border-t border-cream-deep pt-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <form method="POST" action="{{ route('admin.packages.toggle', $package) }}" data-loading>
                                            @csrf
                                            @method('PATCH')
                                            <x-button
                                                type="submit"
                                                :variant="$package->is_active ? 'secondary' : 'dark'"
                                                size="sm"
                                                data-loading-text="Menyimpan..."
                                            >
                                                {{ $package->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </x-button>
                                        </form>

                                        @if ($reservationsCount === 0)
                                            <form method="POST" action="{{ route('admin.packages.destroy', $package) }}" data-loading>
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
                                        @else
                                            <span class="text-xs text-ink-soft">
                                                Memiliki {{ $reservationsCount }} reservasi (tidak dapat dihapus).
                                            </span>
                                        @endif
                                    </div>

                                    <details class="rounded-xl border border-cream-deep bg-paper p-3">
                                        <summary class="cursor-pointer select-none text-sm font-bold text-sage-deep hover:text-ink">
                                            Edit paket
                                        </summary>

                                        <form
                                            method="POST"
                                            action="{{ route('admin.packages.update', $package) }}"
                                            enctype="multipart/form-data"
                                            class="mt-4 grid gap-3 sm:grid-cols-2"
                                            data-loading
                                        >
                                            @csrf
                                            @method('PUT')

                                            <div class="field">
                                                <label for="edit-package-{{ $package->id }}-service" class="field-label">Layanan</label>
                                                <select
                                                    id="edit-package-{{ $package->id }}-service"
                                                    name="service_id"
                                                    class="field-input"
                                                    required
                                                >
                                                    @foreach ($services as $service)
                                                        <option value="{{ $service->id }}" @selected((int) $package->service_id === (int) $service->id)>
                                                            {{ $service->name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div class="field">
                                                <label for="edit-package-{{ $package->id }}-name" class="field-label">Nama paket</label>
                                                <input
                                                    id="edit-package-{{ $package->id }}-name"
                                                    type="text"
                                                    name="name"
                                                    value="{{ $package->name }}"
                                                    maxlength="100"
                                                    class="field-input"
                                                    required
                                                >
                                            </div>

                                            <div class="field">
                                                <label for="edit-package-{{ $package->id }}-price" class="field-label">Harga (Rp)</label>
                                                <input
                                                    id="edit-package-{{ $package->id }}-price"
                                                    type="number"
                                                    name="price"
                                                    value="{{ $package->price }}"
                                                    min="0"
                                                    class="field-input"
                                                    required
                                                >
                                            </div>

                                            <div class="field">
                                                <label for="edit-package-{{ $package->id }}-duration" class="field-label">Durasi (menit)</label>
                                                <input
                                                    id="edit-package-{{ $package->id }}-duration"
                                                    type="number"
                                                    name="duration_minutes"
                                                    value="{{ $package->duration_minutes }}"
                                                    min="1"
                                                    class="field-input"
                                                    required
                                                >
                                            </div>

                                            <div class="field">
                                                <label for="edit-package-{{ $package->id }}-max-people" class="field-label">Maks. orang</label>
                                                <input
                                                    id="edit-package-{{ $package->id }}-max-people"
                                                    type="number"
                                                    name="max_people"
                                                    value="{{ $package->max_people }}"
                                                    min="1"
                                                    class="field-input"
                                                    required
                                                >
                                            </div>

                                            <div class="field">
                                                <label for="edit-package-{{ $package->id }}-cover" class="field-label">Ganti sampul (opsional)</label>
                                                <input
                                                    id="edit-package-{{ $package->id }}-cover"
                                                    type="file"
                                                    name="cover_image"
                                                    accept=".jpg,.jpeg,.png"
                                                    class="{{ $fileInputClasses }}"
                                                >
                                            </div>

                                            <div class="field sm:col-span-2">
                                                <label for="edit-package-{{ $package->id }}-description" class="field-label">Deskripsi</label>
                                                <textarea
                                                    id="edit-package-{{ $package->id }}-description"
                                                    name="description"
                                                    rows="2"
                                                    class="field-input"
                                                >{{ $package->description }}</textarea>
                                            </div>

                                            @if ($facilities->isNotEmpty())
                                                <fieldset class="sm:col-span-2">
                                                    <legend class="field-label mb-2">Fasilitas</legend>
                                                    <div class="flex flex-wrap gap-2">
                                                        @foreach ($facilities as $facility)
                                                            <label
                                                                for="edit-package-{{ $package->id }}-facility-{{ $facility->id }}"
                                                                class="inline-flex cursor-pointer items-center gap-2 rounded-full border border-cream-deep bg-cream/60 px-3 py-1 text-xs font-semibold text-ink transition hover:border-sage-deep has-[:checked]:border-sage-deep has-[:checked]:bg-sage-soft"
                                                            >
                                                                <input
                                                                    id="edit-package-{{ $package->id }}-facility-{{ $facility->id }}"
                                                                    type="checkbox"
                                                                    name="facility_ids[]"
                                                                    value="{{ $facility->id }}"
                                                                    class="size-3.5 accent-sage-deep"
                                                                    @checked(in_array((string) $facility->id, $packageFacilityIds, true))
                                                                >
                                                                <span>{{ $facility->name }}</span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                </fieldset>
                                            @endif

                                            <div class="flex flex-wrap items-center justify-between gap-3 sm:col-span-2">
                                                <div class="flex flex-wrap items-center gap-4">
                                                    <label for="edit-package-{{ $package->id }}-active" class="flex cursor-pointer items-center gap-2 text-sm font-semibold text-ink">
                                                        <input
                                                            id="edit-package-{{ $package->id }}-active"
                                                            type="checkbox"
                                                            name="is_active"
                                                            value="1"
                                                            class="size-4 accent-sage-deep"
                                                            @checked($package->is_active)
                                                        >
                                                        <span>Aktif</span>
                                                    </label>

                                                    <label for="edit-package-{{ $package->id }}-featured" class="flex cursor-pointer items-center gap-2 text-sm font-semibold text-ink">
                                                        <input
                                                            id="edit-package-{{ $package->id }}-featured"
                                                            type="checkbox"
                                                            name="is_featured"
                                                            value="1"
                                                            class="size-4 accent-accent"
                                                            @checked($package->is_featured)
                                                        >
                                                        <span>Unggulan</span>
                                                    </label>
                                                </div>

                                                <x-button type="submit" variant="dark" size="sm" data-loading-text="Menyimpan...">
                                                    Simpan perubahan
                                                </x-button>
                                            </div>
                                        </form>
                                    </details>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </x-card>
        </section>

        {{-- Bagian 3: Fasilitas --}}
        <section aria-labelledby="facilities-section-heading">
            <x-card class="space-y-6">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-cream-deep pb-4">
                    <div>
                        <h2 id="facilities-section-heading" class="text-sub font-bold text-ink">
                            Fasilitas
                        </h2>
                        <p class="mt-1 text-sm text-ink-soft">
                            Daftar fasilitas yang dapat dipasangkan ke berbagai paket layanan.
                        </p>
                    </div>

                    <span class="badge badge-neutral">
                        {{ $facilities->count() }} fasilitas
                    </span>
                </div>

                {{-- Form Tambah Fasilitas --}}
                <form
                    method="POST"
                    action="{{ route('admin.facilities.store') }}"
                    class="grid items-end gap-4 rounded-xl border border-cream-deep bg-cream/60 p-4 sm:grid-cols-12"
                    data-loading
                >
                    @csrf

                    <div class="field sm:col-span-5">
                        <label for="create-facility-name" class="field-label">Nama fasilitas</label>
                        <input
                            id="create-facility-name"
                            type="text"
                            name="name"
                            value="{{ old('name') }}"
                            maxlength="100"
                            placeholder="Contoh: Cetak 2 Foto 4R"
                            class="field-input @error('name') field-input-error @enderror"
                            required
                        >
                    </div>

                    <div class="field sm:col-span-4">
                        <label for="create-facility-icon" class="field-label">Kunci ikon (opsional)</label>
                        <input
                            id="create-facility-icon"
                            type="text"
                            name="icon"
                            value="{{ old('icon') }}"
                            maxlength="50"
                            placeholder="Contoh: camera"
                            class="field-input @error('icon') field-input-error @enderror"
                        >
                    </div>

                    <div class="sm:col-span-3">
                        <x-button type="submit" variant="primary" class="w-full" data-loading-text="Menyimpan...">
                            Tambah fasilitas
                        </x-button>
                    </div>
                </form>

                {{-- Daftar Fasilitas --}}
                @if ($facilities->isEmpty())
                    <div class="rounded-xl border border-dashed border-cream-deep bg-cream/40 px-6 py-10 text-center">
                        <p class="text-sub font-bold text-ink">Belum ada fasilitas</p>
                        <p class="mx-auto mt-1 max-w-md text-sm text-ink-soft">
                            Tambahkan fasilitas seperti cetak foto, softcopy Google Drive, atau properti studio melalui form di atas.
                        </p>
                    </div>
                @else
                    <div class="space-y-3">
                        @foreach ($facilities as $facility)
                            @php
                                $facilityPackagesCount = (int) ($facility->packages_count ?? ($facility->relationLoaded('packages') ? $facility->packages->count() : 0));
                            @endphp

                            <div class="flex flex-col gap-3 rounded-xl border-2 border-cream-deep bg-cream/30 p-4 lg:flex-row lg:items-center lg:justify-between">
                                <div class="space-y-1">
                                    <p class="font-bold text-ink">{{ $facility->name }}</p>
                                    <div class="flex flex-wrap items-center gap-2 text-xs text-ink-soft">
                                        <span>
                                            Ikon:
                                            <code class="rounded bg-cream-deep px-1.5 py-0.5 font-mono text-ink">{{ filled($facility->icon) ? $facility->icon : '-' }}</code>
                                        </span>
                                        <span>&bull;</span>
                                        <span>Digunakan pada {{ $facilityPackagesCount }} paket</span>
                                    </div>
                                </div>

                                <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
                                    <form
                                        method="POST"
                                        action="{{ route('admin.facilities.update', $facility) }}"
                                        class="flex flex-wrap items-center gap-2"
                                        data-loading
                                    >
                                        @csrf
                                        @method('PUT')

                                        <label for="edit-facility-{{ $facility->id }}-name" class="sr-only">
                                            Nama fasilitas {{ $facility->name }}
                                        </label>
                                        <input
                                            id="edit-facility-{{ $facility->id }}-name"
                                            type="text"
                                            name="name"
                                            value="{{ $facility->name }}"
                                            maxlength="100"
                                            class="field-input sm:w-52"
                                            required
                                        >

                                        <label for="edit-facility-{{ $facility->id }}-icon" class="sr-only">
                                            Kunci ikon {{ $facility->name }}
                                        </label>
                                        <input
                                            id="edit-facility-{{ $facility->id }}-icon"
                                            type="text"
                                            name="icon"
                                            value="{{ $facility->icon }}"
                                            maxlength="50"
                                            placeholder="Ikon (opsional)"
                                            class="field-input sm:w-36"
                                        >

                                        <x-button type="submit" variant="dark" size="sm" data-loading-text="Menyimpan...">
                                            Simpan
                                        </x-button>
                                    </form>

                                    <form method="POST" action="{{ route('admin.facilities.destroy', $facility) }}" data-loading>
                                        @csrf
                                        @method('DELETE')
                                        <x-button type="submit" variant="danger" size="sm" data-loading-text="Menghapus...">
                                            Hapus
                                        </x-button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>
        </section>
    </div>
@endsection
