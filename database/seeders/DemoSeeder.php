<?php

namespace Database\Seeders;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Enums\ServiceType;
use App\Enums\UserRole;
use App\Models\Gallery;
use App\Models\GalleryImage;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\ReservationLocation;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    /**
     * Isi data contoh (pelanggan, galeri, reservasi, pembayaran, dan testimoni) secara idempoten.
     */
    public function run(): void
    {
        $this->call([
            CatalogSeeder::class,
            ScheduleSeeder::class,
        ]);

        $customers = $this->seedCustomers();

        $studioService = Service::query()
            ->where('type', ServiceType::Studio->value)
            ->firstOrFail();

        $onDemandService = Service::query()
            ->where('type', ServiceType::OnDemand->value)
            ->firstOrFail();

        $this->seedGalleries($studioService, $onDemandService);
        $this->seedReservations($customers, $studioService, $onDemandService);
    }

    /**
     * Buat tiga akun pelanggan contoh berdomain .test secara idempoten.
     *
     * @return array<string, User>
     */
    private function seedCustomers(): array
    {
        $definitions = [
            'nadia@kokoroom.test' => [
                'name' => 'Nadia Pratama',
                'phone' => '081234567801',
                'password' => 'password123',
            ],
            'dimas@kokoroom.test' => [
                'name' => 'Dimas Kusuma',
                'phone' => '081234567802',
                'password' => 'password123',
            ],
            'rani@kokoroom.test' => [
                'name' => 'Rani Wijaya',
                'phone' => '081234567803',
                'password' => 'password123',
            ],
        ];

        $customers = [];

        foreach ($definitions as $email => $data) {
            $user = User::query()->firstOrNew(['email' => $email]);

            if (! $user->exists) {
                $user->name = $data['name'];
                $user->phone = $data['phone'];
                $user->password = $data['password'];
                $user->role = UserRole::Customer;
                $user->save();
            }

            $customers[$email] = $user;
        }

        return $customers;
    }

    /**
     * Buat dua album galeri contoh (Studio dan On-Demand) beserta beberapa foto.
     */
    private function seedGalleries(Service $studioService, Service $onDemandService): void
    {
        $heroPrimary = config('assets.slots.hero_primary.src') ?? '/images/demo/studio-1.jpg';
        $heroSecondary = config('assets.slots.hero_secondary.src') ?? '/images/demo/studio-2.jpg';
        $serviceStudio = config('assets.slots.service_studio.src') ?? '/images/demo/studio-3.jpg';
        $galleryFallback = config('assets.slots.gallery_fallback.src') ?? '/images/demo/studio-4.jpg';
        $serviceOnDemand = config('assets.slots.service_on_demand.src') ?? '/images/demo/ondemand-1.jpg';
        $packageFallback = config('assets.slots.package_fallback.src') ?? '/images/demo/ondemand-2.jpg';

        $studioGallery = Gallery::query()->firstOrCreate(
            [
                'service_id' => $studioService->id,
                'title' => 'Momen Hangat di Studio '.Setting::brandName(),
            ],
            [
                'description' => 'Cuplikan sesi swafoto mandiri dengan pencahayaan lembut dan beragam properti.',
                'cover_image' => $serviceStudio,
            ]
        );

        $studioImages = [
            ['image_path' => $heroPrimary, 'caption' => 'Setup ruang studio minimalis dengan dua softbox'],
            ['image_path' => $heroSecondary, 'caption' => 'Sesi akrab bersama sahabat dengan remote shutter'],
            ['image_path' => $galleryFallback, 'caption' => 'Nuansa hangat di sudut backdrop krem'],
        ];

        foreach ($studioImages as $image) {
            GalleryImage::query()->firstOrCreate(
                [
                    'gallery_id' => $studioGallery->id,
                    'image_path' => $image['image_path'],
                ],
                [
                    'caption' => $image['caption'],
                ]
            );
        }

        $onDemandGallery = Gallery::query()->firstOrCreate(
            [
                'service_id' => $onDemandService->id,
                'title' => 'Cerita Keluarga di Ruang Tamu',
            ],
            [
                'description' => 'Dokumentasi pemasangan perlengkapan self photo On-Demand langsung di rumah pelanggan.',
                'cover_image' => $serviceOnDemand,
            ]
        );

        $onDemandImages = [
            ['image_path' => $serviceOnDemand, 'caption' => 'Potret keluarga santai di ruang tamu rumah'],
            ['image_path' => $packageFallback, 'caption' => 'Hasil cetak foto instan dari sesi On-Demand'],
        ];

        foreach ($onDemandImages as $image) {
            GalleryImage::query()->firstOrCreate(
                [
                    'gallery_id' => $onDemandGallery->id,
                    'image_path' => $image['image_path'],
                ],
                [
                    'caption' => $image['caption'],
                ]
            );
        }
    }

    /**
     * Buat empat contoh reservasi dengan ragam status, lokasi, pembayaran, dan testimoni secara idempoten.
     *
     * @param  array<string, User>  $customers
     */
    private function seedReservations(array $customers, Service $studioService, Service $onDemandService): void
    {
        $admin = User::query()
            ->where('role', UserRole::Admin->value)
            ->first();

        $soloBasic = Package::query()
            ->where('service_id', $studioService->id)
            ->where('name', 'Solo Basic')
            ->firstOrFail();

        $duoFrame = Package::query()
            ->where('service_id', $studioService->id)
            ->where('name', 'Duo Frame')
            ->firstOrFail();

        $homeMini = Package::query()
            ->where('service_id', $onDemandService->id)
            ->where('name', 'Home Mini')
            ->firstOrFail();

        $homeParty = Package::query()
            ->where('service_id', $onDemandService->id)
            ->where('name', 'Home Party')
            ->firstOrFail();

        // 1. BK-900001: Studio, Pending, Payment Pending (slot ditahan: is_available = false).
        if (! Reservation::query()->where('code', 'BK-900001')->exists()) {
            $schedule = $this->pickAvailableSchedule($studioService, 1, '09:00:00');
            $totalPrice = $soloBasic->price;

            $reservation = Reservation::query()->create([
                'code' => 'BK-900001',
                'user_id' => $customers['nadia@kokoroom.test']->id,
                'package_id' => $soloBasic->id,
                'schedule_id' => $schedule->id,
                'total_price' => $totalPrice,
                'status' => ReservationStatus::Pending,
                'customer_note' => 'Ingin mencoba backdrop warna krem polos.',
            ]);

            Payment::query()->firstOrCreate(
                ['reservation_id' => $reservation->id],
                [
                    'method' => PaymentMethod::Qris,
                    'amount' => $totalPrice,
                    'proof_file' => null,
                    'status' => PaymentStatus::Pending,
                ]
            );

            $schedule->update(['is_available' => false]);
        }

        // 2. BK-900002: On-Demand (zona_1, transport_fee 20000), Confirmed, Payment Paid.
        if (! Reservation::query()->where('code', 'BK-900002')->exists()) {
            $schedule = $this->pickAvailableSchedule($onDemandService, 1, '09:00:00');
            $transportFee = (int) config('transport.zones.zona_1.fee', 20000);
            $totalPrice = $homeMini->price + $transportFee;
            $paidAt = now()->subHours(4);
            $verifiedAt = now()->subHours(3);

            $reservation = Reservation::query()->create([
                'code' => 'BK-900002',
                'user_id' => $customers['dimas@kokoroom.test']->id,
                'package_id' => $homeMini->id,
                'schedule_id' => $schedule->id,
                'total_price' => $totalPrice,
                'status' => ReservationStatus::Confirmed,
                'customer_note' => 'Mohon bawa tambahan properti kacamata retro.',
            ]);

            ReservationLocation::query()->firstOrCreate(
                ['reservation_id' => $reservation->id],
                [
                    'address' => 'Jl. Cempaka Putih No. 14, Kelurahan Melati',
                    'district' => 'zona_1',
                    'setup_note' => 'Ruang tamu lantai 1 dekat jendela besar.',
                    'transport_fee' => $transportFee,
                ]
            );

            Payment::query()->firstOrCreate(
                ['reservation_id' => $reservation->id],
                [
                    'method' => PaymentMethod::Transfer,
                    'amount' => $totalPrice,
                    'proof_file' => null,
                    'status' => PaymentStatus::Paid,
                    'paid_at' => $paidAt,
                    'verified_by' => $admin?->id,
                    'verified_at' => $verifiedAt,
                ]
            );

            $schedule->update(['is_available' => false]);
        }

        // 3. BK-900003: Studio, Completed, Payment Paid, disertai Testimonial is_published = true.
        if (! Reservation::query()->where('code', 'BK-900003')->exists()) {
            $schedule = $this->pickAvailableSchedule($studioService, 1, '12:00:00');
            $totalPrice = $duoFrame->price;
            $paidAt = now()->subDays(2);
            $verifiedAt = now()->subDays(2)->addHour();

            $reservation = Reservation::query()->create([
                'code' => 'BK-900003',
                'user_id' => $customers['rani@kokoroom.test']->id,
                'package_id' => $duoFrame->id,
                'schedule_id' => $schedule->id,
                'total_price' => $totalPrice,
                'status' => ReservationStatus::Completed,
                'customer_note' => 'Sesi perayaan ulang tahun berdua.',
            ]);

            Payment::query()->firstOrCreate(
                ['reservation_id' => $reservation->id],
                [
                    'method' => PaymentMethod::Qris,
                    'amount' => $totalPrice,
                    'proof_file' => null,
                    'status' => PaymentStatus::Paid,
                    'paid_at' => $paidAt,
                    'verified_by' => $admin?->id,
                    'verified_at' => $verifiedAt,
                ]
            );

            Testimonial::query()->firstOrCreate(
                ['reservation_id' => $reservation->id],
                [
                    'user_id' => $customers['rani@kokoroom.test']->id,
                    'rating' => 5,
                    'comment' => 'Studionya privat, pencahayaan lembut, dan hasil cetak 4R langsung jadi dengan warna yang hangat.',
                    'is_published' => true,
                ]
            );

            $schedule->update(['is_available' => false]);
        }

        // 4. BK-900004: On-Demand (zona_2, transport_fee 35000), Cancelled, Payment Rejected, slot tetap tersedia.
        if (! Reservation::query()->where('code', 'BK-900004')->exists()) {
            $schedule = $this->pickAvailableSchedule($onDemandService, 2, '13:00:00');
            $transportFee = (int) config('transport.zones.zona_2.fee', 35000);
            $totalPrice = $homeParty->price + $transportFee;

            $reservation = Reservation::query()->create([
                'code' => 'BK-900004',
                'user_id' => $customers['nadia@kokoroom.test']->id,
                'package_id' => $homeParty->id,
                'schedule_id' => $schedule->id,
                'total_price' => $totalPrice,
                'status' => ReservationStatus::Cancelled,
                'customer_note' => 'Acara kumpul keluarga akhir pekan.',
            ]);

            ReservationLocation::query()->firstOrCreate(
                ['reservation_id' => $reservation->id],
                [
                    'address' => 'Perumahan Bukit Asri Blok C2 No. 8',
                    'district' => 'zona_2',
                    'setup_note' => 'Area teras belakang yang teduh.',
                    'transport_fee' => $transportFee,
                ]
            );

            Payment::query()->firstOrCreate(
                ['reservation_id' => $reservation->id],
                [
                    'method' => PaymentMethod::Transfer,
                    'amount' => $totalPrice,
                    'proof_file' => null,
                    'status' => PaymentStatus::Rejected,
                    'paid_at' => null,
                    'verified_by' => $admin?->id,
                    'verified_at' => now()->subDay(),
                    'rejection_reason' => 'Nominal transfer belum sesuai dengan total tagihan paket dan tarif transport.',
                ]
            );

            $schedule->update(['is_available' => true]);
        }
    }

    /**
     * Ambil slot jadwal yang belum memiliki reservasi aktif dengan preferensi hari dan jam tertentu.
     */
    private function pickAvailableSchedule(Service $service, int $daysAhead, string $startTime): Schedule
    {
        $preferred = Schedule::query()
            ->where('service_id', $service->id)
            ->whereDate('date', today()->addDays($daysAhead)->toDateString())
            ->where('start_time', $startTime)
            ->whereDoesntHave('activeReservation')
            ->first();

        if ($preferred !== null) {
            return $preferred;
        }

        return Schedule::query()
            ->where('service_id', $service->id)
            ->where('is_available', true)
            ->whereDoesntHave('activeReservation')
            ->orderBy('date')
            ->orderBy('start_time')
            ->firstOrFail();
    }
}
