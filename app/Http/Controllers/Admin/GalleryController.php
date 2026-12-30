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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class GalleryController extends Controller
{
    /**
     * Tampilkan daftar album galeri beserta foto-fotonya.
     */
    public function index(Request $request): View
    {
        $rawFilter = $request->query('filter', 'all');
        $selectedFilter = is_string($rawFilter) && in_array($rawFilter, ['all', 'real', 'dummy', 'draft'], true)
            ? $rawFilter
            : 'all';

        $services = Service::query()->orderBy('id')->get();

        $galleriesQuery = Gallery::query()
            ->with(['service', 'images' => fn ($q) => $q->latest('id')]);

        if ($selectedFilter === 'real') {
            $galleriesQuery->real();
        } elseif ($selectedFilter === 'dummy') {
            $galleriesQuery->dummy();
        } elseif ($selectedFilter === 'draft') {
            $galleriesQuery->where('is_published', false);
        }

        $galleries = $galleriesQuery
            ->latest('id')
            ->paginate(8)
            ->withQueryString();

        $dummyCount = Gallery::query()->dummy()->count();

        return view('admin.galleries.index', compact(
            'services',
            'galleries',
            'selectedFilter',
            'dummyCount',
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

        $isPublished = $request->has('is_published') ? $request->boolean('is_published') : true;

        DB::transaction(function () use ($validated, $coverImagePath, $storedImagePaths, $isPublished): void {
            $gallery = Gallery::query()->create([
                'service_id' => $validated['service_id'] ?? null,
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'cover_image' => $coverImagePath,
                'is_published' => $isPublished,
                'is_dummy' => false,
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

        $data = [
            'service_id' => $validated['service_id'] ?? null,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'cover_image' => $coverImagePath,
        ];

        if ($request->has('is_published')) {
            $data['is_published'] = $request->boolean('is_published');
        }

        $gallery->update($data);

        if ($request->hasFile('cover_image')) {
            $this->deletePublicFile($oldCoverImage);
        }

        return back()->with('success', 'Album galeri berhasil diperbarui.');
    }

    /**
     * Ubah status publikasi album galeri antara tampil di publik dan draf.
     */
    public function togglePublished(Gallery $gallery): RedirectResponse
    {
        $nextState = ! $gallery->is_published;
        $gallery->update(['is_published' => $nextState]);

        $statusLabel = $nextState ? 'dipublikasikan' : 'disimpan sebagai draf';

        return back()->with('success', "Status album galeri berhasil diubah menjadi {$statusLabel}.");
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
     * Hapus seluruh album galeri dummy beserta relasi foto dan berkas unggahan lokalnya.
     */
    public function destroyAllDummy(): RedirectResponse
    {
        $result = DB::transaction(function (): array {
            $dummyGalleries = Gallery::query()
                ->dummy()
                ->with('images')
                ->get();

            if ($dummyGalleries->isEmpty()) {
                return ['count' => 0, 'paths' => []];
            }

            $paths = [];

            foreach ($dummyGalleries as $gallery) {
                $paths[] = $gallery->cover_image;

                foreach ($gallery->images as $image) {
                    $paths[] = $image->image_path;
                }

                $gallery->images()->delete();
                $gallery->delete();
            }

            return ['count' => $dummyGalleries->count(), 'paths' => $paths];
        });

        if ($result['count'] === 0) {
            return back()->with('info', 'Tidak ada album galeri dummy yang perlu dihapus.');
        }

        foreach ($result['paths'] as $path) {
            $this->deletePublicFile($path);
        }

        return back()->with('success', "{$result['count']} album galeri dummy berhasil dihapus.");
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
     * Hapus file lokal pada disk public bila bukan URL eksternal maupun aset statis publik.
     */
    private function deletePublicFile(?string $path): void
    {
        if (filled($path) && ! str_starts_with($path, 'http') && ! str_starts_with($path, '/')) {
            Storage::disk('public')->delete($path);
        }
    }
}
