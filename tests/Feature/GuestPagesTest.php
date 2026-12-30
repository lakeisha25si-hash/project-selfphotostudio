<?php

namespace Tests\Feature;

use App\Enums\ReservationStatus;
use App\Enums\ServiceType;
use App\Models\Facility;
use App\Models\Gallery;
use App\Models\GalleryImage;
use App\Models\Package;
use App\Models\Reservation;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GuestPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('selfphotostudio_test', DB::connection()->getDatabaseName());
    }

    public function test_halaman_beranda_mengembalikan_200_dengan_empty_state_saat_database_kosong(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertViewIs('home');

        $response->assertSee('Atur pose sendiri. Foto sendiri. Tanpa antre balasan admin.');
        $response->assertSee('Pesan sesi dalam 4 langkah singkat');

        $response->assertSee('Layanan belum tersedia saat ini');
        $response->assertSee('Belum ada paket populer yang ditampilkan');
        $response->assertSee('Belum ada album galeri yang dipublikasikan');
        $response->assertSee('Belum ada testimoni yang ditampilkan');

        $this->assertCount(0, $response->viewData('services'));
        $this->assertCount(0, $response->viewData('featuredPackages'));
        $this->assertCount(0, $response->viewData('galleries'));
        $this->assertCount(0, $response->viewData('testimonials'));
    }

    public function test_halaman_beranda_menampilkan_layanan_aktif_paket_populer_galeri_terbaru_dan_testimoni_terpublikasi(): void
    {
        $studioService = Service::create([
            'name' => 'Studio Privat Bingkai',
            'type' => ServiceType::Studio,
            'description' => 'Ruang studio tertutup dengan remote shutter.',
            'is_active' => true,
        ]);

        $onDemandService = Service::create([
            'name' => 'Home Studio On-Demand',
            'type' => ServiceType::OnDemand,
            'description' => 'Peralatan studio dipasang langsung di rumah pelanggan.',
            'is_active' => true,
        ]);

        $inactiveService = Service::create([
            'name' => 'Layanan Arsip Nonaktif',
            'type' => ServiceType::Studio,
            'is_active' => false,
        ]);

        $shutterFacility = Facility::create(['name' => 'Remote Shutter Wireless']);
        $printFacility = Facility::create(['name' => 'Cetak 2 Strip Foto']);

        $featuredPackage = Package::create([
            'service_id' => $studioService->id,
            'name' => 'Paket Studio Favorit',
            'price' => 85000,
            'duration_minutes' => 25,
            'max_people' => 2,
            'is_active' => true,
            'is_featured' => true,
        ]);
        $featuredPackage->facilities()->attach([$shutterFacility->id, $printFacility->id]);

        Package::create([
            'service_id' => $studioService->id,
            'name' => 'Paket Reguler Standar',
            'price' => 65000,
            'duration_minutes' => 20,
            'max_people' => 1,
            'is_active' => true,
            'is_featured' => false,
        ]);

        Package::create([
            'service_id' => $studioService->id,
            'name' => 'Paket Arsip Featured',
            'price' => 95000,
            'duration_minutes' => 30,
            'max_people' => 4,
            'is_active' => false,
            'is_featured' => true,
        ]);

        Package::create([
            'service_id' => $inactiveService->id,
            'name' => 'Paket Layanan Nonaktif',
            'price' => 75000,
            'duration_minutes' => 20,
            'max_people' => 2,
            'is_active' => true,
            'is_featured' => true,
        ]);

        $oldestGallery = Gallery::create([
            'service_id' => $studioService->id,
            'title' => 'Album Lama Terlewat',
            'description' => 'Album lama yang tergeser oleh enam album terbaru.',
        ]);
        $oldestGallery->forceFill([
            'created_at' => now()->subDays(7),
            'updated_at' => now()->subDays(7),
        ])->save();

        for ($i = 1; $i <= 5; $i++) {
            $album = Gallery::create([
                'service_id' => $studioService->id,
                'title' => "Album Terbaru 0{$i}",
            ]);
            $album->forceFill([
                'created_at' => now()->subDays(6 - $i),
                'updated_at' => now()->subDays(6 - $i),
            ])->save();
        }

        $latestGallery = Gallery::create([
            'service_id' => $onDemandService->id,
            'title' => 'Album Wisuda Hangat',
            'description' => 'Momen wisuda bersama keluarga di ruang tamu.',
        ]);
        $latestGallery->forceFill([
            'created_at' => now(),
            'updated_at' => now(),
        ])->save();

        GalleryImage::create([
            'gallery_id' => $latestGallery->id,
            'image_path' => 'galleries/wisuda-1.jpg',
            'caption' => 'Pose wisuda pertama',
        ]);
        GalleryImage::create([
            'gallery_id' => $latestGallery->id,
            'image_path' => 'galleries/wisuda-2.jpg',
            'caption' => 'Pose wisuda kedua',
        ]);

        $publishedAuthor = User::factory()->create(['name' => 'Rina Kusuma']);
        $hiddenAuthor = User::factory()->create(['name' => 'Budi Internal']);

        $scheduleOne = Schedule::create([
            'service_id' => $studioService->id,
            'date' => today()->toDateString(),
            'start_time' => '09:00:00',
            'end_time' => '10:30:00',
            'is_available' => false,
        ]);

        $scheduleTwo = Schedule::create([
            'service_id' => $studioService->id,
            'date' => today()->toDateString(),
            'start_time' => '11:00:00',
            'end_time' => '12:30:00',
            'is_available' => false,
        ]);

        $reservationOne = Reservation::create([
            'code' => 'BK-3001',
            'user_id' => $publishedAuthor->id,
            'package_id' => $featuredPackage->id,
            'schedule_id' => $scheduleOne->id,
            'total_price' => 85000,
            'status' => ReservationStatus::Completed,
        ]);

        $reservationTwo = Reservation::create([
            'code' => 'BK-3002',
            'user_id' => $hiddenAuthor->id,
            'package_id' => $featuredPackage->id,
            'schedule_id' => $scheduleTwo->id,
            'total_price' => 85000,
            'status' => ReservationStatus::Completed,
        ]);

        $publishedTestimonial = Testimonial::create([
            'user_id' => $publishedAuthor->id,
            'reservation_id' => $reservationOne->id,
            'rating' => 5,
            'comment' => 'Hasil cetak cepat dan pencahayaannya lembut sekali!',
            'is_published' => true,
        ]);

        Testimonial::create([
            'user_id' => $hiddenAuthor->id,
            'reservation_id' => $reservationTwo->id,
            'rating' => 4,
            'comment' => 'Ulasan internal yang belum dimoderasi.',
            'is_published' => false,
        ]);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertViewIs('home');

        $response->assertSee('Studio Privat Bingkai');
        $response->assertSee('Home Studio On-Demand');
        $response->assertDontSee('Layanan Arsip Nonaktif');
        $response->assertDontSee('Tarif Zona Transport On-Demand');

        $response->assertSee('Paket Studio Favorit');
        $response->assertSee('Rp 85.000');
        $response->assertSee('Remote Shutter Wireless');
        $response->assertSee('Cetak 2 Strip Foto');
        $response->assertDontSee('Paket Reguler Standar');
        $response->assertDontSee('Paket Arsip Featured');
        $response->assertDontSee('Paket Layanan Nonaktif');
        $this->assertSame(
            [$featuredPackage->id],
            $response->viewData('featuredPackages')->pluck('id')->all(),
        );

        $response->assertSee('Album Wisuda Hangat');
        $response->assertSee('2 foto');
        $response->assertDontSee('Album Lama Terlewat');
        $this->assertCount(6, $response->viewData('galleries'));

        $response->assertSee('Hasil cetak cepat dan pencahayaannya lembut sekali!');
        $response->assertSee('Rina Kusuma');
        $response->assertDontSee('Ulasan internal yang belum dimoderasi.');
        $response->assertDontSee('Budi Internal');
        $this->assertSame(
            [$publishedTestimonial->id],
            $response->viewData('testimonials')->pluck('id')->all(),
        );
    }

    public function test_halaman_layanan_menampilkan_paket_aktif_fasilitas_dan_zona_transport_on_demand(): void
    {
        $studioService = Service::create([
            'name' => 'Studio Privat Bingkai',
            'type' => ServiceType::Studio,
            'is_active' => true,
        ]);

        $onDemandService = Service::create([
            'name' => 'Home Studio On-Demand',
            'type' => ServiceType::OnDemand,
            'is_active' => true,
        ]);

        $inactiveService = Service::create([
            'name' => 'Layanan Arsip Nonaktif',
            'type' => ServiceType::Studio,
            'is_active' => false,
        ]);

        $shutter = Facility::create(['name' => 'Remote Shutter']);
        $backdrop = Facility::create(['name' => 'Backdrop Minimalis']);
        $portableLighting = Facility::create(['name' => 'Lampu Studio Portable']);

        $studioPackage = Package::create([
            'service_id' => $studioService->id,
            'name' => 'Paket Solo Minimalis',
            'price' => 65000,
            'duration_minutes' => 20,
            'max_people' => 1,
            'is_active' => true,
            'is_featured' => true,
        ]);
        $studioPackage->facilities()->attach([$shutter->id, $backdrop->id]);

        $onDemandPackage = Package::create([
            'service_id' => $onDemandService->id,
            'name' => 'Paket Keluarga Ruang Tamu',
            'price' => 250000,
            'duration_minutes' => 90,
            'max_people' => 8,
            'is_active' => true,
            'is_featured' => false,
        ]);
        $onDemandPackage->facilities()->attach([$portableLighting->id]);

        Package::create([
            'service_id' => $studioService->id,
            'name' => 'Paket Nonaktif Rahasia',
            'price' => 50000,
            'duration_minutes' => 15,
            'max_people' => 1,
            'is_active' => false,
            'is_featured' => false,
        ]);

        Package::create([
            'service_id' => $inactiveService->id,
            'name' => 'Paket Layanan Mati',
            'price' => 70000,
            'duration_minutes' => 20,
            'max_people' => 2,
            'is_active' => true,
            'is_featured' => false,
        ]);

        $response = $this->get(route('services.index'));

        $response->assertOk();
        $response->assertViewIs('services.index');

        $response->assertSee('Paket Solo Minimalis');
        $response->assertSee('Rp 65.000');
        $response->assertSee('Paket Keluarga Ruang Tamu');
        $response->assertSee('Rp 250.000');
        $response->assertSee('2 paket ditemukan');

        $response->assertSee('Remote Shutter');
        $response->assertSee('Backdrop Minimalis');
        $response->assertSee('Lampu Studio Portable');

        $response->assertSee('Tarif zona transport On-Demand');
        $response->assertSee('Zona 1');
        $response->assertSee('0 sampai 5 km dari studio');
        $response->assertSee('Rp 20.000');
        $response->assertSee('Zona 2');
        $response->assertSee('Lebih dari 5 sampai 10 km dari studio');
        $response->assertSee('Rp 35.000');
        $response->assertSee('Zona 3');
        $response->assertSee('Lebih dari 10 km dari studio');
        $response->assertSee('Rp 50.000');

        $response->assertDontSee('Layanan Arsip Nonaktif');
        $response->assertDontSee('Paket Nonaktif Rahasia');
        $response->assertDontSee('Paket Layanan Mati');
    }

    public function test_halaman_layanan_mendukung_pencarian_filter_jenis_dan_empty_state_saat_tidak_cocok(): void
    {
        $studioService = Service::create([
            'name' => 'Studio Privat Bingkai',
            'type' => ServiceType::Studio,
            'is_active' => true,
        ]);

        $onDemandService = Service::create([
            'name' => 'Home Studio On-Demand',
            'type' => ServiceType::OnDemand,
            'is_active' => true,
        ]);

        $soloPackage = Package::create([
            'service_id' => $studioService->id,
            'name' => 'Solo Studio Basic',
            'price' => 65000,
            'duration_minutes' => 20,
            'max_people' => 1,
            'is_active' => true,
            'is_featured' => true,
        ]);

        Package::create([
            'service_id' => $studioService->id,
            'name' => 'Sahabat Studio Plus',
            'price' => 110000,
            'duration_minutes' => 30,
            'max_people' => 4,
            'is_active' => true,
            'is_featured' => false,
        ]);

        $onDemandPackage = Package::create([
            'service_id' => $onDemandService->id,
            'name' => 'Perayaan Keluarga On-Demand',
            'price' => 300000,
            'duration_minutes' => 120,
            'max_people' => 10,
            'is_active' => true,
            'is_featured' => false,
        ]);

        $searchResponse = $this->get(route('services.index', ['q' => 'Solo']));

        $searchResponse->assertOk();
        $searchResponse->assertSee('Solo Studio Basic');
        $searchResponse->assertSee('1 paket ditemukan');
        $searchResponse->assertDontSee('Sahabat Studio Plus');
        $searchResponse->assertDontSee('Perayaan Keluarga On-Demand');
        $this->assertSame(
            [$soloPackage->id],
            $searchResponse->viewData('packages')->pluck('id')->all(),
        );

        $typeResponse = $this->get(route('services.index', ['type' => ServiceType::OnDemand->value]));

        $typeResponse->assertOk();
        $typeResponse->assertSee('Perayaan Keluarga On-Demand');
        $typeResponse->assertSee('1 paket ditemukan');
        $typeResponse->assertDontSee('Solo Studio Basic');
        $typeResponse->assertDontSee('Sahabat Studio Plus');
        $this->assertSame(
            [$onDemandPackage->id],
            $typeResponse->viewData('packages')->pluck('id')->all(),
        );

        $emptySearchResponse = $this->get(route('services.index', [
            'q' => 'Solo',
            'type' => ServiceType::OnDemand->value,
        ]));

        $emptySearchResponse->assertOk();
        $emptySearchResponse->assertSee('0 paket ditemukan');
        $emptySearchResponse->assertSee('Tidak ada paket yang cocok dengan pencarianmu');
        $emptySearchResponse->assertSee('Reset filter');
        $this->assertCount(0, $emptySearchResponse->viewData('packages'));
    }

    public function test_halaman_galeri_menampilkan_empty_state_saat_kosong(): void
    {
        $response = $this->get(route('gallery.index'));

        $response->assertOk();
        $response->assertViewIs('gallery.index');
        $response->assertSee('Belum ada album galeri tersedia');
        $response->assertSee('Album foto hasil sesi akan segera kami tampilkan di halaman ini.');
        $this->assertCount(0, $response->viewData('galleries'));
    }

    public function test_halaman_galeri_mendukung_pagination_dan_filter_layanan(): void
    {
        $studioService = Service::create([
            'name' => 'Studio Privat Bingkai',
            'type' => ServiceType::Studio,
            'is_active' => true,
        ]);

        $onDemandService = Service::create([
            'name' => 'Home Studio On-Demand',
            'type' => ServiceType::OnDemand,
            'is_active' => true,
        ]);

        $emptyService = Service::create([
            'name' => 'Studio Mini Ekspres',
            'type' => ServiceType::Studio,
            'is_active' => true,
        ]);

        for ($i = 1; $i <= 6; $i++) {
            $album = Gallery::create([
                'service_id' => $studioService->id,
                'title' => sprintf('Album Studio %02d', $i),
                'description' => "Dokumentasi sesi studio nomor {$i}.",
            ]);
            $album->forceFill([
                'created_at' => now()->subMinutes(10 * (9 - $i)),
                'updated_at' => now()->subMinutes(10 * (9 - $i)),
            ])->save();
        }

        for ($i = 7; $i <= 8; $i++) {
            $album = Gallery::create([
                'service_id' => $onDemandService->id,
                'title' => sprintf('Album Rumah %02d', $i),
                'description' => "Dokumentasi sesi on-demand nomor {$i}.",
            ]);
            $album->forceFill([
                'created_at' => now()->subMinutes(10 * (9 - $i)),
                'updated_at' => now()->subMinutes(10 * (9 - $i)),
            ])->save();

            if ($i === 8) {
                GalleryImage::create([
                    'gallery_id' => $album->id,
                    'image_path' => 'galleries/rumah-08-a.jpg',
                    'caption' => 'Foto ruang tamu',
                ]);
                GalleryImage::create([
                    'gallery_id' => $album->id,
                    'image_path' => 'galleries/rumah-08-b.jpg',
                    'caption' => 'Foto keluarga hangat',
                ]);
            }
        }

        $pageOne = $this->get(route('gallery.index'));

        $pageOne->assertOk();
        $pageOne->assertViewIs('gallery.index');

        /** @var LengthAwarePaginator $pageOneGalleries */
        $pageOneGalleries = $pageOne->viewData('galleries');
        $this->assertInstanceOf(LengthAwarePaginator::class, $pageOneGalleries);
        $this->assertSame(8, $pageOneGalleries->total());
        $this->assertSame(6, $pageOneGalleries->count());
        $this->assertSame(1, $pageOneGalleries->currentPage());

        $pageOne->assertSee('Album Rumah 08');
        $pageOne->assertSee('2 foto');
        $pageOne->assertSee('Album Rumah 07');
        $pageOne->assertSee('Album Studio 06');
        $pageOne->assertSee('Album Studio 03');
        $pageOne->assertDontSee('Album Studio 02');
        $pageOne->assertDontSee('Album Studio 01');
        $pageOne->assertSee('page=2');

        $pageTwo = $this->get(route('gallery.index', ['page' => 2]));

        $pageTwo->assertOk();

        /** @var LengthAwarePaginator $pageTwoGalleries */
        $pageTwoGalleries = $pageTwo->viewData('galleries');
        $this->assertSame(2, $pageTwoGalleries->count());
        $this->assertSame(2, $pageTwoGalleries->currentPage());

        $pageTwo->assertSee('Album Studio 02');
        $pageTwo->assertSee('Album Studio 01');
        $pageTwo->assertDontSee('Album Rumah 08');
        $pageTwo->assertDontSee('Album Studio 03');

        $filteredByService = $this->get(route('gallery.index', ['service' => $onDemandService->id]));

        $filteredByService->assertOk();

        /** @var LengthAwarePaginator $filteredGalleries */
        $filteredGalleries = $filteredByService->viewData('galleries');
        $this->assertSame(2, $filteredGalleries->total());
        $this->assertSame($onDemandService->id, $filteredByService->viewData('selectedServiceId'));
        $filteredByService->assertSee('Album Rumah 08');
        $filteredByService->assertSee('Album Rumah 07');
        $filteredByService->assertDontSee('Album Studio 06');
        $filteredByService->assertDontSee('Album Studio 01');

        $emptyFiltered = $this->get(route('gallery.index', ['service' => $emptyService->id]));

        $emptyFiltered->assertOk();
        $emptyFiltered->assertSee('Belum ada album galeri tersedia');
        $emptyFiltered->assertSee('Belum ada album pada layanan yang dipilih. Tampilkan seluruh album untuk melihat koleksi lainnya.');
        $emptyFiltered->assertSee('Tampilkan semua album');
    }

    public function test_konfigurasi_assets_slots_memuat_image_slot_dan_video_slot_beserta_metadata_lengkap(): void
    {
        $slots = config('assets.slots');

        $this->assertIsArray($slots);
        $this->assertNotEmpty($slots);

        $expectedKeys = [
            'hero_primary',
            'hero_secondary',
            'service_studio',
            'service_on_demand',
            'package_fallback',
            'gallery_fallback',
            'studio_reel',
            'hero_video',
        ];

        foreach ($expectedKeys as $expectedKey) {
            $this->assertArrayHasKey($expectedKey, $slots);
        }

        $requiredMetadataKeys = [
            'slot',
            'type',
            'description',
            'position',
            'ratio',
            'filename',
            'folder',
        ];

        $imageSlots = [];
        $videoSlots = [];

        foreach ($slots as $key => $slot) {
            $this->assertIsArray($slot, "Slot {$key} harus berbentuk array.");

            foreach ($requiredMetadataKeys as $metadataKey) {
                $this->assertArrayHasKey($metadataKey, $slot, "Slot {$key} tidak memiliki metadata {$metadataKey}.");
                $this->assertIsString($slot[$metadataKey], "Metadata {$metadataKey} pada slot {$key} harus string.");
                $this->assertNotSame('', trim($slot[$metadataKey]), "Metadata {$metadataKey} pada slot {$key} tidak boleh kosong.");
            }

            $this->assertContains($slot['type'], ['image', 'video'], "Tipe slot {$key} harus image atau video.");

            if ($slot['type'] === 'image') {
                $this->assertStringStartsWith('IMAGE SLOT', $slot['slot']);
                $this->assertArrayHasKey('src', $slot);
                $this->assertIsString($slot['src']);
                $this->assertNotSame('', trim($slot['src']));
                $imageSlots[] = $key;
            }

            if ($slot['type'] === 'video') {
                $this->assertStringStartsWith('VIDEO SLOT', $slot['slot']);
                $videoSlots[] = $key;
            }
        }

        $this->assertNotEmpty($imageSlots);
        $this->assertNotEmpty($videoSlots);

        $homeResponse = $this->get(route('home'));
        $homeResponse->assertOk();
        $homeResponse->assertSee('IMAGE SLOT: hero_primary', false);
        $homeResponse->assertSee('VIDEO SLOT: studio_reel', false);
        $homeResponse->assertSee((string) config('assets.slots.hero_primary.src'));
    }

    public function test_beranda_menampilkan_video_motion_hero_yang_valid(): void
    {
        $videoSrc = (string) config('assets.slots.hero_video.src');
        $this->assertSame('/videos/hero-studio-prep.mp4', $videoSrc);

        $videoPath = public_path('videos/hero-studio-prep.mp4');
        $this->assertFileExists($videoPath);
        $this->assertGreaterThan(100000, filesize($videoPath));

        $header = file_get_contents($videoPath, false, null, 0, 16);
        $this->assertIsString($header);
        $this->assertSame('ftyp', substr($header, 4, 4));

        $response = $this->get(route('home'));
        $response->assertOk();
        $response->assertSee('VIDEO SLOT: hero_video', false);
        $response->assertSee('IMAGE SLOT: hero_primary', false);
        $response->assertSee('/videos/hero-studio-prep.mp4', false);
        $response->assertSee('autoplay', false);
        $response->assertSee('muted', false);
        $response->assertSee('loop', false);
        $response->assertSee('playsinline', false);
        $response->assertDontSee('data-hero-video-toggle', false);
        $response->assertDontSee('Jeda video');
    }
}
