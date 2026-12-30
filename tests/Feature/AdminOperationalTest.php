<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Enums\ServiceType;
use App\Enums\UserRole;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminOperationalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('selfphotostudio_test', DB::connection()->getDatabaseName());
    }

    public function test_pelanggan_non_admin_menerima_403_pada_seluruh_rute_admin_operasional(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 10:00:00', 'Asia/Jakarta'));

        $customer = User::factory()->create();
        $owner = User::factory()->create();
        $service = $this->createService(ServiceType::Studio, 'Studio Privat Bingkai');
        $package = $this->createPackage($service, 'Solo Basic', 65000);

        $bookedSchedule = $this->createSchedule($service, '2026-12-16', '09:00:00', '10:30:00', false);
        $emptySchedule = $this->createSchedule($service, '2026-12-16', '11:00:00', '12:30:00', true);

        $reservation = $this->createReservation($owner, $package, $bookedSchedule, 'BK-100001', ReservationStatus::Pending);
        $payment = $this->createPayment($reservation, PaymentStatus::Pending, 65000);

        $this->actingAs($customer)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.reservations.index'))->assertForbidden();
        $this->actingAs($customer)->patch(route('admin.reservations.confirm', $reservation))->assertForbidden();
        $this->actingAs($customer)->patch(route('admin.reservations.cancel', $reservation))->assertForbidden();
        $this->actingAs($customer)->patch(route('admin.reservations.complete', $reservation))->assertForbidden();
        $this->actingAs($customer)->patch(route('admin.payments.verify', $payment), [
            'status' => PaymentStatus::Paid->value,
        ])->assertForbidden();

        $this->actingAs($customer)->get(route('admin.schedules.index'))->assertForbidden();
        $this->actingAs($customer)->post(route('admin.schedules.store'), [
            'service_id' => $service->id,
            'date' => '2026-12-17',
            'start_time' => '09:00',
            'end_time' => '10:30',
        ])->assertForbidden();
        $this->actingAs($customer)->patch(route('admin.schedules.toggle', $emptySchedule))->assertForbidden();
        $this->actingAs($customer)->delete(route('admin.schedules.destroy', $emptySchedule))->assertForbidden();

        $this->assertSame(ReservationStatus::Pending, $reservation->fresh()->status);
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertTrue($emptySchedule->fresh()->is_available);
        $this->assertDatabaseCount('schedules', 2);
    }

    public function test_dashboard_admin_menampilkan_empat_metrik_akurat_grafik_svg_mingguan_dan_daftar_menunggu_konfirmasi(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 10:00:00', 'Asia/Jakarta'));

        $admin = $this->createAdmin();
        $customerA = User::factory()->create(['name' => 'Rani Wijaya']);
        $customerB = User::factory()->create(['name' => 'Dimas Kusuma']);

        $studioService = $this->createService(ServiceType::Studio, 'Studio Privat Bingkai');
        $activePackageOne = $this->createPackage($studioService, 'Solo Basic', 65000, true);
        $activePackageTwo = $this->createPackage($studioService, 'Duo Studio', 120000, true);
        $this->createPackage($studioService, 'Paket Nonaktif', 90000, false);

        // 1. Reservasi bulan ini (minggu berjalan) menunggu konfirmasi + pembayaran pending (tidak masuk pendapatan).
        $schedulePendingNow = $this->createSchedule($studioService, '2026-12-16', '09:00:00', '10:30:00', false);
        $resPendingNow = $this->createReservation(
            $customerA,
            $activePackageOne,
            $schedulePendingNow,
            'BK-200001',
            ReservationStatus::Pending,
            Carbon::parse('2026-12-15 09:00:00', 'Asia/Jakarta'),
        );
        $this->createPayment($resPendingNow, PaymentStatus::Pending, 65000);

        // 2. Reservasi bulan ini (minggu berjalan) dikonfirmasi + 1 pembayaran ditolak (diabaikan) & 1 lunas (dihitung).
        $scheduleConfirmed = $this->createSchedule($studioService, '2026-12-16', '11:00:00', '12:30:00', false);
        $resConfirmed = $this->createReservation(
            $customerB,
            $activePackageTwo,
            $scheduleConfirmed,
            'BK-200002',
            ReservationStatus::Confirmed,
            Carbon::parse('2026-12-14 14:00:00', 'Asia/Jakarta'),
        );
        $this->createPayment($resConfirmed, PaymentStatus::Rejected, 60000, null, [
            'rejection_reason' => 'Bukti buram',
        ]);
        $this->createPayment(
            $resConfirmed,
            PaymentStatus::Paid,
            120000,
            Carbon::parse('2026-12-14 15:00:00', 'Asia/Jakarta'),
        );

        // 3. Reservasi bulan ini (1 minggu lalu) selesai + pembayaran lunas di bulan berjalan (dihitung).
        $scheduleCompleted = $this->createSchedule($studioService, '2026-12-17', '09:00:00', '10:30:00', false);
        $resCompleted = $this->createReservation(
            $customerA,
            $activePackageOne,
            $scheduleCompleted,
            'BK-200003',
            ReservationStatus::Completed,
            Carbon::parse('2026-12-08 11:00:00', 'Asia/Jakarta'),
        );
        $this->createPayment(
            $resCompleted,
            PaymentStatus::Paid,
            85000,
            Carbon::parse('2026-12-08 12:00:00', 'Asia/Jakarta'),
        );

        // 4. Reservasi bulan ini dibatalkan dengan pembayaran lunas di bulan berjalan (tidak boleh masuk pendapatan).
        $scheduleCancelled = $this->createSchedule($studioService, '2026-12-17', '11:00:00', '12:30:00', true);
        $resCancelled = $this->createReservation(
            $customerB,
            $activePackageTwo,
            $scheduleCancelled,
            'BK-200004',
            ReservationStatus::Cancelled,
            Carbon::parse('2026-12-15 08:00:00', 'Asia/Jakarta'),
        );
        $this->createPayment(
            $resCancelled,
            PaymentStatus::Paid,
            150000,
            Carbon::parse('2026-12-15 08:30:00', 'Asia/Jakarta'),
        );

        // 5. Reservasi bulan ini (2 minggu lalu) menunggu konfirmasi tanpa pembayaran.
        $schedulePendingOlder = $this->createSchedule($studioService, '2026-12-18', '09:00:00', '10:30:00', false);
        $resPendingOlder = $this->createReservation(
            $customerB,
            $activePackageOne,
            $schedulePendingOlder,
            'BK-200005',
            ReservationStatus::Pending,
            Carbon::parse('2026-12-02 10:00:00', 'Asia/Jakarta'),
        );

        // 6. Reservasi bulan lalu (November, 4 minggu lalu) selesai + pembayaran lunas bulan lalu (tidak masuk metrik bulan ini).
        $scheduleLastMonth = $this->createSchedule($studioService, '2026-11-21', '09:00:00', '10:30:00', false);
        $resLastMonth = $this->createReservation(
            $customerA,
            $activePackageOne,
            $scheduleLastMonth,
            'BK-200000',
            ReservationStatus::Completed,
            Carbon::parse('2026-11-20 13:00:00', 'Asia/Jakarta'),
        );
        $this->createPayment(
            $resLastMonth,
            PaymentStatus::Paid,
            90000,
            Carbon::parse('2026-11-20 14:00:00', 'Asia/Jakarta'),
        );

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertViewIs('admin.dashboard');

        $this->assertSame(5, $response->viewData('monthlyReservationsCount'));
        $this->assertSame(205000, $response->viewData('monthlyRevenue'));
        $this->assertSame(2, $response->viewData('pendingReservationsCount'));
        $this->assertSame(2, $response->viewData('activePackagesCount'));

        $weeklyStats = $response->viewData('weeklyStats');
        $this->assertCount(6, $weeklyStats);
        $this->assertSame([0, 1, 0, 1, 1, 3], array_column($weeklyStats, 'count'));

        $pendingCollection = $response->viewData('pendingReservations');
        $this->assertSame(
            [$resPendingOlder->id, $resPendingNow->id],
            $pendingCollection->pluck('id')->all(),
        );

        $response->assertSee('Reservasi bulan ini');
        $response->assertSee('Pendapatan bulan ini');
        $response->assertSee('Rp 205.000');
        $response->assertSee('Menunggu konfirmasi');
        $response->assertSee('Paket aktif');

        $response->assertSee('<svg', false);
        $response->assertSee('<rect', false);
        $response->assertSee('Reservasi per minggu (6 minggu terakhir)');

        $response->assertSee($resPendingNow->code);
        $response->assertSee($resPendingOlder->code);
        $response->assertSee(route('admin.reservations.confirm', $resPendingNow));
        $response->assertDontSee($resConfirmed->code);
        $response->assertDontSee($resCompleted->code);
        $response->assertDontSee($resCancelled->code);
        $response->assertDontSee($resLastMonth->code);
    }

    public function test_kelola_reservasi_mendukung_pencarian_kode_dan_nama_filter_status_dan_filter_layanan(): void
    {
        $admin = $this->createAdmin();
        $nadia = User::factory()->create(['name' => 'Nadia Putri', 'email' => 'nadia@example.com']);
        $bima = User::factory()->create(['name' => 'Bima Pratama', 'email' => 'bima@example.com']);
        $citra = User::factory()->create(['name' => 'Citra Dewi', 'email' => 'citra@example.com']);

        $studioService = $this->createService(ServiceType::Studio, 'Studio Privat Bingkai');
        $onDemandService = $this->createService(ServiceType::OnDemand, 'Home Studio On-Demand');

        $studioPackage = $this->createPackage($studioService, 'Solo Basic', 65000);
        $onDemandPackage = $this->createPackage($onDemandService, 'Home Family', 250000);

        $s1 = $this->createSchedule($studioService, '2026-12-16', '09:00:00', '10:30:00', false);
        $s2 = $this->createSchedule($studioService, '2026-12-16', '11:00:00', '12:30:00', false);
        $s3 = $this->createSchedule($onDemandService, '2026-12-16', '09:00:00', '11:00:00', false);
        $s4 = $this->createSchedule($onDemandService, '2026-12-16', '13:00:00', '15:00:00', true);

        $r1 = $this->createReservation($nadia, $studioPackage, $s1, 'BK-500001', ReservationStatus::Pending);
        $r2 = $this->createReservation($bima, $studioPackage, $s2, 'BK-500002', ReservationStatus::Confirmed);
        $r3 = $this->createReservation($citra, $onDemandPackage, $s3, 'BK-500003', ReservationStatus::Confirmed);
        $r4 = $this->createReservation($nadia, $onDemandPackage, $s4, 'BK-500004', ReservationStatus::Cancelled);

        // Pencarian berdasarkan kode reservasi.
        $byCode = $this->actingAs($admin)->get(route('admin.reservations.index', ['q' => 'BK-500002']));
        $byCode->assertOk();
        $byCode->assertSee($r2->code);
        $byCode->assertSee('Bima Pratama');
        $byCode->assertDontSee($r1->code);
        $byCode->assertDontSee($r3->code);
        $byCode->assertDontSee($r4->code);

        // Pencarian berdasarkan nama pelanggan.
        $byName = $this->actingAs($admin)->get(route('admin.reservations.index', ['q' => 'Nadia']));
        $byName->assertOk();
        $byName->assertSee($r1->code);
        $byName->assertSee($r4->code);
        $byName->assertDontSee($r2->code);
        $byName->assertDontSee($r3->code);

        // Filter berdasarkan status.
        $byStatus = $this->actingAs($admin)->get(route('admin.reservations.index', [
            'status' => ReservationStatus::Confirmed->value,
        ]));
        $byStatus->assertOk();
        $byStatus->assertSee($r2->code);
        $byStatus->assertSee($r3->code);
        $byStatus->assertDontSee($r1->code);
        $byStatus->assertDontSee($r4->code);

        // Filter berdasarkan layanan.
        $byService = $this->actingAs($admin)->get(route('admin.reservations.index', [
            'service' => $onDemandService->id,
        ]));
        $byService->assertOk();
        $byService->assertSee($r3->code);
        $byService->assertSee($r4->code);
        $byService->assertDontSee($r1->code);
        $byService->assertDontSee($r2->code);

        // Kombinasi pencarian + filter status + filter layanan.
        $combined = $this->actingAs($admin)->get(route('admin.reservations.index', [
            'q' => 'Nadia',
            'status' => ReservationStatus::Pending->value,
            'service' => $studioService->id,
        ]));
        $combined->assertOk();
        $combined->assertSee($r1->code);
        $combined->assertDontSee($r2->code);
        $combined->assertDontSee($r3->code);
        $combined->assertDontSee($r4->code);

        // Filter tanpa hasil menampilkan empty state yang sesuai.
        $empty = $this->actingAs($admin)->get(route('admin.reservations.index', ['q' => 'TidakDitemukan']));
        $empty->assertOk();
        $empty->assertSee('Tidak ada reservasi yang cocok');
    }

    public function test_kelola_reservasi_mendukung_pagination_lebih_dari_sepuluh_data(): void
    {
        $admin = $this->createAdmin();
        $customer = User::factory()->create();
        $service = $this->createService(ServiceType::Studio, 'Studio Privat Bingkai');
        $package = $this->createPackage($service, 'Solo Basic', 65000);

        for ($i = 1; $i <= 12; $i++) {
            $schedule = $this->createSchedule(
                $service,
                sprintf('2026-12-%02d', 15 + $i),
                '09:00:00',
                '10:30:00',
                false,
            );

            $this->createReservation(
                $customer,
                $package,
                $schedule,
                sprintf('BK-7000%02d', $i),
                ReservationStatus::Pending,
            );
        }

        $pageOne = $this->actingAs($admin)->get(route('admin.reservations.index'));

        $pageOne->assertOk();

        /** @var LengthAwarePaginator $pageOneReservations */
        $pageOneReservations = $pageOne->viewData('reservations');
        $this->assertInstanceOf(LengthAwarePaginator::class, $pageOneReservations);
        $this->assertSame(12, $pageOneReservations->total());
        $this->assertSame(10, $pageOneReservations->perPage());
        $this->assertSame(10, $pageOneReservations->count());
        $this->assertSame(1, $pageOneReservations->currentPage());

        $pageOne->assertSee('BK-700012');
        $pageOne->assertSee('BK-700003');
        $pageOne->assertDontSee('BK-700002');
        $pageOne->assertDontSee('BK-700001');
        $pageOne->assertSee('page=2');

        $pageTwo = $this->actingAs($admin)->get(route('admin.reservations.index', ['page' => 2]));

        $pageTwo->assertOk();

        /** @var LengthAwarePaginator $pageTwoReservations */
        $pageTwoReservations = $pageTwo->viewData('reservations');
        $this->assertSame(2, $pageTwoReservations->count());
        $this->assertSame(2, $pageTwoReservations->currentPage());

        $pageTwo->assertSee('BK-700002');
        $pageTwo->assertSee('BK-700001');
        $pageTwo->assertDontSee('BK-700012');
        $pageTwo->assertDontSee('BK-700003');
    }

    public function test_aksi_konfirmasi_dan_selesai_hanya_berhasil_pada_transisi_status_yang_valid(): void
    {
        $admin = $this->createAdmin();
        $customer = User::factory()->create();
        $service = $this->createService(ServiceType::Studio, 'Studio Privat Bingkai');
        $package = $this->createPackage($service, 'Solo Basic', 65000);

        $s1 = $this->createSchedule($service, '2026-12-16', '09:00:00', '10:30:00', false);
        $s2 = $this->createSchedule($service, '2026-12-16', '11:00:00', '12:30:00', true);

        $reservation = $this->createReservation($customer, $package, $s1, 'BK-800001', ReservationStatus::Pending);
        $cancelledReservation = $this->createReservation($customer, $package, $s2, 'BK-800002', ReservationStatus::Cancelled);

        // Tidak boleh menandai selesai langsung dari status menunggu.
        $this->actingAs($admin)
            ->from(route('admin.reservations.index'))
            ->patch(route('admin.reservations.complete', $reservation))
            ->assertRedirect(route('admin.reservations.index'))
            ->assertSessionHas('error');
        $this->assertSame(ReservationStatus::Pending, $reservation->fresh()->status);

        // Konfirmasi dari menunggu -> dikonfirmasi berhasil.
        $this->actingAs($admin)
            ->from(route('admin.reservations.index'))
            ->patch(route('admin.reservations.confirm', $reservation))
            ->assertRedirect(route('admin.reservations.index'))
            ->assertSessionHas('success');
        $this->assertSame(ReservationStatus::Confirmed, $reservation->fresh()->status);
        $this->assertSame($s1->id, $reservation->fresh()->active_schedule_id);

        // Konfirmasi ulang saat sudah dikonfirmasi ditolak.
        $this->actingAs($admin)
            ->from(route('admin.reservations.index'))
            ->patch(route('admin.reservations.confirm', $reservation))
            ->assertRedirect(route('admin.reservations.index'))
            ->assertSessionHas('error');

        // Selesai dari dikonfirmasi -> selesai berhasil.
        $this->actingAs($admin)
            ->from(route('admin.reservations.index'))
            ->patch(route('admin.reservations.complete', $reservation))
            ->assertRedirect(route('admin.reservations.index'))
            ->assertSessionHas('success');
        $this->assertSame(ReservationStatus::Completed, $reservation->fresh()->status);

        // Konfirmasi dan selesai pada status selesai/dibatalkan ditolak.
        $this->actingAs($admin)
            ->from(route('admin.reservations.index'))
            ->patch(route('admin.reservations.confirm', $reservation))
            ->assertSessionHas('error');
        $this->actingAs($admin)
            ->from(route('admin.reservations.index'))
            ->patch(route('admin.reservations.complete', $reservation))
            ->assertSessionHas('error');
        $this->actingAs($admin)
            ->from(route('admin.reservations.index'))
            ->patch(route('admin.reservations.confirm', $cancelledReservation))
            ->assertSessionHas('error');
        $this->actingAs($admin)
            ->from(route('admin.reservations.index'))
            ->patch(route('admin.reservations.complete', $cancelledReservation))
            ->assertSessionHas('error');

        $this->assertSame(ReservationStatus::Completed, $reservation->fresh()->status);
        $this->assertSame(ReservationStatus::Cancelled, $cancelledReservation->fresh()->status);
    }

    public function test_aksi_tolak_atau_batalkan_membuka_kembali_slot_dan_mengizinkan_pemesanan_ulang_oleh_pelanggan_lain(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 10:00:00', 'Asia/Jakarta'));

        $admin = $this->createAdmin();
        $firstCustomer = User::factory()->create();
        $secondCustomer = User::factory()->create();

        $service = $this->createService(ServiceType::Studio, 'Studio Privat Bingkai');
        $package = $this->createPackage($service, 'Solo Basic', 65000);

        $pendingSchedule = $this->createSchedule($service, '2026-12-16', '09:00:00', '10:30:00', true);
        $confirmedSchedule = $this->createSchedule($service, '2026-12-16', '11:00:00', '12:30:00', false);
        $completedSchedule = $this->createSchedule($service, '2026-12-16', '13:00:00', '14:30:00', false);

        // Pelanggan pertama memesan slot pertama lewat endpoint reservasi.
        $this->actingAs($firstCustomer)->post(route('reservations.store'), [
            'package_id' => $package->id,
            'schedule_id' => $pendingSchedule->id,
            'payment_method' => PaymentMethod::Transfer->value,
        ])->assertRedirect(route('reservations.index'));

        $pendingReservation = Reservation::query()->where('schedule_id', $pendingSchedule->id)->firstOrFail();
        $this->assertSame(ReservationStatus::Pending, $pendingReservation->status);
        $this->assertSame($pendingSchedule->id, $pendingReservation->active_schedule_id);
        $this->assertFalse($pendingSchedule->fresh()->is_available);

        // Admin menolak/membatalkan reservasi berstatus menunggu.
        $this->actingAs($admin)
            ->from(route('admin.reservations.index'))
            ->patch(route('admin.reservations.cancel', $pendingReservation))
            ->assertRedirect(route('admin.reservations.index'))
            ->assertSessionHas('success');

        $this->assertSame(ReservationStatus::Cancelled, $pendingReservation->fresh()->status);
        $this->assertNull($pendingReservation->fresh()->active_schedule_id);
        $this->assertTrue($pendingSchedule->fresh()->is_available);

        // Pelanggan lain melihat slot tersebut kembali tersedia dan berhasil memesannya ulang.
        $slotsResponse = $this->actingAs($secondCustomer)->getJson(route('reservations.slots', [
            'service_id' => $service->id,
            'date' => '2026-12-16',
        ]));
        $slotsResponse->assertOk();
        $this->assertContains($pendingSchedule->id, collect($slotsResponse->json('slots'))->pluck('id')->all());

        $this->actingAs($secondCustomer)->post(route('reservations.store'), [
            'package_id' => $package->id,
            'schedule_id' => $pendingSchedule->id,
            'payment_method' => PaymentMethod::Transfer->value,
        ])->assertRedirect(route('reservations.index'));

        $rebooked = Reservation::query()
            ->where('schedule_id', $pendingSchedule->id)
            ->where('user_id', $secondCustomer->id)
            ->firstOrFail();
        $this->assertSame(ReservationStatus::Pending, $rebooked->status);
        $this->assertSame($pendingSchedule->id, $rebooked->active_schedule_id);
        $this->assertFalse($pendingSchedule->fresh()->is_available);

        // Admin membatalkan reservasi berstatus dikonfirmasi.
        $confirmedReservation = $this->createReservation($firstCustomer, $package, $confirmedSchedule, 'BK-810002', ReservationStatus::Confirmed);
        $this->assertSame($confirmedSchedule->id, $confirmedReservation->fresh()->active_schedule_id);

        $this->actingAs($admin)
            ->from(route('admin.reservations.index'))
            ->patch(route('admin.reservations.cancel', $confirmedReservation))
            ->assertRedirect(route('admin.reservations.index'))
            ->assertSessionHas('success');

        $this->assertSame(ReservationStatus::Cancelled, $confirmedReservation->fresh()->status);
        $this->assertNull($confirmedReservation->fresh()->active_schedule_id);
        $this->assertTrue($confirmedSchedule->fresh()->is_available);

        $this->actingAs($secondCustomer)->post(route('reservations.store'), [
            'package_id' => $package->id,
            'schedule_id' => $confirmedSchedule->id,
            'payment_method' => PaymentMethod::Transfer->value,
        ])->assertRedirect(route('reservations.index'));
        $this->assertFalse($confirmedSchedule->fresh()->is_available);

        // Reservasi berstatus selesai atau sudah dibatalkan tidak dapat dibatalkan lagi.
        $completedReservation = $this->createReservation($firstCustomer, $package, $completedSchedule, 'BK-810003', ReservationStatus::Completed);

        $this->actingAs($admin)
            ->from(route('admin.reservations.index'))
            ->patch(route('admin.reservations.cancel', $completedReservation))
            ->assertSessionHas('error');
        $this->assertSame(ReservationStatus::Completed, $completedReservation->fresh()->status);
        $this->assertFalse($completedSchedule->fresh()->is_available);

        $this->actingAs($admin)
            ->from(route('admin.reservations.index'))
            ->patch(route('admin.reservations.cancel', $confirmedReservation))
            ->assertSessionHas('error');
    }

    public function test_verifikasi_pembayaran_lunas_dan_ditolak_mengisi_audit_tanpa_mengubah_status_reservasi(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 14:30:00', 'Asia/Jakarta'));

        $admin = $this->createAdmin();
        $customer = User::factory()->create();
        $service = $this->createService(ServiceType::Studio, 'Studio Privat Bingkai');
        $package = $this->createPackage($service, 'Solo Basic', 65000);

        $s1 = $this->createSchedule($service, '2026-12-16', '09:00:00', '10:30:00', false);
        $s2 = $this->createSchedule($service, '2026-12-16', '11:00:00', '12:30:00', false);

        $pendingReservation = $this->createReservation($customer, $package, $s1, 'BK-820001', ReservationStatus::Pending);
        $paymentToApprove = $this->createPayment($pendingReservation, PaymentStatus::Pending, 65000, null, [
            'rejection_reason' => 'Catatan penolakan lama',
        ]);

        $confirmedReservation = $this->createReservation($customer, $package, $s2, 'BK-820002', ReservationStatus::Confirmed);
        $paymentToReject = $this->createPayment(
            $confirmedReservation,
            PaymentStatus::Pending,
            65000,
            Carbon::parse('2026-12-15 10:00:00', 'Asia/Jakarta'),
        );

        // Tandai lunas.
        $approveResponse = $this->actingAs($admin)
            ->from(route('admin.reservations.index'))
            ->patch(route('admin.payments.verify', $paymentToApprove), [
                'status' => PaymentStatus::Paid->value,
            ]);

        $approveResponse->assertRedirect(route('admin.reservations.index'));
        $approveResponse->assertSessionHasNoErrors();
        $approveResponse->assertSessionHas('success');

        $approved = $paymentToApprove->fresh();
        $this->assertSame(PaymentStatus::Paid, $approved->status);
        $this->assertSame('2026-12-15 14:30:00', $approved->paid_at?->format('Y-m-d H:i:s'));
        $this->assertSame($admin->id, $approved->verified_by);
        $this->assertSame('2026-12-15 14:30:00', $approved->verified_at?->format('Y-m-d H:i:s'));
        $this->assertNull($approved->rejection_reason);
        $this->assertSame(ReservationStatus::Pending, $pendingReservation->fresh()->status);

        // Tandai ditolak.
        $rejectResponse = $this->actingAs($admin)
            ->from(route('admin.reservations.index'))
            ->patch(route('admin.payments.verify', $paymentToReject), [
                'status' => PaymentStatus::Rejected->value,
                'rejection_reason' => 'Nominal transfer tidak sesuai tagihan.',
            ]);

        $rejectResponse->assertRedirect(route('admin.reservations.index'));
        $rejectResponse->assertSessionHasNoErrors();
        $rejectResponse->assertSessionHas('success');

        $rejected = $paymentToReject->fresh();
        $this->assertSame(PaymentStatus::Rejected, $rejected->status);
        $this->assertNull($rejected->paid_at);
        $this->assertSame($admin->id, $rejected->verified_by);
        $this->assertSame('2026-12-15 14:30:00', $rejected->verified_at?->format('Y-m-d H:i:s'));
        $this->assertSame('Nominal transfer tidak sesuai tagihan.', $rejected->rejection_reason);
        $this->assertSame(ReservationStatus::Confirmed, $confirmedReservation->fresh()->status);

        // Status tidak valid ditolak oleh FormRequest.
        $invalidResponse = $this->actingAs($admin)
            ->from(route('admin.reservations.index'))
            ->patch(route('admin.payments.verify', $paymentToReject), [
                'status' => PaymentStatus::Pending->value,
            ]);

        $invalidResponse->assertRedirect(route('admin.reservations.index'));
        $invalidResponse->assertSessionHasErrors('status');
    }

    public function test_kelola_jadwal_menambah_slot_valid_menolak_jam_tidak_valid_dan_tumpang_tindih(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 08:00:00', 'Asia/Jakarta'));

        $admin = $this->createAdmin();
        $studioService = $this->createService(ServiceType::Studio, 'Studio Privat Bingkai');
        $onDemandService = $this->createService(ServiceType::OnDemand, 'Home Studio On-Demand');

        // 1. Tambah slot valid berhasil.
        $validResponse = $this->actingAs($admin)
            ->from(route('admin.schedules.index'))
            ->post(route('admin.schedules.store'), [
                'service_id' => $studioService->id,
                'date' => '2026-12-16',
                'start_time' => '09:00',
                'end_time' => '10:30',
            ]);

        $validResponse->assertRedirect(route('admin.schedules.index', [
            'date' => '2026-12-16',
            'service' => $studioService->id,
        ]));
        $validResponse->assertSessionHasNoErrors();
        $validResponse->assertSessionHas('success');

        $this->assertDatabaseHas('schedules', [
            'service_id' => $studioService->id,
            'date' => '2026-12-16',
            'start_time' => '09:00:00',
            'end_time' => '10:30:00',
            'is_available' => true,
        ]);

        // 2. Tolak end_time == start_time dan end_time < start_time.
        $this->actingAs($admin)
            ->from(route('admin.schedules.index'))
            ->post(route('admin.schedules.store'), [
                'service_id' => $studioService->id,
                'date' => '2026-12-16',
                'start_time' => '11:00',
                'end_time' => '11:00',
            ])
            ->assertRedirect(route('admin.schedules.index'))
            ->assertSessionHasErrors('end_time');

        $this->actingAs($admin)
            ->from(route('admin.schedules.index'))
            ->post(route('admin.schedules.store'), [
                'service_id' => $studioService->id,
                'date' => '2026-12-16',
                'start_time' => '12:00',
                'end_time' => '11:00',
            ])
            ->assertRedirect(route('admin.schedules.index'))
            ->assertSessionHasErrors('end_time');

        // 3. Tolak tanggal sebelum hari ini.
        $this->actingAs($admin)
            ->from(route('admin.schedules.index'))
            ->post(route('admin.schedules.store'), [
                'service_id' => $studioService->id,
                'date' => '2026-12-14',
                'start_time' => '09:00',
                'end_time' => '10:30',
            ])
            ->assertRedirect(route('admin.schedules.index'))
            ->assertSessionHasErrors('date');

        // 4. Tolak seluruh skenario overlap parsial dan total pada layanan & tanggal yang sama.
        $overlappingWindows = [
            ['10:00', '11:30'], // overlap parsial di akhir
            ['08:00', '09:30'], // overlap parsial di awal
            ['09:00', '10:30'], // overlap total persis sama
            ['08:30', '11:00'], // overlap total melingkupi slot lama
            ['09:15', '10:15'], // overlap total berada di dalam slot lama
        ];

        foreach ($overlappingWindows as [$startTime, $endTime]) {
            $this->actingAs($admin)
                ->from(route('admin.schedules.index'))
                ->post(route('admin.schedules.store'), [
                    'service_id' => $studioService->id,
                    'date' => '2026-12-16',
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                ])
                ->assertRedirect(route('admin.schedules.index'))
                ->assertSessionHasErrors('start_time');
        }

        // 5. Izinkan slot bersebelahan persis (10:30-12:00 dan 07:30-09:00) pada layanan & tanggal sama.
        $this->actingAs($admin)
            ->post(route('admin.schedules.store'), [
                'service_id' => $studioService->id,
                'date' => '2026-12-16',
                'start_time' => '10:30',
                'end_time' => '12:00',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->actingAs($admin)
            ->post(route('admin.schedules.store'), [
                'service_id' => $studioService->id,
                'date' => '2026-12-16',
                'start_time' => '07:30',
                'end_time' => '09:00',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        // 6. Izinkan jam yang sama (09:00-10:30) pada layanan berbeda.
        $this->actingAs($admin)
            ->post(route('admin.schedules.store'), [
                'service_id' => $onDemandService->id,
                'date' => '2026-12-16',
                'start_time' => '09:00',
                'end_time' => '10:30',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertDatabaseCount('schedules', 4);

        $listResponse = $this->actingAs($admin)->get(route('admin.schedules.index', [
            'date' => '2026-12-16',
        ]));
        $listResponse->assertOk();
        $listResponse->assertSee('4 slot ditemukan');
        $listResponse->assertSee('07:30 - 09:00');
        $listResponse->assertSee('09:00 - 10:30');
        $listResponse->assertSee('10:30 - 12:00');
    }

    public function test_kelola_jadwal_toggle_dan_hapus_mengikuti_status_pemesanan_serta_riwayat_reservasi(): void
    {
        $admin = $this->createAdmin();
        $customer = User::factory()->create();
        $service = $this->createService(ServiceType::Studio, 'Studio Privat Bingkai');
        $package = $this->createPackage($service, 'Solo Basic', 65000);

        $emptySlot = $this->createSchedule($service, '2026-12-16', '09:00:00', '10:30:00', true);
        $bookedSlot = $this->createSchedule($service, '2026-12-16', '11:00:00', '12:30:00', false);
        $cancelledHistorySlot = $this->createSchedule($service, '2026-12-16', '13:00:00', '14:30:00', true);

        $this->createReservation($customer, $package, $bookedSlot, 'BK-830001', ReservationStatus::Pending);
        $this->createReservation($customer, $package, $cancelledHistorySlot, 'BK-830002', ReservationStatus::Cancelled);

        // Slot kosong: toggle tutup -> buka berhasil, lalu hapus berhasil.
        $this->actingAs($admin)
            ->from(route('admin.schedules.index'))
            ->patch(route('admin.schedules.toggle', $emptySlot))
            ->assertRedirect(route('admin.schedules.index'))
            ->assertSessionHas('success');
        $this->assertFalse($emptySlot->fresh()->is_available);

        $this->actingAs($admin)
            ->from(route('admin.schedules.index'))
            ->patch(route('admin.schedules.toggle', $emptySlot))
            ->assertRedirect(route('admin.schedules.index'))
            ->assertSessionHas('success');
        $this->assertTrue($emptySlot->fresh()->is_available);

        $this->actingAs($admin)
            ->from(route('admin.schedules.index'))
            ->delete(route('admin.schedules.destroy', $emptySlot))
            ->assertRedirect(route('admin.schedules.index'))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('schedules', ['id' => $emptySlot->id]);

        // Slot yang sedang dipesan: toggle dan hapus ditolak.
        $this->actingAs($admin)
            ->from(route('admin.schedules.index'))
            ->patch(route('admin.schedules.toggle', $bookedSlot))
            ->assertRedirect(route('admin.schedules.index'))
            ->assertSessionHas('error');
        $this->assertFalse($bookedSlot->fresh()->is_available);

        $this->actingAs($admin)
            ->from(route('admin.schedules.index'))
            ->delete(route('admin.schedules.destroy', $bookedSlot))
            ->assertRedirect(route('admin.schedules.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('schedules', ['id' => $bookedSlot->id]);

        // Slot dengan riwayat reservasi dibatalkan: toggle berhasil, tetapi hapus ditolak.
        $this->actingAs($admin)
            ->from(route('admin.schedules.index'))
            ->patch(route('admin.schedules.toggle', $cancelledHistorySlot))
            ->assertRedirect(route('admin.schedules.index'))
            ->assertSessionHas('success');
        $this->assertFalse($cancelledHistorySlot->fresh()->is_available);

        $this->actingAs($admin)
            ->from(route('admin.schedules.index'))
            ->delete(route('admin.schedules.destroy', $cancelledHistorySlot))
            ->assertRedirect(route('admin.schedules.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('schedules', ['id' => $cancelledHistorySlot->id]);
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
