<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Enums\ServiceType;
use App\Enums\UserRole;
use App\Models\Facility;
use App\Models\Gallery;
use App\Models\GalleryImage;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Testimonial;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminContentAndReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('selfphotostudio_test', DB::connection()->getDatabaseName());
        Storage::fake('public');
    }

    public function test_pelanggan_non_admin_menerima_403_pada_seluruh_rute_admin_konten_dan_laporan(): void
    {
        $customer = User::factory()->create();
        $reviewer = User::factory()->create();

        $service = $this->createService(ServiceType::Studio, 'Studio Privat Bingkai');
        $package = $this->createPackage($service, 'Paket Solo', 65000);
        $facility = Facility::create(['name' => 'Remote Shutter', 'icon' => 'camera']);
        $gallery = Gallery::create([
            'service_id' => $service->id,
            'title' => 'Album Utama',
        ]);
        $galleryImage = GalleryImage::create([
            'gallery_id' => $gallery->id,
            'image_path' => 'gallery-images/sample.jpg',
        ]);
        $schedule = $this->createSchedule($service, '2026-12-20', '09:00:00', '10:30:00', false);
        $reservation = $this->createReservation($reviewer, $package, $schedule, 'BK-403001', ReservationStatus::Completed);
        $testimonial = Testimonial::create([
            'user_id' => $reviewer->id,
            'reservation_id' => $reservation->id,
            'rating' => 5,
            'comment' => 'Pengalaman studio sangat menyenangkan.',
            'is_published' => false,
        ]);

        // Rute layanan, paket, dan fasilitas.
        $this->actingAs($customer)->get(route('admin.packages.index'))->assertForbidden();
        $this->actingAs($customer)->post(route('admin.services.store'), [
            'name' => 'Layanan Ilegal',
            'type' => ServiceType::Studio->value,
        ])->assertForbidden();
        $this->actingAs($customer)->put(route('admin.services.update', $service), [
            'name' => 'Diubah Pelanggan',
            'type' => ServiceType::Studio->value,
        ])->assertForbidden();
        $this->actingAs($customer)->patch(route('admin.services.toggle', $service))->assertForbidden();
        $this->actingAs($customer)->delete(route('admin.services.destroy', $service))->assertForbidden();

        $this->actingAs($customer)->post(route('admin.packages.store'), [
            'service_id' => $service->id,
            'name' => 'Paket Ilegal',
            'price' => 50000,
            'duration_minutes' => 20,
            'max_people' => 2,
        ])->assertForbidden();
        $this->actingAs($customer)->put(route('admin.packages.update', $package), [
            'service_id' => $service->id,
            'name' => 'Paket Diubah',
            'price' => 70000,
            'duration_minutes' => 30,
            'max_people' => 2,
        ])->assertForbidden();
        $this->actingAs($customer)->patch(route('admin.packages.toggle', $package))->assertForbidden();
        $this->actingAs($customer)->delete(route('admin.packages.destroy', $package))->assertForbidden();

        $this->actingAs($customer)->post(route('admin.facilities.store'), [
            'name' => 'Fasilitas Ilegal',
        ])->assertForbidden();
        $this->actingAs($customer)->put(route('admin.facilities.update', $facility), [
            'name' => 'Fasilitas Diubah',
        ])->assertForbidden();
        $this->actingAs($customer)->delete(route('admin.facilities.destroy', $facility))->assertForbidden();

        // Rute galeri & foto.
        $this->actingAs($customer)->get(route('admin.galleries.index'))->assertForbidden();
        $this->actingAs($customer)->post(route('admin.galleries.store'), [
            'title' => 'Album Ilegal',
        ])->assertForbidden();
        $this->actingAs($customer)->put(route('admin.galleries.update', $gallery), [
            'title' => 'Album Diubah',
        ])->assertForbidden();
        $this->actingAs($customer)->delete(route('admin.galleries.destroy', $gallery))->assertForbidden();
        $this->actingAs($customer)->post(route('admin.galleries.images.store', $gallery), [
            'images' => [UploadedFile::fake()->image('ilegal.jpg')],
        ])->assertForbidden();
        $this->actingAs($customer)->delete(route('admin.galleries.images.destroy', $galleryImage))->assertForbidden();

        // Rute moderasi testimoni & laporan bulanan.
        $this->actingAs($customer)->get(route('admin.testimonials.index'))->assertForbidden();
        $this->actingAs($customer)->patch(route('admin.testimonials.toggle', $testimonial))->assertForbidden();
        $this->actingAs($customer)->delete(route('admin.testimonials.destroy', $testimonial))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.reports.index'))->assertForbidden();

        $this->assertDatabaseCount('services', 1);
        $this->assertDatabaseCount('packages', 1);
        $this->assertDatabaseCount('facilities', 1);
        $this->assertDatabaseCount('galleries', 1);
        $this->assertDatabaseCount('gallery_images', 1);
        $this->assertDatabaseCount('testimonials', 1);
        $this->assertSame('Studio Privat Bingkai', $service->fresh()->name);
        $this->assertFalse($testimonial->fresh()->is_published);
    }

    public function test_crud_layanan_menyimpan_mengubah_thumbnail_toggle_dan_proteksi_hapus(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get(route('admin.packages.index'))
            ->assertOk()
            ->assertViewIs('admin.packages.index');

        // 1. Tambah layanan baru beserta thumbnail ke disk public.
        $storeResponse = $this->actingAs($admin)
            ->post(route('admin.services.store'), [
                'name' => 'Self Photo Studio Express',
                'type' => ServiceType::Studio->value,
                'description' => 'Ruang studio privat dengan pencahayaan lembut.',
                'thumbnail' => UploadedFile::fake()->image('thumb.jpg'),
                'is_active' => 1,
            ]);

        $storeResponse->assertRedirect(route('admin.packages.index'));
        $storeResponse->assertSessionHasNoErrors();
        $storeResponse->assertSessionHas('success');

        $service = Service::query()->where('name', 'Self Photo Studio Express')->firstOrFail();
        $oldThumbnail = $service->thumbnail;

        $this->assertNotNull($oldThumbnail);
        $this->assertStringStartsWith('services/', $oldThumbnail);
        $this->assertSame(ServiceType::Studio, $service->type);
        $this->assertTrue($service->is_active);
        Storage::disk('public')->assertExists($oldThumbnail);

        // 2. Ubah layanan dan ganti thumbnail baru -> file thumbnail lama terhapus dari disk public.
        $updateResponse = $this->actingAs($admin)
            ->put(route('admin.services.update', $service), [
                'name' => 'Home Studio On-Demand',
                'type' => ServiceType::OnDemand->value,
                'description' => 'Tim membawa perlengkapan studio ke lokasi pelanggan.',
                'thumbnail' => UploadedFile::fake()->image('thumb-baru.png'),
                'is_active' => 1,
            ]);

        $updateResponse->assertRedirect(route('admin.packages.index'));
        $updateResponse->assertSessionHasNoErrors();
        $updateResponse->assertSessionHas('success');

        $updatedService = $service->fresh();
        $newThumbnail = $updatedService->thumbnail;

        $this->assertSame('Home Studio On-Demand', $updatedService->name);
        $this->assertSame(ServiceType::OnDemand, $updatedService->type);
        $this->assertNotNull($newThumbnail);
        $this->assertNotSame($oldThumbnail, $newThumbnail);
        Storage::disk('public')->assertMissing($oldThumbnail);
        Storage::disk('public')->assertExists($newThumbnail);

        // 3. Toggle status aktif layanan.
        $this->actingAs($admin)
            ->patch(route('admin.services.toggle', $updatedService))
            ->assertRedirect(route('admin.packages.index'))
            ->assertSessionHas('success');
        $this->assertFalse($updatedService->fresh()->is_active);

        $this->actingAs($admin)
            ->patch(route('admin.services.toggle', $updatedService))
            ->assertRedirect(route('admin.packages.index'))
            ->assertSessionHas('success');
        $this->assertTrue($updatedService->fresh()->is_active);

        // 4. Hapus ditolak bila layanan sudah memiliki paket, jadwal, atau galeri.
        $this->createPackage($updatedService, 'Paket Terikat', 125000);

        $this->actingAs($admin)
            ->from(route('admin.packages.index'))
            ->delete(route('admin.services.destroy', $updatedService))
            ->assertRedirect(route('admin.packages.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('services', ['id' => $updatedService->id]);
        Storage::disk('public')->assertExists($newThumbnail);

        $serviceWithSchedule = $this->createService(ServiceType::Studio, 'Layanan Punya Jadwal');
        $this->createSchedule($serviceWithSchedule, '2026-12-21', '09:00:00', '10:30:00');
        $this->actingAs($admin)
            ->from(route('admin.packages.index'))
            ->delete(route('admin.services.destroy', $serviceWithSchedule))
            ->assertRedirect(route('admin.packages.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('services', ['id' => $serviceWithSchedule->id]);

        $serviceWithGallery = $this->createService(ServiceType::Studio, 'Layanan Punya Galeri');
        Gallery::create(['service_id' => $serviceWithGallery->id, 'title' => 'Album Terkait']);
        $this->actingAs($admin)
            ->from(route('admin.packages.index'))
            ->delete(route('admin.services.destroy', $serviceWithGallery))
            ->assertRedirect(route('admin.packages.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('services', ['id' => $serviceWithGallery->id]);

        // 5. Hapus layanan kosong berhasil dan ikut menghapus thumbnail dari disk public.
        $this->actingAs($admin)->post(route('admin.services.store'), [
            'name' => 'Layanan Kosong Hapus',
            'type' => ServiceType::Studio->value,
            'thumbnail' => UploadedFile::fake()->image('kosong.jpg'),
            'is_active' => 1,
        ])->assertRedirect(route('admin.packages.index'));

        $emptyService = Service::query()->where('name', 'Layanan Kosong Hapus')->firstOrFail();
        $emptyThumbnail = $emptyService->thumbnail;
        Storage::disk('public')->assertExists($emptyThumbnail);

        $this->actingAs($admin)
            ->from(route('admin.packages.index'))
            ->delete(route('admin.services.destroy', $emptyService))
            ->assertRedirect(route('admin.packages.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('services', ['id' => $emptyService->id]);
        Storage::disk('public')->assertMissing($emptyThumbnail);
    }

    public function test_crud_fasilitas_mendukung_tambah_ubah_validasi_unik_dan_hapus(): void
    {
        $admin = $this->createAdmin();

        // 1. Tambah fasilitas baru.
        $this->actingAs($admin)
            ->from(route('admin.packages.index'))
            ->post(route('admin.facilities.store'), [
                'name' => 'Remote Shutter Wireless',
                'icon' => 'camera',
            ])
            ->assertRedirect(route('admin.packages.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $firstFacility = Facility::query()->where('name', 'Remote Shutter Wireless')->firstOrFail();
        $this->assertSame('camera', $firstFacility->icon);

        // Duplikat nama saat tambah ditolak.
        $this->actingAs($admin)
            ->from(route('admin.packages.index'))
            ->post(route('admin.facilities.store'), [
                'name' => 'Remote Shutter Wireless',
                'icon' => 'sparkles',
            ])
            ->assertRedirect(route('admin.packages.index'))
            ->assertSessionHasErrors('name');

        $secondFacility = Facility::create(['name' => 'Cetak 2 Strip Foto', 'icon' => 'printer']);

        // 2. Ubah fasilitas dengan nama miliknya sendiri tetap lolos (unique ignore ID sendiri).
        $this->actingAs($admin)
            ->from(route('admin.packages.index'))
            ->put(route('admin.facilities.update', $firstFacility), [
                'name' => 'Remote Shutter Wireless',
                'icon' => 'aperture',
            ])
            ->assertRedirect(route('admin.packages.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');
        $this->assertSame('aperture', $firstFacility->fresh()->icon);

        // Ubah fasilitas ke nama fasilitas lain ditolak.
        $this->actingAs($admin)
            ->from(route('admin.packages.index'))
            ->put(route('admin.facilities.update', $firstFacility), [
                'name' => $secondFacility->name,
                'icon' => 'aperture',
            ])
            ->assertRedirect(route('admin.packages.index'))
            ->assertSessionHasErrors('name');

        // Ubah fasilitas ke nama baru yang unik berhasil.
        $this->actingAs($admin)
            ->from(route('admin.packages.index'))
            ->put(route('admin.facilities.update', $firstFacility), [
                'name' => 'Remote Shutter Bluetooth',
                'icon' => 'bluetooth',
            ])
            ->assertRedirect(route('admin.packages.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertSame('Remote Shutter Bluetooth', $firstFacility->fresh()->name);
        $this->assertSame('bluetooth', $firstFacility->fresh()->icon);

        // 3. Hapus fasilitas beserta relasi pivot pada paket.
        $service = $this->createService(ServiceType::Studio, 'Studio Privat');
        $package = $this->createPackage($service, 'Paket Uji', 75000);
        $package->facilities()->attach([$firstFacility->id, $secondFacility->id]);

        $this->actingAs($admin)
            ->from(route('admin.packages.index'))
            ->delete(route('admin.facilities.destroy', $firstFacility))
            ->assertRedirect(route('admin.packages.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('facilities', ['id' => $firstFacility->id]);
        $this->assertDatabaseMissing('package_facility', ['facility_id' => $firstFacility->id]);
        $this->assertSame([$secondFacility->id], $package->fresh()->facilities->pluck('id')->all());
    }

    public function test_crud_paket_mendukung_fasilitas_unggulan_cover_image_toggle_dan_proteksi_reservasi(): void
    {
        $admin = $this->createAdmin();
        $customer = User::factory()->create();

        $studioService = $this->createService(ServiceType::Studio, 'Studio Privat Bingkai');
        $shutter = Facility::create(['name' => 'Remote Shutter']);
        $backdrop = Facility::create(['name' => 'Backdrop Minimalis']);
        $print = Facility::create(['name' => 'Cetak 4R Glossy']);

        // 1. Tambah paket baru dengan facility_ids[], is_featured, dan cover_image.
        $storeResponse = $this->actingAs($admin)
            ->post(route('admin.packages.store'), [
                'service_id' => $studioService->id,
                'name' => 'Paket Duo Favorit',
                'price' => 120000,
                'duration_minutes' => 30,
                'max_people' => 2,
                'description' => 'Sesi privat berdua lengkap dengan cetakan instan.',
                'cover_image' => UploadedFile::fake()->image('cover-duo.jpg'),
                'is_active' => 1,
                'is_featured' => 1,
                'facility_ids' => [$shutter->id, $backdrop->id],
            ]);

        $storeResponse->assertRedirect(route('admin.packages.index'));
        $storeResponse->assertSessionHasNoErrors();
        $storeResponse->assertSessionHas('success');

        $package = Package::query()->where('name', 'Paket Duo Favorit')->firstOrFail();
        $oldCover = $package->cover_image;

        $this->assertTrue($package->is_active);
        $this->assertTrue($package->is_featured);
        $this->assertSame(120000, $package->price);
        $this->assertNotNull($oldCover);
        $this->assertStringStartsWith('packages/', $oldCover);
        Storage::disk('public')->assertExists($oldCover);
        $this->assertSame(
            [$shutter->id, $backdrop->id],
            $package->facilities()->orderBy('facilities.id')->pluck('facilities.id')->all(),
        );

        // 2. Ubah paket dengan cover_image baru dan sinkronisasi fasilitas ulang.
        $updateResponse = $this->actingAs($admin)
            ->put(route('admin.packages.update', $package), [
                'service_id' => $studioService->id,
                'name' => 'Paket Grup Studio',
                'price' => 185000,
                'duration_minutes' => 45,
                'max_people' => 5,
                'description' => 'Cocok untuk grup kecil dan sahabat.',
                'cover_image' => UploadedFile::fake()->image('cover-grup.png'),
                'is_active' => 1,
                'is_featured' => 0,
                'facility_ids' => [$backdrop->id, $print->id],
            ]);

        $updateResponse->assertRedirect(route('admin.packages.index'));
        $updateResponse->assertSessionHasNoErrors();
        $updateResponse->assertSessionHas('success');

        $updatedPackage = $package->fresh();
        $newCover = $updatedPackage->cover_image;

        $this->assertSame('Paket Grup Studio', $updatedPackage->name);
        $this->assertSame(185000, $updatedPackage->price);
        $this->assertFalse($updatedPackage->is_featured);
        $this->assertNotNull($newCover);
        $this->assertNotSame($oldCover, $newCover);
        Storage::disk('public')->assertMissing($oldCover);
        Storage::disk('public')->assertExists($newCover);
        $this->assertSame(
            [$backdrop->id, $print->id],
            $updatedPackage->facilities()->orderBy('facilities.id')->pluck('facilities.id')->all(),
        );

        // 3. Toggle is_active paket.
        $this->actingAs($admin)
            ->patch(route('admin.packages.toggle', $updatedPackage))
            ->assertRedirect(route('admin.packages.index'))
            ->assertSessionHas('success');
        $this->assertFalse($updatedPackage->fresh()->is_active);

        $this->actingAs($admin)
            ->patch(route('admin.packages.toggle', $updatedPackage))
            ->assertRedirect(route('admin.packages.index'))
            ->assertSessionHas('success');
        $this->assertTrue($updatedPackage->fresh()->is_active);

        // 4. Hapus paket ditolak bila sudah memiliki riwayat reservasi.
        $schedule = $this->createSchedule($studioService, '2026-12-22', '10:00:00', '11:30:00', false);
        $this->createReservation($customer, $updatedPackage, $schedule, 'BK-600001', ReservationStatus::Pending);

        $this->actingAs($admin)
            ->from(route('admin.packages.index'))
            ->delete(route('admin.packages.destroy', $updatedPackage))
            ->assertRedirect(route('admin.packages.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('packages', ['id' => $updatedPackage->id]);
        Storage::disk('public')->assertExists($newCover);

        // 5. Hapus paket tanpa reservasi berhasil dan ikut menghapus cover_image di disk public.
        $this->actingAs($admin)->post(route('admin.packages.store'), [
            'service_id' => $studioService->id,
            'name' => 'Paket Sementara',
            'price' => 55000,
            'duration_minutes' => 15,
            'max_people' => 1,
            'cover_image' => UploadedFile::fake()->image('cover-sementara.jpg'),
            'is_active' => 1,
            'facility_ids' => [$shutter->id],
        ])->assertRedirect(route('admin.packages.index'));

        $deletablePackage = Package::query()->where('name', 'Paket Sementara')->firstOrFail();
        $deletableCover = $deletablePackage->cover_image;
        Storage::disk('public')->assertExists($deletableCover);

        $this->actingAs($admin)
            ->from(route('admin.packages.index'))
            ->delete(route('admin.packages.destroy', $deletablePackage))
            ->assertRedirect(route('admin.packages.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('packages', ['id' => $deletablePackage->id]);
        $this->assertDatabaseMissing('package_facility', ['package_id' => $deletablePackage->id]);
        Storage::disk('public')->assertMissing($deletableCover);
    }

    public function test_crud_galeri_dan_multi_upload_foto_beserta_validasi_dan_hapus_berkas(): void
    {
        $admin = $this->createAdmin();
        $service = $this->createService(ServiceType::Studio, 'Studio Privat Bingkai');

        $this->actingAs($admin)
            ->get(route('admin.galleries.index'))
            ->assertOk()
            ->assertViewIs('admin.galleries.index');

        // 1. Validasi menolak file non-gambar (.pdf) dan ukuran > 2 MB (2500 KB) saat buat album.
        $this->actingAs($admin)
            ->from(route('admin.galleries.index'))
            ->post(route('admin.galleries.store'), [
                'service_id' => $service->id,
                'title' => 'Album Dokumen Invalid',
                'cover_image' => UploadedFile::fake()->create('sampul.pdf', 100, 'application/pdf'),
                'images' => [
                    UploadedFile::fake()->create('foto.pdf', 100, 'application/pdf'),
                ],
            ])
            ->assertRedirect(route('admin.galleries.index'))
            ->assertSessionHasErrors(['cover_image', 'images.0']);

        $this->actingAs($admin)
            ->from(route('admin.galleries.index'))
            ->post(route('admin.galleries.store'), [
                'service_id' => $service->id,
                'title' => 'Album Ukuran Terlalu Besar',
                'images' => [
                    UploadedFile::fake()->image('terlalu-besar.jpg')->size(2500),
                ],
            ])
            ->assertRedirect(route('admin.galleries.index'))
            ->assertSessionHasErrors('images.0');

        $this->assertDatabaseCount('galleries', 0);
        $this->assertDatabaseCount('gallery_images', 0);

        // 2. Buat album baru beserta cover_image dan 2 foto awal di disk public.
        $storeResponse = $this->actingAs($admin)
            ->post(route('admin.galleries.store'), [
                'service_id' => $service->id,
                'title' => 'Koleksi Wisuda Desember',
                'description' => 'Momen wisuda hangat bersama keluarga.',
                'cover_image' => UploadedFile::fake()->image('cover-wisuda.jpg'),
                'images' => [
                    UploadedFile::fake()->image('wisuda-1.jpg'),
                    UploadedFile::fake()->image('wisuda-2.png'),
                ],
            ]);

        $storeResponse->assertRedirect(route('admin.galleries.index'));
        $storeResponse->assertSessionHasNoErrors();
        $storeResponse->assertSessionHas('success');

        $gallery = Gallery::query()->with('images')->where('title', 'Koleksi Wisuda Desember')->firstOrFail();
        $oldCover = $gallery->cover_image;

        $this->assertNotNull($oldCover);
        $this->assertStringStartsWith('galleries/', $oldCover);
        Storage::disk('public')->assertExists($oldCover);

        $this->assertCount(2, $gallery->images);
        foreach ($gallery->images as $initialImage) {
            $this->assertStringStartsWith('gallery-images/', $initialImage->image_path);
            Storage::disk('public')->assertExists($initialImage->image_path);
        }

        // 3. Validasi tambah foto ke album menolak non-gambar (.pdf) dan > 2 MB (2500 KB).
        $this->actingAs($admin)
            ->from(route('admin.galleries.index'))
            ->post(route('admin.galleries.images.store', $gallery), [
                'images' => [
                    UploadedFile::fake()->create('bukan-gambar.pdf', 120, 'application/pdf'),
                ],
            ])
            ->assertRedirect(route('admin.galleries.index'))
            ->assertSessionHasErrors('images.0');

        $this->actingAs($admin)
            ->from(route('admin.galleries.index'))
            ->post(route('admin.galleries.images.store', $gallery), [
                'images' => [
                    UploadedFile::fake()->image('foto-raksasa.jpg')->size(2500),
                ],
            ])
            ->assertRedirect(route('admin.galleries.index'))
            ->assertSessionHasErrors('images.0');

        $this->assertCount(2, $gallery->images()->get());

        // 4. Tambah foto massal ke album yang sudah ada berhasil.
        $addImagesResponse = $this->actingAs($admin)
            ->from(route('admin.galleries.index'))
            ->post(route('admin.galleries.images.store', $gallery), [
                'caption' => 'Pose studio santai',
                'images' => [
                    UploadedFile::fake()->image('tambahan-1.jpg'),
                    UploadedFile::fake()->image('tambahan-2.jpg'),
                ],
            ]);

        $addImagesResponse->assertRedirect(route('admin.galleries.index'));
        $addImagesResponse->assertSessionHasNoErrors();
        $addImagesResponse->assertSessionHas('success');

        $allImages = $gallery->images()->orderBy('id')->get();
        $this->assertCount(4, $allImages);

        foreach ($allImages as $image) {
            Storage::disk('public')->assertExists($image->image_path);
        }
        $this->assertSame('Pose studio santai', $allImages->last()->caption);

        // 5. Ubah album & ganti cover_image memastikan cover lama terhapus dari disk public.
        $this->actingAs($admin)
            ->from(route('admin.galleries.index'))
            ->put(route('admin.galleries.update', $gallery), [
                'service_id' => $service->id,
                'title' => 'Koleksi Wisuda Revisi',
                'description' => 'Album wisuda terbaru.',
                'cover_image' => UploadedFile::fake()->image('cover-baru.png'),
            ])
            ->assertRedirect(route('admin.galleries.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $updatedGallery = $gallery->fresh();
        $newCover = $updatedGallery->cover_image;
        $this->assertSame('Koleksi Wisuda Revisi', $updatedGallery->title);
        $this->assertNotSame($oldCover, $newCover);
        Storage::disk('public')->assertMissing($oldCover);
        Storage::disk('public')->assertExists($newCover);

        // 6. Hapus satu foto menghapus baris DB dan file di disk public.
        $imageToDelete = $allImages->first();
        $deletedImagePath = $imageToDelete->image_path;

        $this->actingAs($admin)
            ->from(route('admin.galleries.index'))
            ->delete(route('admin.galleries.images.destroy', $imageToDelete))
            ->assertRedirect(route('admin.galleries.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('gallery_images', ['id' => $imageToDelete->id]);
        Storage::disk('public')->assertMissing($deletedImagePath);

        $remainingImagePaths = $gallery->images()->pluck('image_path')->all();
        $this->assertCount(3, $remainingImagePaths);
        foreach ($remainingImagePaths as $remainingPath) {
            Storage::disk('public')->assertExists($remainingPath);
        }

        // 7. Hapus album menghapus cover dan seluruh file foto album di disk public.
        $this->actingAs($admin)
            ->from(route('admin.galleries.index'))
            ->delete(route('admin.galleries.destroy', $updatedGallery))
            ->assertRedirect(route('admin.galleries.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('galleries', ['id' => $updatedGallery->id]);
        $this->assertDatabaseCount('gallery_images', 0);
        Storage::disk('public')->assertMissing($newCover);

        foreach ($remainingImagePaths as $remainingPath) {
            Storage::disk('public')->assertMissing($remainingPath);
        }
    }

    public function test_moderasi_testimoni_filter_status_toggle_visibilitas_beranda_dan_hapus(): void
    {
        $admin = $this->createAdmin();
        $customerOne = User::factory()->create(['name' => 'Ayu Lestari']);
        $customerTwo = User::factory()->create(['name' => 'Raka Mahendra']);
        $customerThree = User::factory()->create(['name' => 'Sinta Dewi']);

        $service = $this->createService(ServiceType::Studio, 'Studio Privat Bingkai');
        $package = $this->createPackage($service, 'Solo Basic', 65000);

        $s1 = $this->createSchedule($service, '2026-12-20', '09:00:00', '10:30:00', false);
        $s2 = $this->createSchedule($service, '2026-12-20', '11:00:00', '12:30:00', false);
        $s3 = $this->createSchedule($service, '2026-12-20', '13:00:00', '14:30:00', false);

        $res1 = $this->createReservation($customerOne, $package, $s1, 'BK-710001', ReservationStatus::Completed);
        $res2 = $this->createReservation($customerTwo, $package, $s2, 'BK-710002', ReservationStatus::Completed);
        $res3 = $this->createReservation($customerThree, $package, $s3, 'BK-710003', ReservationStatus::Completed);

        $publishedTestimonial = Testimonial::create([
            'user_id' => $customerOne->id,
            'reservation_id' => $res1->id,
            'rating' => 5,
            'comment' => 'Ruang studio bersih, rapi, dan pencahayaannya sangat bagus.',
            'is_published' => true,
        ]);

        $pendingTestimonial = Testimonial::create([
            'user_id' => $customerTwo->id,
            'reservation_id' => $res2->id,
            'rating' => 5,
            'comment' => 'Remote shutter responsif dan hasil fotonya langsung siap.',
            'is_published' => false,
        ]);

        $testimonialToDelete = Testimonial::create([
            'user_id' => $customerThree->id,
            'reservation_id' => $res3->id,
            'rating' => 2,
            'comment' => 'Komentar uji coba yang akan dihapus oleh admin.',
            'is_published' => false,
        ]);

        // 1. Filter status pada /admin/testimoni.
        $allResponse = $this->actingAs($admin)->get(route('admin.testimonials.index'));
        $allResponse->assertOk();
        $allResponse->assertViewIs('admin.testimonials.index');
        $allResponse->assertSee($publishedTestimonial->comment);
        $allResponse->assertSee($pendingTestimonial->comment);
        $allResponse->assertSee($testimonialToDelete->comment);

        $publishedFilter = $this->actingAs($admin)->get(route('admin.testimonials.index', ['status' => 'published']));
        $publishedFilter->assertOk();
        $this->assertSame('published', $publishedFilter->viewData('selectedStatus'));
        $publishedFilter->assertSee($publishedTestimonial->comment);
        $publishedFilter->assertDontSee($pendingTestimonial->comment);
        $publishedFilter->assertDontSee($testimonialToDelete->comment);

        $pendingFilter = $this->actingAs($admin)->get(route('admin.testimonials.index', ['status' => 'pending']));
        $pendingFilter->assertOk();
        $this->assertSame('pending', $pendingFilter->viewData('selectedStatus'));
        $pendingFilter->assertSee($pendingTestimonial->comment);
        $pendingFilter->assertSee($testimonialToDelete->comment);
        $pendingFilter->assertDontSee($publishedTestimonial->comment);

        // 2. Toggle is_published mengubah visibilitas testimoni pada beranda (GET /).
        $homeBefore = $this->get(route('home'));
        $homeBefore->assertOk();
        $homeBefore->assertSee($publishedTestimonial->comment);
        $homeBefore->assertDontSee($pendingTestimonial->comment);

        // Publikasikan testimoni pending -> muncul di beranda.
        $this->actingAs($admin)
            ->from(route('admin.testimonials.index'))
            ->patch(route('admin.testimonials.toggle', $pendingTestimonial))
            ->assertRedirect(route('admin.testimonials.index'))
            ->assertSessionHas('success');
        $this->assertTrue($pendingTestimonial->fresh()->is_published);

        $homeAfterPublish = $this->get(route('home'));
        $homeAfterPublish->assertOk();
        $homeAfterPublish->assertSee($publishedTestimonial->comment);
        $homeAfterPublish->assertSee($pendingTestimonial->comment);

        // Sembunyikan testimoni yang tadinya tampil -> hilang dari beranda.
        $this->actingAs($admin)
            ->from(route('admin.testimonials.index'))
            ->patch(route('admin.testimonials.toggle', $publishedTestimonial))
            ->assertRedirect(route('admin.testimonials.index'))
            ->assertSessionHas('success');
        $this->assertFalse($publishedTestimonial->fresh()->is_published);

        $homeAfterUnpublish = $this->get(route('home'));
        $homeAfterUnpublish->assertOk();
        $homeAfterUnpublish->assertDontSee($publishedTestimonial->comment);
        $homeAfterUnpublish->assertSee($pendingTestimonial->comment);

        // 3. Hapus testimoni berhasil.
        $this->actingAs($admin)
            ->from(route('admin.testimonials.index'))
            ->delete(route('admin.testimonials.destroy', $testimonialToDelete))
            ->assertRedirect(route('admin.testimonials.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('testimonials', ['id' => $testimonialToDelete->id]);
        $this->assertDatabaseCount('testimonials', 2);
    }

    public function test_laporan_bulanan_menampilkan_metrik_dan_tabel_rinci_sesuai_filter_bulan_dan_layanan(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 10:00:00', 'Asia/Jakarta'));

        $admin = $this->createAdmin();
        $customerA = User::factory()->create(['name' => 'Nadia Putri', 'email' => 'nadia@example.com']);
        $customerB = User::factory()->create(['name' => 'Bima Pratama', 'email' => 'bima@example.com']);

        $studioService = $this->createService(ServiceType::Studio, 'Studio Privat Bingkai');
        $onDemandService = $this->createService(ServiceType::OnDemand, 'Home Studio On-Demand');

        $studioSolo = $this->createPackage($studioService, 'Solo Basic', 75000);
        $studioDuo = $this->createPackage($studioService, 'Duo Studio', 130000);
        $homeFamily = $this->createPackage($onDemandService, 'Home Family', 250000);

        // --- Data Desember 2026 (bulan berjalan) ---
        // R1: Studio, selesai + lunas (Rp 75.000) -> masuk metrik & pendapatan.
        $s1 = $this->createSchedule($studioService, '2026-12-06', '09:00:00', '10:30:00', false);
        $r1 = $this->createReservation(
            $customerA,
            $studioSolo,
            $s1,
            'BK-900001',
            ReservationStatus::Completed,
            Carbon::parse('2026-12-05 10:00:00', 'Asia/Jakarta'),
        );
        $this->createPayment($r1, PaymentStatus::Paid, 75000, Carbon::parse('2026-12-05 11:00:00', 'Asia/Jakarta'));

        // R2: Studio, dikonfirmasi + 1 ditolak (diabaikan) & 1 lunas (Rp 130.000) -> masuk metrik & pendapatan.
        $s2 = $this->createSchedule($studioService, '2026-12-11', '09:00:00', '10:30:00', false);
        $r2 = $this->createReservation(
            $customerB,
            $studioDuo,
            $s2,
            'BK-900002',
            ReservationStatus::Confirmed,
            Carbon::parse('2026-12-10 14:00:00', 'Asia/Jakarta'),
        );
        $this->createPayment($r2, PaymentStatus::Rejected, 50000, null, [
            'rejection_reason' => 'Nominal tidak sesuai',
        ]);
        $this->createPayment($r2, PaymentStatus::Paid, 130000, Carbon::parse('2026-12-10 15:00:00', 'Asia/Jakarta'));

        // R3: Studio, menunggu + pembayaran pending -> masuk totalReservations, tidak masuk pendapatan/rata-rata.
        $s3 = $this->createSchedule($studioService, '2026-12-13', '09:00:00', '10:30:00', false);
        $r3 = $this->createReservation(
            $customerA,
            $studioSolo,
            $s3,
            'BK-900003',
            ReservationStatus::Pending,
            Carbon::parse('2026-12-12 09:00:00', 'Asia/Jakarta'),
        );
        $this->createPayment($r3, PaymentStatus::Pending, 75000);

        // R4: Studio, dibatalkan + pembayaran lunas -> tidak boleh masuk totalReservations, totalRevenue, maupun rata-rata.
        $s4 = $this->createSchedule($studioService, '2026-12-16', '09:00:00', '10:30:00', true);
        $r4 = $this->createReservation(
            $customerB,
            $studioDuo,
            $s4,
            'BK-900004',
            ReservationStatus::Cancelled,
            Carbon::parse('2026-12-14 08:00:00', 'Asia/Jakarta'),
        );
        $this->createPayment($r4, PaymentStatus::Paid, 150000, Carbon::parse('2026-12-14 08:30:00', 'Asia/Jakarta'));

        // R5: On-Demand, selesai + lunas (Rp 270.000 termasuk zona transport) -> masuk metrik & pendapatan semua layanan.
        $s5 = $this->createSchedule($onDemandService, '2026-12-17', '09:00:00', '11:00:00', false);
        $r5 = $this->createReservation(
            $customerA,
            $homeFamily,
            $s5,
            'BK-900005',
            ReservationStatus::Completed,
            Carbon::parse('2026-12-15 09:00:00', 'Asia/Jakarta'),
        );
        $this->createPayment($r5, PaymentStatus::Paid, 270000, Carbon::parse('2026-12-15 09:30:00', 'Asia/Jakarta'));

        // --- Data November 2026 ---
        // R6: On-Demand, dikonfirmasi + lunas (Rp 250.000).
        $s6 = $this->createSchedule($onDemandService, '2026-11-21', '09:00:00', '11:00:00', false);
        $r6 = $this->createReservation(
            $customerB,
            $homeFamily,
            $s6,
            'BK-900006',
            ReservationStatus::Confirmed,
            Carbon::parse('2026-11-20 11:00:00', 'Asia/Jakarta'),
        );
        $this->createPayment($r6, PaymentStatus::Paid, 250000, Carbon::parse('2026-11-20 12:00:00', 'Asia/Jakarta'));

        // R7: Studio, dibatalkan + lunas (Rp 100.000) -> tidak dihitung.
        $s7 = $this->createSchedule($studioService, '2026-11-23', '09:00:00', '10:30:00', true);
        $r7 = $this->createReservation(
            $customerA,
            $studioSolo,
            $s7,
            'BK-900007',
            ReservationStatus::Cancelled,
            Carbon::parse('2026-11-22 10:00:00', 'Asia/Jakarta'),
        );
        $this->createPayment($r7, PaymentStatus::Paid, 100000, Carbon::parse('2026-11-22 10:30:00', 'Asia/Jakarta'));

        // 1. Laporan bulan berjalan (default 2026-12, semua layanan).
        $decemberAll = $this->actingAs($admin)->get(route('admin.reports.index'));
        $decemberAll->assertOk();
        $decemberAll->assertViewIs('admin.reports.index');

        $this->assertSame('2026-12', $decemberAll->viewData('selectedMonth'));
        $this->assertNull($decemberAll->viewData('selectedServiceId'));
        $this->assertSame(4, $decemberAll->viewData('totalReservations'));
        $this->assertSame(475000, $decemberAll->viewData('totalRevenue'));
        $this->assertSame(3, $decemberAll->viewData('paidSessionsCount'));
        $this->assertSame(158333, $decemberAll->viewData('averagePerSession'));

        /** @var LengthAwarePaginator $decemberRows */
        $decemberRows = $decemberAll->viewData('rows');
        $this->assertSame(
            [$r5->id, $r4->id, $r3->id, $r2->id, $r1->id],
            $decemberRows->pluck('id')->all(),
        );

        $decemberAll->assertSee('Rp 475.000');
        $decemberAll->assertSee('Rp 158.333');
        $decemberAll->assertSee('Dari 3 sesi pembayaran lunas');
        $decemberAll->assertSee('BK-900001');
        $decemberAll->assertSee('BK-900002');
        $decemberAll->assertSee('BK-900003');
        $decemberAll->assertSee('BK-900004');
        $decemberAll->assertSee('BK-900005');
        $decemberAll->assertDontSee('BK-900006');
        $decemberAll->assertDontSee('BK-900007');

        // 2. Filter bulan 2026-12 dan layanan Studio.
        $decemberStudio = $this->actingAs($admin)->get(route('admin.reports.index', [
            'month' => '2026-12',
            'service' => $studioService->id,
        ]));
        $decemberStudio->assertOk();

        $this->assertSame('2026-12', $decemberStudio->viewData('selectedMonth'));
        $this->assertSame($studioService->id, $decemberStudio->viewData('selectedServiceId'));
        $this->assertSame(3, $decemberStudio->viewData('totalReservations'));
        $this->assertSame(205000, $decemberStudio->viewData('totalRevenue'));
        $this->assertSame(2, $decemberStudio->viewData('paidSessionsCount'));
        $this->assertSame(102500, $decemberStudio->viewData('averagePerSession'));

        $decemberStudio->assertSee('Rp 205.000');
        $decemberStudio->assertSee('Rp 102.500');
        $decemberStudio->assertSee('Dari 2 sesi pembayaran lunas');
        $decemberStudio->assertSee('BK-900001');
        $decemberStudio->assertSee('BK-900002');
        $decemberStudio->assertSee('BK-900003');
        $decemberStudio->assertSee('BK-900004');
        $decemberStudio->assertDontSee('BK-900005');
        $decemberStudio->assertDontSee('BK-900006');

        // 3. Filter bulan sebelumnya (2026-11, semua layanan).
        $novemberAll = $this->actingAs($admin)->get(route('admin.reports.index', [
            'month' => '2026-11',
        ]));
        $novemberAll->assertOk();

        $this->assertSame('2026-11', $novemberAll->viewData('selectedMonth'));
        $this->assertSame(1, $novemberAll->viewData('totalReservations'));
        $this->assertSame(250000, $novemberAll->viewData('totalRevenue'));
        $this->assertSame(1, $novemberAll->viewData('paidSessionsCount'));
        $this->assertSame(250000, $novemberAll->viewData('averagePerSession'));

        $novemberAll->assertSee('Rp 250.000');
        $novemberAll->assertSee('Dari 1 sesi pembayaran lunas');
        $novemberAll->assertSee('BK-900006');
        $novemberAll->assertSee('BK-900007');
        $novemberAll->assertDontSee('BK-900001');
        $novemberAll->assertDontSee('BK-900005');

        // 4. Filter bulan 2026-11 + layanan Studio (hanya ada reservasi dibatalkan -> metrik 0).
        $novemberStudio = $this->actingAs($admin)->get(route('admin.reports.index', [
            'month' => '2026-11',
            'service' => $studioService->id,
        ]));
        $novemberStudio->assertOk();

        $this->assertSame(0, $novemberStudio->viewData('totalReservations'));
        $this->assertSame(0, $novemberStudio->viewData('totalRevenue'));
        $this->assertSame(0, $novemberStudio->viewData('paidSessionsCount'));
        $this->assertSame(0, $novemberStudio->viewData('averagePerSession'));
        $novemberStudio->assertSee('Dari 0 sesi pembayaran lunas');
        $novemberStudio->assertSee('BK-900007');
        $novemberStudio->assertDontSee('BK-900006');

        // 5. Filter bulan kosong menampilkan empty state yang sesuai.
        $octoberEmpty = $this->actingAs($admin)->get(route('admin.reports.index', [
            'month' => '2026-10',
        ]));
        $octoberEmpty->assertOk();
        $this->assertSame(0, $octoberEmpty->viewData('totalReservations'));
        $this->assertSame(0, $octoberEmpty->viewData('totalRevenue'));
        $this->assertSame(0, $octoberEmpty->viewData('averagePerSession'));
        $octoberEmpty->assertSee('Belum ada data reservasi pada periode ini');
    }

    private function createAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->role = UserRole::Admin;
        $admin->save();

        return $admin;
    }

    private function createService(ServiceType $type, string $name, bool $isActive = true): Service
    {
        return Service::create([
            'name' => $name,
            'type' => $type,
            'description' => "Deskripsi untuk {$name}.",
            'is_active' => $isActive,
        ]);
    }

    private function createPackage(Service $service, string $name, int $price, bool $isActive = true): Package
    {
        return Package::create([
            'service_id' => $service->id,
            'name' => $name,
            'price' => $price,
            'duration_minutes' => 30,
            'max_people' => 4,
            'is_active' => $isActive,
            'is_featured' => false,
        ]);
    }

    private function createSchedule(
        Service $service,
        string $date,
        string $startTime,
        string $endTime,
        bool $isAvailable = true,
    ): Schedule {
        return Schedule::create([
            'service_id' => $service->id,
            'date' => $date,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'is_available' => $isAvailable,
        ]);
    }

    private function createReservation(
        User $user,
        Package $package,
        Schedule $schedule,
        string $code,
        ReservationStatus $status,
        ?Carbon $createdAt = null,
    ): Reservation {
        $reservation = Reservation::create([
            'code' => $code,
            'user_id' => $user->id,
            'package_id' => $package->id,
            'schedule_id' => $schedule->id,
            'total_price' => $package->price,
            'status' => $status,
        ]);

        if ($createdAt !== null) {
            $reservation->forceFill([
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ])->save();
        }

        return $reservation;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createPayment(
        Reservation $reservation,
        PaymentStatus $status,
        int $amount,
        ?Carbon $paidAt = null,
        array $attributes = [],
    ): Payment {
        return Payment::create(array_merge([
            'reservation_id' => $reservation->id,
            'method' => PaymentMethod::Transfer,
            'amount' => $amount,
            'proof_file' => 'payment-proofs/contoh.jpg',
            'status' => $status,
            'paid_at' => $paidAt,
        ], $attributes));
    }
}
