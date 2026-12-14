<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ServiceType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreFacilityRequest;
use App\Http\Requests\Admin\StorePackageRequest;
use App\Http\Requests\Admin\StoreServiceRequest;
use App\Http\Requests\Admin\UpdateFacilityRequest;
use App\Http\Requests\Admin\UpdatePackageRequest;
use App\Http\Requests\Admin\UpdateServiceRequest;
use App\Models\Facility;
use App\Models\Package;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PackageController extends Controller
{
    /**
     * Tampilkan halaman manajemen layanan, paket, dan fasilitas studio.
     */
    public function index(): View
    {
        $services = Service::query()
            ->withCount(['packages', 'schedules', 'galleries'])
            ->orderBy('id')
            ->get();

        $packages = Package::query()
            ->with(['service', 'facilities'])
            ->withCount('reservations')
            ->orderBy('service_id')
            ->orderBy('price')
            ->get();

        $facilities = Facility::query()
            ->withCount('packages')
            ->orderBy('name')
            ->get();

        $serviceTypes = ServiceType::cases();

        return view('admin.packages.index', compact(
            'services',
            'packages',
            'facilities',
            'serviceTypes',
        ));
    }

    /**
     * Simpan layanan baru beserta gambar thumbnail opsional.
     */
    public function storeService(StoreServiceRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $thumbnailPath = $request->hasFile('thumbnail')
            ? $request->file('thumbnail')->store('services', 'public')
            : null;

        Service::query()->create([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'description' => $validated['description'] ?? null,
            'thumbnail' => $thumbnailPath,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.packages.index')
            ->with('success', 'Layanan baru berhasil ditambahkan.');
    }

    /**
     * Perbarui data layanan dan ganti gambar thumbnail bila diunggah ulang.
     */
    public function updateService(UpdateServiceRequest $request, Service $service): RedirectResponse
    {
        $validated = $request->validated();
        $oldThumbnail = $service->thumbnail;
        $thumbnailPath = $oldThumbnail;

        if ($request->hasFile('thumbnail')) {
            $thumbnailPath = $request->file('thumbnail')->store('services', 'public');
        }

        $service->update([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'description' => $validated['description'] ?? null,
            'thumbnail' => $thumbnailPath,
            'is_active' => $request->boolean('is_active'),
        ]);

        if ($request->hasFile('thumbnail')) {
            $this->deletePublicFile($oldThumbnail);
        }

        return redirect()
            ->route('admin.packages.index')
            ->with('success', 'Layanan berhasil diperbarui.');
    }

    /**
     * Aktifkan atau nonaktifkan status layanan.
     */
    public function toggleService(Service $service): RedirectResponse
    {
        $nextState = ! $service->is_active;
        $service->update(['is_active' => $nextState]);

        $statusLabel = $nextState ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('admin.packages.index')
            ->with('success', "Status layanan berhasil {$statusLabel}.");
    }

    /**
     * Hapus layanan bila belum memiliki paket, jadwal, maupun galeri terkait.
     */
    public function destroyService(Service $service): RedirectResponse
    {
        if ($service->packages()->exists() || $service->schedules()->exists() || $service->galleries()->exists()) {
            return back()->with('error', 'Layanan yang sudah memiliki paket/jadwal/galeri tidak dapat dihapus. Nonaktifkan saja.');
        }

        $thumbnail = $service->thumbnail;
        $service->delete();
        $this->deletePublicFile($thumbnail);

        return redirect()
            ->route('admin.packages.index')
            ->with('success', 'Layanan berhasil dihapus.');
    }

    /**
     * Simpan paket sesi baru dan sinkronkan daftar fasilitasnya.
     */
    public function storePackage(StorePackageRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $coverImagePath = $request->hasFile('cover_image')
            ? $request->file('cover_image')->store('packages', 'public')
            : null;

        DB::transaction(function () use ($request, $validated, $coverImagePath): void {
            $package = Package::query()->create([
                'service_id' => $validated['service_id'],
                'name' => $validated['name'],
                'price' => $validated['price'],
                'duration_minutes' => $validated['duration_minutes'],
                'max_people' => $validated['max_people'],
                'description' => $validated['description'] ?? null,
                'cover_image' => $coverImagePath,
                'is_active' => $request->boolean('is_active'),
                'is_featured' => $request->boolean('is_featured'),
            ]);

            $package->facilities()->sync($validated['facility_ids'] ?? []);
        });

        return redirect()
            ->route('admin.packages.index')
            ->with('success', 'Paket baru berhasil ditambahkan.');
    }

    /**
     * Perbarui data paket, sampul gambar, dan relasi fasilitasnya.
     */
    public function updatePackage(UpdatePackageRequest $request, Package $package): RedirectResponse
    {
        $validated = $request->validated();
        $oldCoverImage = $package->cover_image;
        $coverImagePath = $oldCoverImage;

        if ($request->hasFile('cover_image')) {
            $coverImagePath = $request->file('cover_image')->store('packages', 'public');
        }

        DB::transaction(function () use ($request, $package, $validated, $coverImagePath): void {
            $package->update([
                'service_id' => $validated['service_id'],
                'name' => $validated['name'],
                'price' => $validated['price'],
                'duration_minutes' => $validated['duration_minutes'],
                'max_people' => $validated['max_people'],
                'description' => $validated['description'] ?? null,
                'cover_image' => $coverImagePath,
                'is_active' => $request->boolean('is_active'),
                'is_featured' => $request->boolean('is_featured'),
            ]);

            $package->facilities()->sync($validated['facility_ids'] ?? []);
        });

        if ($request->hasFile('cover_image')) {
            $this->deletePublicFile($oldCoverImage);
        }

        return redirect()
            ->route('admin.packages.index')
            ->with('success', 'Paket berhasil diperbarui.');
    }

    /**
     * Aktifkan atau nonaktifkan status paket.
     */
    public function togglePackage(Package $package): RedirectResponse
    {
        $nextState = ! $package->is_active;
        $package->update(['is_active' => $nextState]);

        $statusLabel = $nextState ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('admin.packages.index')
            ->with('success', "Status paket berhasil {$statusLabel}.");
    }

    /**
     * Hapus paket yang belum memiliki riwayat reservasi.
     */
    public function destroyPackage(Package $package): RedirectResponse
    {
        if ($package->reservations()->exists()) {
            return back()->with('error', 'Paket yang sudah memiliki riwayat reservasi tidak dapat dihapus. Nonaktifkan saja.');
        }

        $coverImage = $package->cover_image;

        DB::transaction(function () use ($package): void {
            $package->facilities()->detach();
            $package->delete();
        });

        $this->deletePublicFile($coverImage);

        return redirect()
            ->route('admin.packages.index')
            ->with('success', 'Paket berhasil dihapus.');
    }

    /**
     * Simpan master fasilitas baru.
     */
    public function storeFacility(StoreFacilityRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        Facility::query()->create([
            'name' => $validated['name'],
            'icon' => $validated['icon'] ?? null,
        ]);

        return redirect()
            ->route('admin.packages.index')
            ->with('success', 'Fasilitas baru berhasil ditambahkan.');
    }

    /**
     * Perbarui data fasilitas.
     */
    public function updateFacility(UpdateFacilityRequest $request, Facility $facility): RedirectResponse
    {
        $validated = $request->validated();

        $facility->update([
            'name' => $validated['name'],
            'icon' => $validated['icon'] ?? null,
        ]);

        return redirect()
            ->route('admin.packages.index')
            ->with('success', 'Fasilitas berhasil diperbarui.');
    }

    /**
     * Hapus fasilitas beserta relasinya pada paket.
     */
    public function destroyFacility(Facility $facility): RedirectResponse
    {
        DB::transaction(function () use ($facility): void {
            $facility->packages()->detach();
            $facility->delete();
        });

        return redirect()
            ->route('admin.packages.index')
            ->with('success', 'Fasilitas berhasil dihapus.');
    }

    /**
     * Hapus file lokal pada disk public bila bukan URL eksternal.
     */
    private function deletePublicFile(?string $path): void
    {
        if (filled($path) && ! str_starts_with($path, 'http')) {
            Storage::disk('public')->delete($path);
        }
    }
}
