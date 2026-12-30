<?php

return [

    /*
     * Akun admin awal. Nilai dibaca dari .env agar kredensial
     * tidak tertulis di dalam kode.
     */
    'admin' => [
        'name' => env('ADMIN_NAME', 'Admin Studio'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    /*
     * Nilai bawaan identitas brand dan operasional studio bila tabel settings belum diisi.
     */
    'brand' => [
        'name' => env('APP_NAME', 'KOKOROOM'),
        'tagline' => env('BRAND_TAGLINE', 'Atur pose sendiri. Foto sendiri. Di studio atau langsung di rumahmu.'),
        'studio_address' => env('STUDIO_ADDRESS', 'Jl. Studio KOKOROOM No. 12, Pekanbaru'),
        'whatsapp_number' => env('STUDIO_WHATSAPP', ''),
        'arrival_policy' => env('STUDIO_ARRIVAL_POLICY', 'Pelanggan wajib hadir minimal 15 menit sebelum jadwal booking. Keterlambatan lebih dari 10 menit dapat mengurangi durasi sesi.'),
        'bank_name' => env('STUDIO_BANK_NAME', 'BCA'),
        'bank_account_name' => env('STUDIO_BANK_ACCOUNT_NAME', 'KOKOROOM Studio'),
        'bank_account_number' => env('STUDIO_BANK_ACCOUNT_NUMBER', '1234-5678-9012'),
    ],

    /*
     * Rentang tahun ke depan untuk ketersediaan pemesanan jadwal otomatis.
     */
    'booking_horizon_years' => 5,

    /*
     * Jendela waktu standar per jenis layanan untuk Seeder maupun pembuatan otomatis
     * saat pelanggan memilih tanggal hingga 5 tahun ke depan yang belum memiliki jadwal khusus.
     */
    'default_slots' => [
        'studio' => [
            ['09:00', '10:30'],
            ['10:30', '12:00'],
            ['12:00', '13:30'],
            ['13:30', '15:00'],
            ['15:00', '16:30'],
            ['16:30', '18:00'],
            ['19:00', '20:30'],
        ],
        'on_demand' => [
            ['09:00', '11:00'],
            ['13:00', '15:00'],
            ['16:00', '18:00'],
        ],
    ],

];
