<?php

namespace Database\Seeders;

use App\Enums\ServiceType;
use App\Models\Gallery;
use App\Models\GalleryImage;
use App\Models\Service;
use Illuminate\Database\Seeder;

class GalleryDummySeeder extends Seeder
{
    /**
     * Isi 5 album galeri dummy (total 15 foto) dari /images/demo secara idempoten.
     */
    public function run(): void
    {
        $studioService = Service::query()
            ->where('type', ServiceType::Studio->value)
            ->first();

        $onDemandService = Service::query()
            ->where('type', ServiceType::OnDemand->value)
            ->first();

        if ($studioService === null || $onDemandService === null) {
            $this->call(CatalogSeeder::class);

            $studioService = Service::query()
                ->where('type', ServiceType::Studio->value)
                ->firstOrFail();

            $onDemandService = Service::query()
                ->where('type', ServiceType::OnDemand->value)
                ->firstOrFail();
        }

        $definitions = [
            [
                'service' => $studioService,
                'title' => 'Studio Minimalis & Softbox',
                'description' => 'Ruang studio privat dengan pencahayaan softbox lembut. Ambil pose bebas menggunakan remote shutter tanpa fotografer.',
                'cover_image' => '/images/demo/studio-1.jpg',
                'images' => [
                    [
                        'image_path' => '/images/demo/studio-1.jpg',
                        'caption' => 'Setup studio minimalis lengkap dengan dua softbox lembut',
                    ],
                    [
                        'image_path' => '/images/demo/studio-2.jpg',
                        'caption' => 'Ekspresi santai saat menekan remote shutter sendiri',
                    ],
                    [
                        'image_path' => '/images/demo/studio-3.jpg',
                        'caption' => 'Sudut backdrop bersih untuk potret solo maupun berdua',
                    ],
                ],
            ],
            [
                'service' => $studioService,
                'title' => 'Momen Pasangan — Duo Frame',
                'description' => 'Sesi swafoto intim untuk berdua di ruangan tertutup yang nyaman, lengkap dengan pratinjau langsung di layar.',
                'cover_image' => '/images/demo/couple-1.jpg',
                'images' => [
                    [
                        'image_path' => '/images/demo/couple-1.jpg',
                        'caption' => 'Pose hangat berdua tanpa canggung di depan kamera',
                    ],
                    [
                        'image_path' => '/images/demo/couple-2.jpg',
                        'caption' => 'Tawa spontan yang tertangkap lewat remote shutter',
                    ],
                    [
                        'image_path' => '/images/demo/couple-3.jpg',
                        'caption' => 'Potret close-up manis dengan pencahayaan merata',
                    ],
                ],
            ],
            [
                'service' => $studioService,
                'title' => 'Seru Bareng Sahabat — Squad Session',
                'description' => 'Abadikan keseruan bersama teman-teman dalam satu ruangan privat tanpa batas gaya dan arahan fotografer.',
                'cover_image' => '/images/demo/friends-1.jpg',
                'images' => [
                    [
                        'image_path' => '/images/demo/friends-1.jpg',
                        'caption' => 'Gaya kompak bareng sahabat di sesi Squad Session',
                    ],
                    [
                        'image_path' => '/images/demo/friends-2.jpg',
                        'caption' => 'Momen tawa lepas saat berebut menekan remote shutter',
                    ],
                    [
                        'image_path' => '/images/demo/friends-3.jpg',
                        'caption' => 'Kombinasi pose candid ceria untuk kenangan bersama',
                    ],
                ],
            ],
            [
                'service' => $onDemandService,
                'title' => 'Hangatnya Keluarga di Rumah',
                'description' => 'Tim kami memasang kamera, tripod, dan lampu portabel langsung di ruang tamu. Keluarga tetap bebas berfoto sendiri tanpa fotografer.',
                'cover_image' => '/images/demo/family-1.jpg',
                'images' => [
                    [
                        'image_path' => '/images/demo/family-1.jpg',
                        'caption' => 'Setup self photo On-Demand yang menyatu di ruang tamu',
                    ],
                    [
                        'image_path' => '/images/demo/family-2.jpg',
                        'caption' => 'Potret hangat seluruh anggota keluarga di rumah sendiri',
                    ],
                    [
                        'image_path' => '/images/demo/family-4.jpg',
                        'caption' => 'Suasana santai tanpa harus bepergian ke luar rumah',
                    ],
                ],
            ],
            [
                'service' => $onDemandService,
                'title' => 'Pesta & Ulang Tahun di Rumah',
                'description' => 'Jadikan perayaan ulang tahun dan kumpul di rumah lebih berkesan dengan sudut self photo praktis yang dipasang oleh tim kami.',
                'cover_image' => '/images/demo/family-3.jpg',
                'images' => [
                    [
                        'image_path' => '/images/demo/family-3.jpg',
                        'caption' => 'Sudut foto perayaan keluarga yang siap pakai sepanjang acara',
                    ],
                    [
                        'image_path' => '/images/demo/friends-2.jpg',
                        'caption' => 'Keseruan tamu berpose bergantian dengan remote shutter',
                    ],
                    [
                        'image_path' => '/images/demo/studio-3.jpg',
                        'caption' => 'Hasil potret jernih berkat dukungan pencahayaan portabel',
                    ],
                ],
            ],
        ];

        foreach ($definitions as $definition) {
            $gallery = Gallery::query()->firstOrCreate(
                [
                    'service_id' => $definition['service']->id,
                    'title' => $definition['title'],
                ],
                [
                    'description' => $definition['description'],
                    'cover_image' => $definition['cover_image'],
                    'is_published' => true,
                    'is_dummy' => true,
                ],
            );

            foreach ($definition['images'] as $image) {
                GalleryImage::query()->firstOrCreate(
                    [
                        'gallery_id' => $gallery->id,
                        'image_path' => $image['image_path'],
                    ],
                    [
                        'caption' => $image['caption'],
                    ],
                );
            }
        }
    }
}
