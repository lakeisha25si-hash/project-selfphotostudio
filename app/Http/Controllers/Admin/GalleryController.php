<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreGalleryImagesRequest;
use App\Http\Requests\Admin\StoreGalleryRequest;
use App\Http\Requests\Admin\UpdateGalleryRequest;
use App\Models\Gallery;
use App\Models\GalleryImage;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class GalleryController extends Controller
{
    /**
     * Tampilkan daftar album galeri beserta foto-fotonya.
     */
    public function index(): View
    {
        $services = Service::query()->orderBy('id')->get();

        $galleries = Gallery::query()
            ->with(['service', 'images' => fn ($q) => $q->latest('id')])
            ->latest('id')
            ->paginate(8);

        return view('admin.galleries.index', compact(
            'services',
            'galleries',
        ));
    }

    /**
     * Simpan album galeri baru beserta sampul dan foto awal opsional.
     */
    public function store(StoreGalleryRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $coverImagePath = $request->hasFile('cover_image')
            ? $request->file('cover_image')->store('galleries', 'public')
            : null;

        $imageFiles = $request->file('images', []);
        $storedImagePaths = [];

        foreach (is_array($imageFiles) ? $imageFiles : [$imageFiles] as $imageFile) {
            $storedImagePaths[] = $imageFile->store('gallery-images', 'public');
        }

        DB::transaction(function () use ($validated, $coverImagePath, $storedImagePaths): void {
            $gallery = Gallery::query()->create([
                'service_id' => $validated['service_id'] ?? null,
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'cover_image' => $coverImagePath,
            ]);

            foreach ($storedImagePaths as $imagePath) {
                $gallery->images()->create([
                    'image_path' => $imagePath,
                    'caption' => null,
                ]);
            }
        });

        return redirect()
            ->route('admin.galleries.index')
            ->with('success', 'Album galeri baru berhasil ditambahkan.');
    }

    /**
     * Perbarui metadata album galeri dan ganti sampul bila diunggah ulang.
     */
    public function update(UpdateGalleryRequest $request, Gallery $gallery): RedirectResponse
    {
        $validated = $request->validated();
        $oldCoverImage = $gallery->cover_image;
        $coverImagePath = $oldCoverImage;

        if ($request->hasFile('cover_image')) {
            $coverImagePath = $request->file('cover_image')->store('galleries', 'public');
        }

        $gallery->update([
            'service_id' => $validated['service_id'] ?? null,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'cover_image' => $coverImagePath,
        ]);

        if ($request->hasFile('cover_image')) {
            $this->deletePublicFile($oldCoverImage);
        }

        return back()->with('success', 'Album galeri berhasil diperbarui.');
    }

    /**
     * Hapus album galeri beserta sampul dan seluruh berkas foto di dalamnya.
     */
    public function destroy(Gallery $gallery): RedirectResponse
    {
        $coverImage = $gallery->cover_image;
        $imagePaths = $gallery->images()->pluck('image_path')->all();

        $gallery->delete();

        $this->deletePublicFile($coverImage);

        foreach ($imagePaths as $imagePath) {
            $this->deletePublicFile($imagePath);
        }

        return back()->with('success', 'Album galeri beserta seluruh fotonya berhasil dihapus.');
    }

    /**
     * Unggah beberapa foto tambahan ke dalam album galeri tertentu.
     */
    public function storeImages(StoreGalleryImagesRequest $request, Gallery $gallery): RedirectResponse
    {
        $validated = $request->validated();
        $caption = $validated['caption'] ?? null;
        $imageFiles = $request->file('images', []);

        $storedImagePaths = [];

        foreach (is_array($imageFiles) ? $imageFiles : [$imageFiles] as $imageFile) {
            $storedImagePaths[] = $imageFile->store('gallery-images', 'public');
        }

        DB::transaction(function () use ($gallery, $storedImagePaths, $caption): void {
            foreach ($storedImagePaths as $imagePath) {
                $gallery->images()->create([
                    'image_path' => $imagePath,
                    'caption' => $caption,
                ]);
            }
        });

        $count = count($storedImagePaths);

        return back()->with('success', "{$count} foto berhasil ditambahkan ke album.");
    }

    /**
     * Hapus satu foto dari album galeri beserta berkasnya dari penyimpanan publik.
     */
    public function destroyImage(GalleryImage $image): RedirectResponse
    {
        $imagePath = $image->image_path;
        $image->delete();

        $this->deletePublicFile($imagePath);

        return back()->with('success', 'Foto galeri berhasil dihapus.');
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
