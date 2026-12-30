<?php

namespace Database\Seeders;

use App\Models\Testimonial;
use Illuminate\Database\Seeder;

class TestimonialDummySeeder extends Seeder
{
    /**
     * Isi 4 ulasan contoh publik (dummy) secara idempoten.
     */
    public function run(): void
    {
        $definitions = [
            [
                'author_name' => 'Alya Maheswari',
                'rating' => 5,
                'comment' => 'Sesi Self Photo Studio di KOKOROOM super nyaman dan benar-benar privat. Pencahayaan softbox-nya membuat warna kulit terlihat natural, dan remote shutter-nya responsif.',
                'criticism' => null,
                'suggestion' => null,
            ],
            [
                'author_name' => 'Bima Sakti Nugroho',
                'rating' => 4,
                'comment' => 'Kami memesan layanan On-Demand untuk kumpul keluarga di rumah. Tim cepat merakit kamera, tripod, dan lampu portabel, lalu kami bebas berfoto sepuasnya tanpa fotografer.',
                'criticism' => 'Pilihan properti kacamata dan topi untuk anak-anak masih agak terbatas pada sesi kami kemarin.',
                'suggestion' => 'Akan lebih seru jika tersedia paket properti tema keluarga atau ulang tahun yang bisa dipilih saat reservasi.',
            ],
            [
                'author_name' => 'Clara Gunawan',
                'rating' => 5,
                'comment' => 'Datang bersama sahabat untuk sesi Duo Frame dan langsung jatuh cinta dengan suasana ruangan yang bersih serta pratinjau langsung di layar. Hasil cetak 4R-nya tajam dan rapi.',
                'criticism' => 'Area tunggu di depan ruang studio terasa sedikit padat saat jam sesi sore pergantian pelanggan.',
                'suggestion' => 'Menambahkan kursi tambahan dan pengingat jadwal masuk melalui pesan WhatsApp akan sangat membantu.',
            ],
            [
                'author_name' => 'Farhan Alamsyah',
                'rating' => 4,
                'comment' => 'Proses pemesanan lewat website jelas dan transparan, termasuk estimasi tarif transport zona untuk layanan On-Demand. Pengalaman swafoto di rumah jadi jauh lebih praktis.',
                'criticism' => 'Saat cuaca mendung, waktu tunggu kalibrasi cahaya sebelum sesi dimulai sempat memakan beberapa menit.',
                'suggestion' => 'Sediakan panduan singkat persiapan ruang dan pencahayaan rumah di halaman reservasi agar tim bisa lebih cepat siap.',
            ],
        ];

        foreach ($definitions as $item) {
            Testimonial::query()->firstOrCreate(
                [
                    'is_dummy' => true,
                    'author_name' => $item['author_name'],
                ],
                [
                    'user_id' => null,
                    'reservation_id' => null,
                    'source' => 'public',
                    'author_email' => null,
                    'rating' => $item['rating'],
                    'comment' => $item['comment'],
                    'criticism' => $item['criticism'],
                    'suggestion' => $item['suggestion'],
                    'is_published' => true,
                ],
            );
        }
    }
}
