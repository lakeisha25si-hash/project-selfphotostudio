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
use App\Models\ReservationLocation;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Testimonial;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Database\Seeders\ScheduleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use Tests\TestCase;

class FinalizationAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('selfphotostudio_test', DB::connection()->getDatabaseName());
    }

    public function test_demo_seeder_idempoten_membuat_data_contoh_berdomain_test_dan_tidak_dipanggil_database_seeder(): void
    {
        $databaseSeederPath = (new ReflectionClass(DatabaseSeeder::class))->getFileName();
        $this->assertIsString($databaseSeederPath);
        $this->assertStringNotContainsString('DemoSeeder', (string) file_get_contents($databaseSeederPath));

        // Pastikan DatabaseSeeder bawaan tidak memanggil DemoSeeder secara default.
        $this->seed(DatabaseSeeder::class);
        $this->assertSame(0, User::query()->where('role', UserRole::Customer->value)->count());
        $this->assertSame(0, Gallery::query()->count());
        $this->assertSame(0, Reservation::query()->count());
        $this->assertSame(0, Testimonial::query()->count());

        // Jalankan DemoSeeder pertama kali.
        $this->seed(DemoSeeder::class);

        $customerEmails = User::query()
            ->where('role', UserRole::Customer->value)
            ->orderBy('email')
            ->pluck('email');

        $this->assertCount(3, $customerEmails);
        $this->assertEqualsCanonicalizing(
            ['dimas@kokoroom.test', 'nadia@kokoroom.test', 'rani@kokoroom.test'],
            $customerEmails->all()
        );

        foreach ($customerEmails as $email) {
            $this->assertTrue(str_ends_with($email, '.test'), "Email pelanggan {$email} harus berakhiran .test.");
        }

        $expectedCounts = [
            'customers' => 3,
            'services' => 2,
            'packages' => 5,
            'facilities' => 9,
            'schedules' => Schedule::query()->count(),
            'galleries' => 2,
            'gallery_images' => GalleryImage::query()->count(),
            'reservations' => 4,
            'locations' => 2,
            'payments' => 4,
            'testimonials' => 1,
        ];

        $this->assertGreaterThan(0, $expectedCounts['schedules']);
        $this->assertGreaterThan(0, $expectedCounts['gallery_images']);

        // Verifikasi kelengkapan status reservasi, pembayaran, total harga, dan ketersediaan slot.
        $pending = Reservation::query()->with(['package', 'schedule', 'payments'])->where('code', 'BK-900001')->firstOrFail();
        $this->assertSame(ReservationStatus::Pending, $pending->status);
        $this->assertSame($pending->package->price, $pending->total_price);
        $this->assertSame(PaymentStatus::Pending, $pending->payments->firstOrFail()->status);
        $this->assertFalse($pending->schedule->is_available);

        $confirmed = Reservation::query()->with(['package', 'schedule', 'location', 'payments'])->where('code', 'BK-900002')->firstOrFail();
        $this->assertSame(ReservationStatus::Confirmed, $confirmed->status);
        $this->assertSame('zona_1', $confirmed->location->district);
        $this->assertSame(20000, $confirmed->location->transport_fee);
        $this->assertSame($confirmed->package->price + 20000, $confirmed->total_price);
        $confirmedPayment = $confirmed->payments->firstOrFail();
        $this->assertSame(PaymentStatus::Paid, $confirmedPayment->status);
        $this->assertNotNull($confirmedPayment->paid_at);
        $this->assertNotNull($confirmedPayment->verified_at);
        $this->assertFalse($confirmed->schedule->is_available);

        $completed = Reservation::query()->with(['package', 'schedule', 'payments', 'testimonial'])->where('code', 'BK-900003')->firstOrFail();
        $this->assertSame(ReservationStatus::Completed, $completed->status);
        $this->assertSame($completed->package->price, $completed->total_price);
        $this->assertSame(PaymentStatus::Paid, $completed->payments->firstOrFail()->status);
        $this->assertTrue($completed->testimonial->is_published);
        $this->assertFalse($completed->schedule->is_available);

        $cancelled = Reservation::query()->with(['package', 'schedule', 'location', 'payments'])->where('code', 'BK-900004')->firstOrFail();
        $this->assertSame(ReservationStatus::Cancelled, $cancelled->status);
        $this->assertSame('zona_2', $cancelled->location->district);
        $this->assertSame(35000, $cancelled->location->transport_fee);
        $this->assertSame($cancelled->package->price + 35000, $cancelled->total_price);
        $cancelledPayment = $cancelled->payments->firstOrFail();
        $this->assertSame(PaymentStatus::Rejected, $cancelledPayment->status);
        $this->assertNotEmpty($cancelledPayment->rejection_reason);
        $this->assertNull($cancelled->active_schedule_id);
        $this->assertTrue($cancelled->schedule->is_available);

        // Jalankan DemoSeeder kedua kalinya dan pastikan tidak ada duplikasi apa pun.
        $this->seed(DemoSeeder::class);

        $this->assertSame($expectedCounts['customers'], User::query()->where('role', UserRole::Customer->value)->count());
        $this->assertSame($expectedCounts['services'], Service::query()->count());
        $this->assertSame($expectedCounts['packages'], Package::query()->count());
        $this->assertSame($expectedCounts['facilities'], Facility::query()->count());
        $this->assertSame($expectedCounts['schedules'], Schedule::query()->count());
        $this->assertSame($expectedCounts['galleries'], Gallery::query()->count());
        $this->assertSame($expectedCounts['gallery_images'], GalleryImage::query()->count());
        $this->assertSame($expectedCounts['reservations'], Reservation::query()->count());
        $this->assertSame($expectedCounts['locations'], ReservationLocation::query()->count());
        $this->assertSame($expectedCounts['payments'], Payment::query()->count());
        $this->assertSame($expectedCounts['testimonials'], Testimonial::query()->count());
    }

    public function test_siklus_end_to_end_pelanggan_dan_admin_dari_daftar_hingga_laporan_dan_beranda(): void
    {
        Storage::fake('local');
        $this->travelTo(Carbon::parse('2026-12-14 09:00:00', 'Asia/Jakarta'));

        $this->seed([
            CatalogSeeder::class,
            ScheduleSeeder::class,
        ]);

        $admin = User::factory()->create([
            'name' => 'Admin Studio',
            'email' => 'admin@bingkai.test',
        ]);
        $admin->role = UserRole::Admin;
        $admin->save();

        $studioService = Service::query()
            ->where('type', ServiceType::Studio->value)
            ->firstOrFail();

        $studioPackage = Package::query()
            ->where('service_id', $studioService->id)
            ->where('name', 'Solo Basic')
            ->firstOrFail();

        $targetDate = today()->addDay()->toDateString();
        $targetSlot = Schedule::query()
            ->where('service_id', $studioService->id)
            ->whereDate('date', $targetDate)
            ->where('is_available', true)
            ->orderBy('start_time')
            ->firstOrFail();

        // 1. Pelanggan 1 mendaftar melalui /daftar.
        $registerResponse = $this->post(route('register.store'), [
            'name' => 'Pelanggan Pertama',
            'email' => 'pelanggan1@bingkai.test',
            'phone' => '081234567811',
            'password' => 'password123',
        ]);

        $registerResponse->assertRedirect(route('home'));
        $pelanggan1 = User::query()->where('email', 'pelanggan1@bingkai.test')->firstOrFail();
        $this->assertSame(UserRole::Customer, $pelanggan1->role);
        $this->assertAuthenticatedAs($pelanggan1);

        // 2. Pelanggan 1 memesan sesi Studio pada slot target.
        $proof1 = UploadedFile::fake()->image('bukti-pelanggan-1.jpg');
        $booking1Response = $this->actingAs($pelanggan1)->post(route('reservations.store'), [
            'package_id' => $studioPackage->id,
            'schedule_id' => $targetSlot->id,
            'payment_method' => PaymentMethod::Transfer->value,
            'proof_file' => $proof1,
            'customer_note' => 'Mohon siapkan properti kacamata.',
        ]);

        $booking1Response->assertRedirect(route('reservations.index'));
        $booking1Response->assertSessionHas('success');

        $reservation1 = Reservation::query()
            ->where('user_id', $pelanggan1->id)
            ->firstOrFail();

        $this->assertSame(ReservationStatus::Pending, $reservation1->status);
        $this->assertFalse($targetSlot->fresh()->is_available);

        // 3. Pelanggan 2 gagal memesan slot yang sama.
        $pelanggan2 = User::factory()->create([
            'name' => 'Pelanggan Kedua',
            'email' => 'pelanggan2@bingkai.test',
            'phone' => '081234567822',
        ]);

        $failedBookingResponse = $this->actingAs($pelanggan2)
            ->from(route('reservations.create'))
            ->post(route('reservations.store'), [
                'package_id' => $studioPackage->id,
                'schedule_id' => $targetSlot->id,
                'payment_method' => PaymentMethod::Transfer->value,
                'proof_file' => UploadedFile::fake()->image('bukti-gagal.jpg'),
            ]);

        $failedBookingResponse->assertRedirect(route('reservations.create'));
        $failedBookingResponse->assertSessionHasErrors('schedule_id');
        $this->assertSame(1, Reservation::query()->where('schedule_id', $targetSlot->id)->count());

        // 4. Admin menolak/membatalkan reservasi pelanggan 1 -> slot terbuka kembali.
        $cancelResponse = $this->actingAs($admin)
            ->patch(route('admin.reservations.cancel', $reservation1));

        $cancelResponse->assertRedirect();
        $cancelResponse->assertSessionHas('success');

        $reservation1->refresh();
        $this->assertSame(ReservationStatus::Cancelled, $reservation1->status);
        $this->assertNull($reservation1->active_schedule_id);
        $this->assertTrue($targetSlot->fresh()->is_available);

        // 5. Pelanggan 2 berhasil memesan slot yang baru dibuka kembali dengan bukti JPG.
        $proof2 = UploadedFile::fake()->image('bukti-pelanggan-2.jpg');
        $booking2Response = $this->actingAs($pelanggan2)->post(route('reservations.store'), [
            'package_id' => $studioPackage->id,
            'schedule_id' => $targetSlot->id,
            'payment_method' => PaymentMethod::Transfer->value,
            'proof_file' => $proof2,
            'customer_note' => 'Sesi sore bersama teman.',
        ]);

        $booking2Response->assertRedirect(route('reservations.index'));
        $booking2Response->assertSessionHas('success');

        $reservation2 = Reservation::query()
            ->where('user_id', $pelanggan2->id)
            ->firstOrFail();

        $this->assertSame($targetSlot->id, $reservation2->schedule_id);
        $this->assertSame($studioPackage->price, $reservation2->total_price);
        $this->assertFalse($targetSlot->fresh()->is_available);

        $payment2 = $reservation2->payments()->latest('id')->firstOrFail();
        $this->assertNotNull($payment2->proof_file);
        $this->assertTrue(Storage::disk('local')->exists($payment2->proof_file));

        // 6. Admin mengonfirmasi reservasi dan memverifikasi pembayaran lunas.
        $this->actingAs($admin)
            ->patch(route('admin.reservations.confirm', $reservation2))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(ReservationStatus::Confirmed, $reservation2->fresh()->status);

        $this->actingAs($admin)
            ->patch(route('admin.payments.verify', $payment2), [
                'status' => PaymentStatus::Paid->value,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $payment2->refresh();
        $this->assertSame(PaymentStatus::Paid, $payment2->status);
        $this->assertNotNull($payment2->paid_at);
        $this->assertSame($admin->id, $payment2->verified_by);

        // 7. Admin menandai reservasi selesai.
        $this->actingAs($admin)
            ->patch(route('admin.reservations.complete', $reservation2))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(ReservationStatus::Completed, $reservation2->fresh()->status);

        // 8. Pelanggan 2 mengirim ulasan.
        $reviewText = 'Pelayanan ramah, studio bersih, dan hasil foto langsung memuaskan!';
        $this->actingAs($pelanggan2)
            ->post(route('reservations.testimonial.store', $reservation2), [
                'rating' => 5,
                'comment' => $reviewText,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $testimonial = $reservation2->testimonial()->firstOrFail();
        $this->assertFalse($testimonial->is_published);

        // Sebelum dipublikasikan admin, ulasan belum muncul di beranda.
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee($reviewText);

        // 9. Admin mempublikasikan ulasan.
        $this->actingAs($admin)
            ->patch(route('admin.testimonials.toggle', $testimonial))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue($testimonial->fresh()->is_published);

        // 10. Verifikasi ulasan tampil di beranda, serta transaksi tercatat di dashboard dan laporan bulanan.
        $this->get(route('home'))
            ->assertOk()
            ->assertSee($reviewText)
            ->assertSee('Pelanggan Kedua');

        $formattedRevenue = 'Rp '.number_format($studioPackage->price, 0, ',', '.');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('monthlyReservationsCount', 2)
            ->assertViewHas('monthlyRevenue', $studioPackage->price)
            ->assertSee($formattedRevenue);

        $this->actingAs($admin)
            ->get(route('admin.reports.index', ['month' => now()->format('Y-m')]))
            ->assertOk()
            ->assertViewHas('totalReservations', 1)
            ->assertViewHas('totalRevenue', $studioPackage->price)
            ->assertViewHas('paidSessionsCount', 1)
            ->assertSee($reservation2->code)
            ->assertSee('Pelanggan Kedua')
            ->assertSee($formattedRevenue);
    }

    public function test_audit_keamanan_template_blade_memastikan_csrf_pada_semua_form_post_dan_bebas_xss(): void
    {
        $viewsRoot = resource_path('views');
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($viewsRoot));

        $scannedFiles = 0;
        $postFormsCount = 0;

        foreach ($iterator as $file) {
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $scannedFiles++;
            $path = $file->getPathname();
            $relativePath = str_replace(base_path().DIRECTORY_SEPARATOR, '', $path);
            $contents = file_get_contents($path);
            $this->assertIsString($contents);

            // Pastikan tidak ada output mentah tanpa escaping ({!! !!}) di template Blade.
            $this->assertStringNotContainsString(
                '{!!',
                $contents,
                "Ditemukan ekspresi Blade unescaped '{!!' pada {$relativePath}."
            );

            // Pastikan setiap form bermetode POST memiliki direktif @csrf di dalamnya.
            if (preg_match_all('/<form\b([^>]*)>(.*?)<\/form>/is', $contents, $matches, PREG_SET_ORDER)) {
                foreach ($matches as $match) {
                    $attributes = $match[1];
                    $body = $match[2];

                    if (preg_match('/\bmethod\s*=\s*[\'"]post[\'"]/i', $attributes) === 1) {
                        $postFormsCount++;
                        $this->assertSame(
                            1,
                            preg_match('/@csrf\b/', $body),
                            "Form POST tanpa @csrf ditemukan pada {$relativePath}."
                        );
                    }
                }
            }
        }

        $this->assertGreaterThan(0, $scannedFiles);
        $this->assertGreaterThan(0, $postFormsCount);
    }
}
