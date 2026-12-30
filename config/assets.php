<?php

/*
 * Registrasi terpusat slot foto dan video untuk tampilan publik (IMAGE SLOT / VIDEO SLOT).
 * Sumber gambar memakai URL berlisensi Unsplash/Pexels tanpa watermark dan tanpa aset eksklusif pihak lain.
 */

return [

    'slots' => [

        'hero_primary' => [
            'slot' => 'IMAGE SLOT 01',
            'type' => 'image',
            'description' => 'Ruang self photo studio minimalis dengan dua softbox, cermin berdiri, dan kursi di tengah studio.',
            'position' => 'Beranda — Hero kanan kolom kiri',
            'ratio' => '4 / 5',
            'filename' => 'hero-studio-utama.jpg',
            'folder' => 'images/hero',
            'src' => 'https://images.pexels.com/photos/10811922/pexels-photo-10811922.jpeg?auto=compress&cs=tinysrgb&w=1200',
            'alt' => 'Ruang self photo studio dengan dua softbox, cermin berdiri, dan kursi berlatar bersih',
            'tone' => 'sage',
        ],

        'hero_secondary' => [
            'slot' => 'IMAGE SLOT 02',
            'type' => 'image',
            'description' => 'Sekelompok sahabat tersenyum ceria saat mengabadikan momen swafoto bersama.',
            'position' => 'Beranda — Hero kanan kolom kanan',
            'ratio' => '4 / 5',
            'filename' => 'hero-sahabat-swafoto.jpg',
            'folder' => 'images/hero',
            'src' => 'https://images.unsplash.com/photo-1779896412033-a488b4472745?auto=format&fit=crop&w=1200&q=80',
            'alt' => 'Empat sahabat tersenyum akrab saat mengambil foto bersama',
            'tone' => 'blush',
        ],

        'service_studio' => [
            'slot' => 'IMAGE SLOT 03',
            'type' => 'image',
            'description' => 'Ruang studio foto dilengkapi gulungan backdrop, tripod, dan pencahayaan studio hangat.',
            'position' => 'Beranda & Layanan — Kartu layanan Sesi di Studio',
            'ratio' => '4 / 3',
            'filename' => 'layanan-sesi-studio.jpg',
            'folder' => 'images/services',
            'src' => 'https://images.unsplash.com/photo-1767130298927-2df12c33e5d6?auto=format&fit=crop&w=1200&q=80',
            'alt' => 'Setup ruang studio foto dengan backdrop gulung, tripod, dan pencahayaan hangat',
            'tone' => 'sage',
        ],

        'service_on_demand' => [
            'slot' => 'IMAGE SLOT 04',
            'type' => 'image',
            'description' => 'Keluarga besar tersenyum hangat berfoto bersama di studio dengan latar bata krem minimalis.',
            'position' => 'Beranda & Layanan — Kartu layanan On-Demand ke Rumah',
            'ratio' => '4 / 3',
            'filename' => 'layanan-ondemand-rumah.jpg',
            'folder' => 'images/services',
            'src' => '/images/demo/family-1.jpg',
            'alt' => 'Keluarga besar tersenyum bersama saat sesi self photo di studio bernuansa hangat',
            'tone' => 'sand',
        ],

        'package_fallback' => [
            'slot' => 'IMAGE SLOT 05',
            'type' => 'image',
            'description' => 'Kamera instan dan tumpukan hasil cetak foto sebagai gambar cadangan kartu paket.',
            'position' => 'Beranda & Layanan — Kartu paket saat cover_image belum diunggah',
            'ratio' => '4 / 3',
            'filename' => 'paket-cetak-fallback.jpg',
            'folder' => 'images/packages',
            'src' => 'https://images.unsplash.com/photo-1788299527271-70f6ea80dc26?auto=format&fit=crop&w=1200&q=80',
            'alt' => 'Kamera instan putih di atas meja bersama hasil cetak foto yang tertata rapi',
            'tone' => 'sand',
        ],

        'gallery_fallback' => [
            'slot' => 'IMAGE SLOT 06',
            'type' => 'image',
            'description' => 'Lampu octabox studio dan tirai krem dengan cahaya lembut sebagai gambar cadangan album galeri.',
            'position' => 'Beranda & Galeri — Kartu album saat cover_image belum diunggah',
            'ratio' => '4 / 5',
            'filename' => 'galeri-studio-fallback.jpg',
            'folder' => 'images/galleries',
            'src' => 'https://images.unsplash.com/photo-1736580602821-a829279aac5d?auto=format&fit=crop&w=1200&q=80',
            'alt' => 'Lampu softbox studio di samping tirai krem bernuansa lembut',
            'tone' => 'blush',
        ],

        'studio_reel' => [
            'slot' => 'VIDEO SLOT 01',
            'type' => 'video',
            'description' => 'Cuplikan video suasana persiapan hingga sesi foto mandiri di studio KOKOROOM.',
            'position' => 'Beranda — Placeholder slot video suasana studio',
            'ratio' => '16 / 9',
            'filename' => 'kokoroom-studio-reel.mp4',
            'folder' => 'videos/studio',
            'src' => null,
            'alt' => 'Cuplikan video suasana sesi self photo di studio KOKOROOM',
            'tone' => 'sage',
        ],

        'hero_video' => [
            'slot' => 'VIDEO SLOT 02',
            'type' => 'video',
            'description' => 'Video latar beranda bernuansa low-exposure menampilkan suasana studio foto minimalis dengan lampu Godox, backdrop kertas gulung, dan pose mandiri di depan kamera.',
            'position' => 'Beranda — Hero full-bleed latar belakang',
            'ratio' => '16 / 9',
            'filename' => 'hero-studio-prep.mp4',
            'folder' => 'videos',
            'src' => '/videos/hero-studio-prep.mp4',
            'alt' => 'Suasana studio self photo KOKOROOM bernuansa low-exposure dengan lampu studio Godox dan backdrop kertas gulung',
            'tone' => 'sage',
        ],

    ],

];
