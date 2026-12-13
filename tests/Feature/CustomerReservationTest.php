<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Enums\ServiceType;
use App\Enums\UserRole;
use App\Models\Facility;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Testimonial;
use App\Models\User;
use App\Services\ReservationService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerReservationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('selfphotostudio_test', DB::connection()->getDatabaseName());
        Storage::fake('local');
    }

    public function test_tamu_mengakses_rute_reservasi_diarahkan_ke_halaman_masuk(): void
    {
        $this->get('/reservasi')->assertRedirect(route('login'));
        $this->get('/reservasi/buat')->assertRedirect(route('login'));
        $this->get('/reservasi/slot')->assertRedirect(route('login'));
    }

    public function test_pelanggan_dapat_mengakses_halaman_buat_reservasi_dan_riwayat_reservasi(): void
    {
        $this->travelTo(Carbon::parse('2026-12-14 10:00:00', 'Asia/Jakarta'));

        $customer = User::factory()->create();
        $studioService = $this->createService(ServiceType::Studio, 'Studio Privat Bingkai');
        $onDemandService = $this->createService(ServiceType::OnDemand, 'Home Studio On-Demand');

        $facility = Facility::create(['name' => 'Remote Shutter Wireless']);
        $studioPackage = $this->createPackage($studioService, 'Solo Basic', 65000);
        $studioPackage->facilities()->attach($facility->id);

        $onDemandPackage = $this->createPackage($onDemandService, 'Home Family', 250000);

        $this->createSchedule($studioService, '2026-12-14', '14:00:00', '15:30:00');

        $createResponse = $this->actingAs($customer)->get('/reservasi/buat');

        $createResponse->assertOk();
        $createResponse->assertViewIs('reservations.create');
        $createResponse->assertSee($studioPackage->name);
        $createResponse->assertSee($onDemandPackage->name);
        $createResponse->assertSee('14:00 - 15:30');
        $createResponse->assertSee('Remote Shutter Wireless');

        $indexResponse = $this->actingAs($customer)->get('/reservasi');

        $indexResponse->assertOk();
        $indexResponse->assertViewIs('reservations.index');
        $indexResponse->assertSee('Belum ada riwayat reservasi');
    }

    public function test_endpoint_slot_hanya_mengembalikan_slot_tersedia_di_masa_depan_dan_belum_memiliki_reservasi_aktif(): void
    {
        $this->travelTo(Carbon::parse('2026-12-14 12:00:00', 'Asia/Jakarta'));

        $customer = User::factory()->create();
        $studioService = $this->createService(ServiceType::Studio, 'Studio Privat Bingkai');
        $otherService = $this->createService(ServiceType::OnDemand, 'Home Studio On-Demand');
        $studioPackage = $this->createPackage($studioService, 'Solo Basic', 65000);

        // Tanggal lampau: tidak boleh dikembalikan meskipun is_available = true.
        $this->createSchedule($studioService, '2026-12-13', '15:00:00', '16:30:00', true);

        // Hari ini: jam lampau & jam tepat sekarang tidak boleh dikembalikan.
        $this->createSchedule($studioService, '2026-12-14', '09:00:00', '10:30:00', true);
        $this->createSchedule($studioService, '2026-12-14', '12:00:00', '13:30:00', true);

        // Hari ini: jam mendatang tetapi is_available = false.
        $this->createSchedule($studioService, '2026-12-14', '13:00:00', '14:30:00', false);

        // Hari ini: jam mendatang, is_available = true, tetapi sudah memiliki activeReservation.
        $bookedSlot = $this->createSchedule($studioService, '2026-12-14', '14:00:00', '15:30:00', true);
        Reservation::create([
            'code' => 'BK-900001',
            'user_id' => $customer->id,
            'package_id' => $studioPackage->id,
            'schedule_id' => $bookedSlot->id,
            'total_price' => $studioPackage->price,
            'status' => ReservationStatus::Pending,
        ]);

        // Hari ini: jam mendatang, is_available = true, hanya memiliki reservasi dibatalkan (bukan activeReservation).
        $releasedSlot = $this->createSchedule($studioService, '2026-12-14', '15:00:00', '16:30:00', true);
        Reservation::create([
            'code' => 'BK-900002',
            'user_id' => $customer->id,
            'package_id' => $studioPackage->id,
            'schedule_id' => $releasedSlot->id,
            'total_price' => $studioPackage->price,
            'status' => ReservationStatus::Cancelled,
        ]);

        // Hari ini: jam mendatang, is_available = true, tanpa reservasi.
        $availableTodaySlot = $this->createSchedule($studioService, '2026-12-14', '16:00:00', '17:30:00', true);

        // Hari ini: layanan berbeda, tidak boleh muncul untuk studioService.
        $this->createSchedule($otherService, '2026-12-14', '17:00:00', '19:00:00', true);

        // Besok: satu tersedia dan satu ditutup.
        $tomorrowAvailableSlot = $this->createSchedule($studioService, '2026-12-15', '09:00:00', '10:30:00', true);
        $this->createSchedule($studioService, '2026-12-15', '11:00:00', '12:30:00', false);

        $pastDateResponse = $this->actingAs($customer)->getJson(route('reservations.slots', [
            'service_id' => $studioService->id,
            'date' => '2026-12-13',
        ]));

        $pastDateResponse->assertOk();
        $pastDateResponse->assertExactJson(['slots' => []]);

        $todayResponse = $this->actingAs($customer)->getJson(route('reservations.slots', [
            'service_id' => $studioService->id,
            'date' => '2026-12-14',
        ]));

        $todayResponse->assertOk();
        $todayResponse->assertJsonCount(2, 'slots');
        $this->assertSame(
            [$releasedSlot->id, $availableTodaySlot->id],
            collect($todayResponse->json('slots'))->pluck('id')->all(),
        );

        $tomorrowResponse = $this->actingAs($customer)->getJson(route('reservations.slots', [
            'service_id' => $studioService->id,
            'date' => '2026-12-15',
        ]));

        $tomorrowResponse->assertOk();
        $tomorrowResponse->assertJsonCount(1, 'slots');
        $this->assertSame(
            [$tomorrowAvailableSlot->id],
            collect($tomorrowResponse->json('slots'))->pluck('id')->all(),
        );
    }

    public function test_reservasi_studio_berhasil_disimpan_dengan_bukti_jpg_tanpa_lokasi(): void
    {
        $this->travelTo(Carbon::parse('2026-12-14 10:00:00', 'Asia/Jakarta'));

        $customer = User::factory()->create();
        $studioService = $this->createService(ServiceType::Studio, 'Studio Privat Bingkai');
        $package = $this->createPackage($studioService, 'Paket Studio Favorit', 85000);
        $schedule = $this->createSchedule($studioService, '2026-12-15', '10:00:00', '11:30:00', true);

        $proofFile = UploadedFile::fake()->image('bukti.jpg');

        $response = $this->actingAs($customer)->post(route('reservations.store'), [
            'package_id' => $package->id,
            'schedule_id' => $schedule->id,
            'payment_method' => PaymentMethod::Transfer->value,
            'proof_file' => $proofFile,
            'customer_note' => 'Tolong siapkan backdrop warna krem.',
        ]);

        $response->assertRedirect(route('reservations.index'));
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success');

        $reservation = Reservation::query()->with(['location', 'payments'])->firstOrFail();

        $this->assertMatchesRegularExpression('/^BK-\d{6}$/', $reservation->code);
        $this->assertSame($customer->id, $reservation->user_id);
        $this->assertSame($package->id, $reservation->package_id);
        $this->assertSame($schedule->id, $reservation->schedule_id);
        $this->assertSame($schedule->id, $reservation->active_schedule_id);
        $this->assertSame(85000, $reservation->total_price);
        $this->assertSame(ReservationStatus::Pending, $reservation->status);
        $this->assertSame('Tolong siapkan backdrop warna krem.', $reservation->customer_note);

        $this->assertNull($reservation->location);
        $this->assertDatabaseCount('reservation_locations', 0);

        $this->assertCount(1, $reservation->payments);
        $payment = $reservation->payments->first();
        $this->assertSame(PaymentMethod::Transfer, $payment->method);
        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $this->assertSame($reservation->total_price, $payment->amount);
        $this->assertNotNull($payment->proof_file);

        Storage::disk('local')->assertExists($payment->proof_file);
        $this->assertFalse($schedule->fresh()->is_available);

        $historyResponse = $this->actingAs($customer)->get(route('reservations.index'));
        $historyResponse->assertOk();
        $historyResponse->assertSee($reservation->code);
    }

    public function test_reservasi_on_demand_tunai_tanpa_bukti_menghitung_tarif_server_dan_mengabaikan_manipulasi_input(): void
    {
        $this->travelTo(Carbon::parse('2026-12-14 10:00:00', 'Asia/Jakarta'));

        $customer = User::factory()->create();
        $onDemandService = $this->createService(ServiceType::OnDemand, 'Home Studio On-Demand');
        $package = $this->createPackage($onDemandService, 'Paket Keluarga Ruang Tamu', 250000);
        $schedule = $this->createSchedule($onDemandService, '2026-12-15', '13:00:00', '15:00:00', true);

        $expectedTransportFee = (int) config('transport.zones.zona_2.fee');
        $this->assertSame(35000, $expectedTransportFee);
        $expectedTotalPrice = $package->price + $expectedTransportFee;

        $response = $this->actingAs($customer)->post(route('reservations.store'), [
            'package_id' => $package->id,
            'schedule_id' => $schedule->id,
            'payment_method' => PaymentMethod::Cash->value,
            'address' => 'Jl. Dipatiukur No. 42, Kecamatan Coblong, Kota Bandung',
            'district' => 'zona_2',
            'setup_note' => 'Ruang keluarga lantai 1, tersedia colokan listrik.',
            'transport_fee' => 0,
            'total_price' => 1000,
        ]);

        $response->assertRedirect(route('reservations.index'));
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success');

        $reservation = Reservation::query()->with(['location', 'payments'])->firstOrFail();

        $this->assertStringStartsWith('BK-', $reservation->code);
        $this->assertSame(ReservationStatus::Pending, $reservation->status);
        $this->assertSame($expectedTotalPrice, $reservation->total_price);

        $this->assertNotNull($reservation->location);
        $this->assertSame('zona_2', $reservation->location->district);
        $this->assertSame(35000, $reservation->location->transport_fee);
        $this->assertSame('Jl. Dipatiukur No. 42, Kecamatan Coblong, Kota Bandung', $reservation->location->address);
        $this->assertSame('Ruang keluarga lantai 1, tersedia colokan listrik.', $reservation->location->setup_note);

        $this->assertCount(1, $reservation->payments);
        $payment = $reservation->payments->first();
        $this->assertSame(PaymentMethod::Cash, $payment->method);
        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $this->assertSame($reservation->total_price, $payment->amount);
        $this->assertNull($payment->proof_file);

        $this->assertFalse($schedule->fresh()->is_available);
    }

    public function test_validasi_menolak_ketidaksesuaian_layanan_paket_dan_slot_jadwal(): void
    {
        $this->travelTo(Carbon::parse('2026-12-14 10:00:00', 'Asia/Jakarta'));

        $customer = User::factory()->create();
        $studioService = $this->createService(ServiceType::Studio, 'Studio Privat Bingkai');
        $onDemandService = $this->createService(ServiceType::OnDemand, 'Home Studio On-Demand');

        $studioPackage = $this->createPackage($studioService, 'Solo Basic', 65000);
        $onDemandSchedule = $this->createSchedule($onDemandService, '2026-12-15', '10:00:00', '12:00:00', true);

        $response = $this->actingAs($customer)
            ->from(route('reservations.create'))
            ->post(route('reservations.store'), [
                'package_id' => $studioPackage->id,
                'schedule_id' => $onDemandSchedule->id,
                'payment_method' => PaymentMethod::Cash->value,
            ]);

        $response->assertRedirect(route('reservations.create'));
        $response->assertSessionHasErrors('schedule_id');
        $this->assertDatabaseCount('reservations', 0);
        $this->assertTrue($onDemandSchedule->fresh()->is_available);
    }

    public function test_validasi_menolak_paket_nonaktif_dan_layanan_nonaktif(): void
    {
        $this->travelTo(Carbon::parse('2026-12-14 10:00:00', 'Asia/Jakarta'));

        $customer = User::factory()->create();
        $activeService = $this->createService(ServiceType::Studio, 'Studio Aktif', true);
        $inactiveService = $this->createService(ServiceType::Studio, 'Studio Nonaktif', false);

        $inactivePackage = $this->createPackage($activeService, 'Paket Arsip', 65000, false);
        $activeServiceSchedule = $this->createSchedule($activeService, '2026-12-15', '10:00:00', '11:30:00', true);

        $packageResponse = $this->actingAs($customer)
            ->from(route('reservations.create'))
            ->post(route('reservations.store'), [
                'package_id' => $inactivePackage->id,
                'schedule_id' => $activeServiceSchedule->id,
                'payment_method' => PaymentMethod::Cash->value,
            ]);

        $packageResponse->assertRedirect(route('reservations.create'));
        $packageResponse->assertSessionHasErrors('package_id');

        $packageUnderInactiveService = $this->createPackage($inactiveService, 'Paket Layanan Mati', 75000, true);
        $inactiveServiceSchedule = $this->createSchedule($inactiveService, '2026-12-15', '13:00:00', '14:30:00', true);

        $serviceResponse = $this->actingAs($customer)
            ->from(route('reservations.create'))
            ->post(route('reservations.store'), [
                'package_id' => $packageUnderInactiveService->id,
                'schedule_id' => $inactiveServiceSchedule->id,
                'payment_method' => PaymentMethod::Cash->value,
            ]);

        $serviceResponse->assertRedirect(route('reservations.create'));
        $serviceResponse->assertSessionHasErrors('package_id');
        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_validasi_menolak_slot_tanggal_lampau_dan_jam_lewat_hari_ini(): void
    {
        $this->travelTo(Carbon::parse('2026-12-14 12:00:00', 'Asia/Jakarta'));

        $customer = User::factory()->create();
        $studioService = $this->createService(ServiceType::Studio, 'Studio Privat Bingkai');
        $package = $this->createPackage($studioService, 'Solo Basic', 65000);

        $pastDateSchedule = $this->createSchedule($studioService, '2026-12-13', '15:00:00', '16:30:00', true);
        $pastTimeTodaySchedule = $this->createSchedule($studioService, '2026-12-14', '09:00:00', '10:30:00', true);

        $pastDateResponse = $this->actingAs($customer)
            ->from(route('reservations.create'))
            ->post(route('reservations.store'), [
                'package_id' => $package->id,
                'schedule_id' => $pastDateSchedule->id,
                'payment_method' => PaymentMethod::Cash->value,
            ]);

        $pastDateResponse->assertRedirect(route('reservations.create'));
        $pastDateResponse->assertSessionHasErrors('schedule_id');

        $pastTimeResponse = $this->actingAs($customer)
            ->from(route('reservations.create'))
            ->post(route('reservations.store'), [
                'package_id' => $package->id,
                'schedule_id' => $pastTimeTodaySchedule->id,
                'payment_method' => PaymentMethod::Cash->value,
            ]);

        $pastTimeResponse->assertRedirect(route('reservations.create'));
        $pastTimeResponse->assertSessionHasErrors('schedule_id');
        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_validasi_menolak_bukti_kosong_saat_transfer_atau_qris_serta_berkas_tidak_valid(): void
    {
        $this->travelTo(Carbon::parse('2026-12-14 10:00:00', 'Asia/Jakarta'));

        $customer = User::factory()->create();
        $studioService = $this->createService(ServiceType::Studio, 'Studio Privat Bingkai');
        $package = $this->createPackage($studioService, 'Solo Basic', 65000);
        $schedule = $this->createSchedule($studioService, '2026-12-15', '10:00:00', '11:30:00', true);

        // Transfer tanpa bukti.
        $transferResponse = $this->actingAs($customer)
            ->from(route('reservations.create'))
            ->post(route('reservations.store'), [
                'package_id' => $package->id,
                'schedule_id' => $schedule->id,
                'payment_method' => PaymentMethod::Transfer->value,
            ]);

        $transferResponse->assertRedirect(route('reservations.create'));
        $transferResponse->assertSessionHasErrors('proof_file');

        // QRIS tanpa bukti.
        $qrisResponse = $this->actingAs($customer)
            ->from(route('reservations.create'))
            ->post(route('reservations.store'), [
                'package_id' => $package->id,
                'schedule_id' => $schedule->id,
                'payment_method' => PaymentMethod::Qris->value,
            ]);

        $qrisResponse->assertRedirect(route('reservations.create'));
        $qrisResponse->assertSessionHasErrors('proof_file');

        // File non-gambar (.pdf).
        $pdfResponse = $this->actingAs($customer)
            ->from(route('reservations.create'))
            ->post(route('reservations.store'), [
                'package_id' => $package->id,
                'schedule_id' => $schedule->id,
                'payment_method' => PaymentMethod::Transfer->value,
                'proof_file' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
            ]);

        $pdfResponse->assertRedirect(route('reservations.create'));
        $pdfResponse->assertSessionHasErrors('proof_file');

        // File gambar berukuran > 2 MB (2500 KB).
        $oversizedResponse = $this->actingAs($customer)
            ->from(route('reservations.create'))
            ->post(route('reservations.store'), [
                'package_id' => $package->id,
                'schedule_id' => $schedule->id,
                'payment_method' => PaymentMethod::Qris->value,
                'proof_file' => UploadedFile::fake()->image('bukti-besar.jpg')->size(2500),
            ]);

        $oversizedResponse->assertRedirect(route('reservations.create'));
        $oversizedResponse->assertSessionHasErrors('proof_file');

        $this->assertDatabaseCount('reservations', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('payment-proofs'));
    }

    public function test_double_booking_pada_slot_yang_sama_ditolak_baik_saat_validasi_request_maupun_di_service_dengan_pesan_ramah(): void
    {
        $this->travelTo(Carbon::parse('2026-12-14 10:00:00', 'Asia/Jakarta'));

        $firstCustomer = User::factory()->create();
        $secondCustomer = User::factory()->create();
        $studioService = $this->createService(ServiceType::Studio, 'Studio Privat Bingkai');
        $package = $this->createPackage($studioService, 'Solo Basic', 65000);
        $schedule = $this->createSchedule($studioService, '2026-12-15', '10:00:00', '11:30:00', true);

        // Pelanggan pertama berhasil memesan slot.
        $this->actingAs($firstCustomer)->post(route('reservations.store'), [
            'package_id' => $package->id,
            'schedule_id' => $schedule->id,
            'payment_method' => PaymentMethod::Cash->value,
        ])->assertRedirect(route('reservations.index'));

        $this->assertDatabaseCount('reservations', 1);

        // Pelanggan kedua mencoba memesan slot yang sama lewat HTTP POST /reservasi.
        $httpDoubleBooking = $this->actingAs($secondCustomer)
            ->from(route('reservations.create'))
            ->post(route('reservations.store'), [
                'package_id' => $package->id,
                'schedule_id' => $schedule->id,
                'payment_method' => PaymentMethod::Transfer->value,
                'proof_file' => UploadedFile::fake()->image('bukti-kedua.jpg'),
            ]);

        $httpDoubleBooking->assertRedirect(route('reservations.create'));
        $httpDoubleBooking->assertSessionHasErrors('schedule_id');
        $this->assertDatabaseCount('reservations', 1);
        $this->assertSame([], Storage::disk('local')->allFiles('payment-proofs'));

        // Simulasi kondisi slot masih bertanda is_available = true tetapi Reservation aktif sudah ada pada slot.
        $schedule->update(['is_available' => true]);

        $forcedHttpDoubleBooking = $this->actingAs($secondCustomer)
            ->from(route('reservations.create'))
            ->post(route('reservations.store'), [
                'package_id' => $package->id,
                'schedule_id' => $schedule->id,
                'payment_method' => PaymentMethod::Cash->value,
            ]);

        $forcedHttpDoubleBooking->assertRedirect(route('reservations.create'));
        $forcedHttpDoubleBooking->assertSessionHasErrors('schedule_id');
        $this->assertDatabaseCount('reservations', 1);

        // Pada lapisan service (race condition yang lolos validasi awal), DomainException melempar pesan ramah dan menghapus bukti sementara.
        $reservationService = app(ReservationService::class);

        try {
            $reservationService->createReservation(
                $secondCustomer,
                [
                    'package_id' => $package->id,
                    'schedule_id' => $schedule->id,
                    'payment_method' => PaymentMethod::Transfer->value,
                ],
                UploadedFile::fake()->image('bukti-race.jpg'),
            );

            $this->fail('Seharusnya melempar DomainException ketika slot sudah memiliki reservasi aktif.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('Slot baru saja dipesan orang lain', $e->getMessage());
        }

        $this->assertDatabaseCount('reservations', 1);
        $this->assertSame([], Storage::disk('local')->allFiles('payment-proofs'));
    }

    public function test_unggah_bukti_bayar_ulang_saat_ditolak_membuat_pembayaran_baru_pending_dan_pengguna_lain_ditolak_403(): void
    {
        $this->travelTo(Carbon::parse('2026-12-14 10:00:00', 'Asia/Jakarta'));

        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $studioService = $this->createService(ServiceType::Studio, 'Studio Privat Bingkai');
        $package = $this->createPackage($studioService, 'Solo Basic', 65000);
        $schedule = $this->createSchedule($studioService, '2026-12-15', '10:00:00', '11:30:00', false);

        $reservation = Reservation::create([
            'code' => 'BK-200001',
            'user_id' => $owner->id,
            'package_id' => $package->id,
            'schedule_id' => $schedule->id,
            'total_price' => 65000,
            'status' => ReservationStatus::Pending,
        ]);

        $rejectedPayment = Payment::create([
            'reservation_id' => $reservation->id,
            'method' => PaymentMethod::Transfer,
            'amount' => 65000,
            'proof_file' => 'payment-proofs/lama-ditolak.jpg',
            'status' => PaymentStatus::Rejected,
        ]);

        // Pengguna lain tidak boleh mengunggah bukti pembayaran milik orang lain.
        $forbiddenResponse = $this->actingAs($otherUser)->post(
            route('reservations.payment-proof.store', $reservation),
            [
                'payment_method' => PaymentMethod::Qris->value,
                'proof_file' => UploadedFile::fake()->image('hack.jpg'),
            ],
        );

        $forbiddenResponse->assertForbidden();
        $this->assertDatabaseCount('payments', 1);

        // Pemilik mengunggah ulang bukti pembayaran.
        $ownerResponse = $this->actingAs($owner)
            ->from(route('reservations.index'))
            ->post(route('reservations.payment-proof.store', $reservation), [
                'payment_method' => PaymentMethod::Qris->value,
                'proof_file' => UploadedFile::fake()->image('bukti-baru.png'),
            ]);

        $ownerResponse->assertRedirect(route('reservations.index'));
        $ownerResponse->assertSessionHasNoErrors();
        $ownerResponse->assertSessionHas('success');

        $payments = $reservation->payments()->orderBy('id')->get();
        $this->assertCount(2, $payments);

        $this->assertSame($rejectedPayment->id, $payments[0]->id);
        $this->assertSame(PaymentStatus::Rejected, $payments[0]->status);

        $newPayment = $payments[1];
        $this->assertSame(PaymentMethod::Qris, $newPayment->method);
        $this->assertSame(PaymentStatus::Pending, $newPayment->status);
        $this->assertSame($reservation->total_price, $newPayment->amount);
        $this->assertNotNull($newPayment->proof_file);
        Storage::disk('local')->assertExists($newPayment->proof_file);
    }

    public function test_akses_bukti_pembayaran_diizinkan_untuk_pemilik_dan_admin_serta_ditolak_403_untuk_pengguna_lain(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $admin = User::factory()->create();
        $admin->role = UserRole::Admin;
        $admin->save();

        $studioService = $this->createService(ServiceType::Studio, 'Studio Privat Bingkai');
        $package = $this->createPackage($studioService, 'Solo Basic', 65000);
        $schedule = $this->createSchedule($studioService, '2026-12-15', '10:00:00', '11:30:00', false);

        $reservation = Reservation::create([
            'code' => 'BK-300001',
            'user_id' => $owner->id,
            'package_id' => $package->id,
            'schedule_id' => $schedule->id,
            'total_price' => 65000,
            'status' => ReservationStatus::Pending,
        ]);

        $storedPath = UploadedFile::fake()->image('bukti-privat.jpg')->store('payment-proofs', 'local');

        $payment = Payment::create([
            'reservation_id' => $reservation->id,
            'method' => PaymentMethod::Transfer,
            'amount' => 65000,
            'proof_file' => $storedPath,
            'status' => PaymentStatus::Pending,
        ]);

        $url = route('reservations.payment-proof.show', [$reservation, $payment]);

        $this->actingAs($owner)->get($url)->assertOk();
        $this->actingAs($admin)->get($url)->assertOk();
        $this->actingAs($otherUser)->get($url)->assertForbidden();
    }

    public function test_ulasan_hanya_bisa_dikirim_pemilik_untuk_reservasi_selesai_dan_tidak_bisa_dikirim_dua_kali(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $studioService = $this->createService(ServiceType::Studio, 'Studio Privat Bingkai');
        $package = $this->createPackage($studioService, 'Solo Basic', 65000);

        $pendingSchedule = $this->createSchedule($studioService, '2026-12-15', '10:00:00', '11:30:00', false);
        $completedSchedule = $this->createSchedule($studioService, '2026-12-16', '10:00:00', '11:30:00', false);

        $pendingReservation = Reservation::create([
            'code' => 'BK-400001',
            'user_id' => $owner->id,
            'package_id' => $package->id,
            'schedule_id' => $pendingSchedule->id,
            'total_price' => 65000,
            'status' => ReservationStatus::Pending,
        ]);

        $completedReservation = Reservation::create([
            'code' => 'BK-400002',
            'user_id' => $owner->id,
            'package_id' => $package->id,
            'schedule_id' => $completedSchedule->id,
            'total_price' => 65000,
            'status' => ReservationStatus::Completed,
        ]);

        // Pengguna lain mendapat 403.
        $this->actingAs($otherUser)->post(
            route('reservations.testimonial.store', $completedReservation),
            ['rating' => 5, 'comment' => 'Mencoba mengulas reservasi orang lain.'],
        )->assertForbidden();

        $this->assertDatabaseCount('testimonials', 0);

        // Status belum selesai (masih menunggu) ditolak.
        $pendingResponse = $this->actingAs($owner)
            ->from(route('reservations.index'))
            ->post(route('reservations.testimonial.store', $pendingReservation), [
                'rating' => 5,
                'comment' => 'Sesi belum dilaksanakan.',
            ]);

        $pendingResponse->assertRedirect(route('reservations.index'));
        $pendingResponse->assertSessionHas('error');
        $this->assertDatabaseCount('testimonials', 0);

        // Pemilik mengirim ulasan pertama untuk reservasi selesai.
        $firstReviewResponse = $this->actingAs($owner)
            ->from(route('reservations.index'))
            ->post(route('reservations.testimonial.store', $completedReservation), [
                'rating' => 5,
                'comment' => 'Studionya bersih, remote shutter responsif, hasil foto memuaskan.',
            ]);

        $firstReviewResponse->assertRedirect(route('reservations.index'));
        $firstReviewResponse->assertSessionHasNoErrors();
        $firstReviewResponse->assertSessionHas('success');

        $testimonial = Testimonial::query()->firstOrFail();
        $this->assertSame($owner->id, $testimonial->user_id);
        $this->assertSame($completedReservation->id, $testimonial->reservation_id);
        $this->assertSame(5, $testimonial->rating);
        $this->assertSame('Studionya bersih, remote shutter responsif, hasil foto memuaskan.', $testimonial->comment);
        $this->assertFalse($testimonial->is_published);

        // Pemilik mencoba mengirim ulasan kedua kali pada reservasi yang sama.
        $secondReviewResponse = $this->actingAs($owner)
            ->from(route('reservations.index'))
            ->post(route('reservations.testimonial.store', $completedReservation), [
                'rating' => 4,
                'comment' => 'Ulasan kedua seharusnya ditolak.',
            ]);

        $secondReviewResponse->assertRedirect(route('reservations.index'));
        $secondReviewResponse->assertSessionHas('error');
        $this->assertDatabaseCount('testimonials', 1);
        $this->assertSame(5, $testimonial->fresh()->rating);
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
}
