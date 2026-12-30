<?php

namespace Tests\Feature;

use App\Enums\ServiceType;
use App\Enums\UserRole;
use App\Models\Gallery;
use App\Models\GalleryImage;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\GalleryDummySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GalleryDummyAndModerationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('selfphotostudio_test', DB::connection()->getDatabaseName());
    }

    public function test_gallery_dummy_seeder_idempoten_dan_memakai_file_gambar_valid(): void
    {
        $this->seed(GalleryDummySeeder::class);

        $this->assertSame(5, Gallery::query()->count());
        $this->assertSame(5, Gallery::query()->dummy()->count());
        $this->assertSame(5, Gallery::query()->published()->count());
        $this->assertSame(0, Gallery::query()->real()->count());
        $this->assertSame(15, GalleryImage::query()->count());

        // Jalankan ulang untuk memastikan tidak terjadi duplikasi.
        $this->seed(GalleryDummySeeder::class);

        $this->assertSame(5, Gallery::query()->count());
        $this->assertSame(15, GalleryImage::query()->count());

        $paths = Gallery::query()->pluck('cover_image')
            ->merge(GalleryImage::query()->pluck('image_path'))
            ->unique();

        foreach ($paths as $path) {
            $this->assertStringStartsWith('/images/demo/', $path);
            $fullPath = public_path(ltrim($path, '/'));
            $this->assertFileExists($fullPath, "File gambar {$fullPath} harus tersedia.");
            $imageInfo = @getimagesize($fullPath);
            $this->assertIsArray($imageInfo, "File {$fullPath} bukan gambar yang valid.");
            $this->assertGreaterThan(10000, filesize($fullPath));
        }
    }

    public function test_halaman_publik_menyembunyikan_album_draft(): void
    {
        $this->seed(CatalogSeeder::class);
        $studio = Service::query()->where('type', ServiceType::Studio->value)->firstOrFail();

        Gallery::query()->create([
            'service_id' => $studio->id,
            'title' => 'Album Publik Terlihat',
            'description' => 'Album yang sudah dipublikasikan.',
            'cover_image' => '/images/demo/studio-1.jpg',
            'is_published' => true,
            'is_dummy' => false,
        ]);

        Gallery::query()->create([
            'service_id' => $studio->id,
            'title' => 'Album Draft Rahasia',
            'description' => 'Belum boleh muncul di halaman publik.',
            'cover_image' => '/images/demo/studio-2.jpg',
            'is_published' => false,
            'is_dummy' => false,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Album Publik Terlihat')
            ->assertDontSee('Album Draft Rahasia');

        $this->get(route('gallery.index'))
            ->assertOk()
            ->assertSee('Album Publik Terlihat')
            ->assertDontSee('Album Draft Rahasia');
    }

    public function test_admin_dapat_filter_toggle_publish_dan_hapus_semua_dummy_tanpa_menghapus_data_asli(): void
    {
        Storage::fake('public');
        $this->seed(GalleryDummySeeder::class);

        $admin = $this->createAdmin();
        $studio = Service::query()->where('type', ServiceType::Studio->value)->firstOrFail();

        $realAlbum = Gallery::query()->create([
            'service_id' => $studio->id,
            'title' => 'Album Asli Studio',
            'description' => 'Album nyata dari sesi pelanggan.',
            'cover_image' => '/images/demo/studio-1.jpg',
            'is_published' => true,
            'is_dummy' => false,
        ]);

        // Filter Data Asli.
        $this->actingAs($admin)
            ->get(route('admin.galleries.index', ['filter' => 'real']))
            ->assertOk()
            ->assertSee('Album Asli Studio')
            ->assertDontSee('Studio Minimalis & Softbox');

        // Filter Data Dummy.
        $this->actingAs($admin)
            ->get(route('admin.galleries.index', ['filter' => 'dummy']))
            ->assertOk()
            ->assertSee('Studio Minimalis & Softbox')
            ->assertDontSee('Album Asli Studio');

        // Toggle Publish -> Draft pada album asli.
        $this->actingAs($admin)
            ->patch(route('admin.galleries.toggle', $realAlbum))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertFalse($realAlbum->fresh()->is_published);

        // Filter Draft menampilkan album asli yang baru dijadikan Draft.
        $this->actingAs($admin)
            ->get(route('admin.galleries.index', ['filter' => 'draft']))
            ->assertOk()
            ->assertSee('Album Asli Studio');

        // Halaman publik tidak menampilkan album Draft.
        $this->get(route('gallery.index'))
            ->assertOk()
            ->assertDontSee('Album Asli Studio');

        // Hapus semua album dummy -> album asli tetap aman, file statis /images/demo tetap ada.
        $this->actingAs($admin)
            ->delete(route('admin.galleries.dummy.destroy'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(0, Gallery::query()->dummy()->count());
        $this->assertSame(1, Gallery::query()->real()->count());
        $this->assertDatabaseHas('galleries', ['id' => $realAlbum->id]);
        $this->assertFileExists(public_path('images/demo/studio-1.jpg'));

        // Klik hapus ulang saat tidak ada dummy -> flash info.
        $this->actingAs($admin)
            ->delete(route('admin.galleries.dummy.destroy'))
            ->assertRedirect()
            ->assertSessionHas('info');
    }

    public function test_pengguna_non_admin_ditolak_saat_mengakses_toggle_dan_hapus_galeri_dummy(): void
    {
        $this->seed(GalleryDummySeeder::class);
        $gallery = Gallery::query()->firstOrFail();

        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->patch(route('admin.galleries.toggle', $gallery))
            ->assertForbidden();

        $this->actingAs($customer)
            ->delete(route('admin.galleries.dummy.destroy'))
            ->assertForbidden();

        $this->assertSame(5, Gallery::query()->dummy()->count());
    }

    private function createAdmin(): User
    {
        $admin = User::factory()->create([
            'name' => 'Admin Kokoroom',
            'email' => 'admin-galeri@kokoroom.test',
        ]);
        $admin->role = UserRole::Admin;
        $admin->save();

        return $admin;
    }
}
