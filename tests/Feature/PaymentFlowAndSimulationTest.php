<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Enums\ServiceType;
use App\Models\Facility;
use App\Models\Package;
use App\Models\Reservation;
use App\Models\Schedule;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PaymentFlowAndSimulationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('selfphotostudio_test', DB::connection()->getDatabaseName());
    }

    public function test_halaman_buat_reservasi_hanya_menampilkan_transfer_bank_dan_qris_beserta_aset_demo(): void
    {
        $this->travelTo(Carbon::parse('2026-12-14 09:00:00', 'Asia/Jakarta'));

        $studio = Service::create([
            'name' => 'Studio Privat KOKOROOM',
            'type' => ServiceType::Studio,
            'is_active' => true,
        ]);
        Package::create([
            'service_id' => $studio->id,
            'name' => 'Solo Basic',
            'price' => 75000,
            'duration_minutes' => 20,
            'max_people' => 1,
            'is_active' => true,
        ]);

        $this->assertFileExists(public_path('images/qris-kokoroom-demo.svg'));

        $this->get(route('reservations.create'))
            ->assertOk()
            ->assertSee('Transfer Bank')
            ->assertSee('QRIS')
            ->assertSee('data-copy-text', false)
            ->assertSee('qris-kokoroom-demo.svg')
            ->assertSee('Mode Simulasi Demo')
            ->assertDontSee('value="tunai"', false);
    }

    public function test_metode_pembayaran_tunai_ditolak_validasi(): void
    {
        $this->travelTo(Carbon::parse('2026-12-14 09:00:00', 'Asia/Jakarta'));

        $studio = Service::create([
            'name' => 'Studio Privat KOKOROOM',
            'type' => ServiceType::Studio,
            'is_active' => true,
        ]);
        $package = Package::create([
            'service_id' => $studio->id,
            'name' => 'Solo Basic',
            'price' => 75000,
            'duration_minutes' => 20,
            'max_people' => 1,
            'is_active' => true,
        ]);
        $schedule = Schedule::create([
            'service_id' => $studio->id,
            'date' => '2026-12-15',
            'start_time' => '10:00:00',
            'end_time' => '11:30:00',
            'is_available' => true,
        ]);

        $this->from(route('reservations.create'))
            ->post(route('reservations.store'), [
                'customer_name' => 'Tamu Uji',
                'customer_email' => 'tamu-uji@kokoroom.test',
                'customer_phone' => '081234567890',
                'package_id' => $package->id,
                'schedule_id' => $schedule->id,
                'payment_method' => 'tunai',
            ])
            ->assertRedirect(route('reservations.create'))
            ->assertSessionHasErrors('payment_method');

        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_alur_simulasi_konfirmasi_pembayaran_instan_melunasi_dan_mengonfirmasi_reservasi(): void
    {
        $this->travelTo(Carbon::parse('2026-12-14 09:00:00', 'Asia/Jakarta'));

        $studio = Service::create([
            'name' => 'Studio Privat KOKOROOM',
            'type' => ServiceType::Studio,
            'is_active' => true,
        ]);
        $package = Package::create([
            'service_id' => $studio->id,
            'name' => 'Duo Frame',
            'price' => 110000,
            'duration_minutes' => 30,
            'max_people' => 2,
            'is_active' => true,
        ]);
        $schedule = Schedule::create([
            'service_id' => $studio->id,
            'date' => '2026-12-15',
            'start_time' => '13:00:00',
            'end_time' => '14:30:00',
            'is_available' => true,
        ]);

        // Buat reservasi QRIS tanpa wajib unggah bukti.
        $this->post(route('reservations.store'), [
            'customer_name' => 'Mika Putri',
            'customer_email' => 'mika@kokoroom.test',
            'customer_phone' => '081299990001',
            'package_id' => $package->id,
            'schedule_id' => $schedule->id,
            'payment_method' => PaymentMethod::Qris->value,
        ])->assertSessionHasNoErrors();

        $reservation = Reservation::query()->where('customer_email', 'mika@kokoroom.test')->firstOrFail();
        $this->assertSame(ReservationStatus::Pending, $reservation->status);

        // Klik konfirmasi pembayaran simulasi instan.
        $this->post(route('reservations.payment.simulate', $reservation->tracking_token), [
            'payment_method' => PaymentMethod::Qris->value,
        ])
            ->assertRedirect(route('reservations.track.show', ['token' => $reservation->tracking_token]))
            ->assertSessionHas('success');

        $reservation->refresh();
        $payment = $reservation->payments()->latest('id')->firstOrFail();

        $this->assertSame(ReservationStatus::Confirmed, $reservation->status);
        $this->assertSame(PaymentStatus::Paid, $payment->status);
        $this->assertSame(PaymentMethod::Qris, $payment->method);
        $this->assertNotNull($payment->paid_at);
        $this->assertNotNull($payment->verified_at);

        // Halaman detail menampilkan banner pembayaran berhasil.
        $this->get(route('reservations.track.show', ['token' => $reservation->tracking_token]))
            ->assertOk()
            ->assertSee('Pembayaran Berhasil')
            ->assertSee($reservation->code);

        // Konfirmasi ulang pada reservasi yang sudah lunas ditolak.
        $this->from(route('reservations.track.show', ['token' => $reservation->tracking_token]))
            ->post(route('reservations.payment.simulate', $reservation->tracking_token))
            ->assertRedirect(route('reservations.track.show', ['token' => $reservation->tracking_token]))
            ->assertSessionHas('error');
    }

    public function test_simulasi_pembayaran_ditolak_untuk_reservasi_yang_dibatalkan(): void
    {
        $studio = Service::create([
            'name' => 'Studio Privat KOKOROOM',
            'type' => ServiceType::Studio,
            'is_active' => true,
        ]);
        $package = Package::create([
            'service_id' => $studio->id,
            'name' => 'Solo Basic',
            'price' => 75000,
            'duration_minutes' => 20,
            'max_people' => 1,
            'is_active' => true,
        ]);
        $schedule = Schedule::create([
            'service_id' => $studio->id,
            'date' => today()->addDay()->toDateString(),
            'start_time' => '15:00:00',
            'end_time' => '16:30:00',
            'is_available' => true,
        ]);
        $reservation = Reservation::create([
            'code' => 'BK-666111',
            'tracking_token' => 'token-batal-666111',
            'user_id' => null,
            'customer_name' => 'Batal Test',
            'customer_email' => 'batal@kokoroom.test',
            'customer_phone' => '081200001111',
            'package_id' => $package->id,
            'schedule_id' => $schedule->id,
            'total_price' => 75000,
            'status' => ReservationStatus::Cancelled,
        ]);

        $this->from(route('reservations.track.show', ['token' => $reservation->tracking_token]))
            ->post(route('reservations.payment.simulate', $reservation->tracking_token))
            ->assertRedirect(route('reservations.track.show', ['token' => $reservation->tracking_token]))
            ->assertSessionHas('error');

        $this->assertSame(ReservationStatus::Cancelled, $reservation->fresh()->status);
        $this->assertSame(0, $reservation->payments()->where('status', PaymentStatus::Paid->value)->count());
    }

    public function test_kartu_paket_sederhana_dan_slot_jadwal_otomatis_tersedia_hingga_5_tahun_ke_depan(): void
    {
        $this->travelTo(Carbon::parse('2026-12-30 22:45:00', 'Asia/Jakarta'));

        $studio = Service::create([
            'name' => 'Studio Privat KOKOROOM',
            'type' => ServiceType::Studio,
            'is_active' => true,
        ]);
        $facility = Facility::create(['name' => 'Remote Shutter Wireless']);
        $package = Package::create([
            'service_id' => $studio->id,
            'name' => 'Solo Basic',
            'price' => 65000,
            'duration_minutes' => 20,
            'max_people' => 1,
            'is_active' => true,
        ]);
        $package->facilities()->attach($facility->id);

        // Karena pukul 22:45 seluruh slot hari ini sudah lewat, halaman otomatis menampilkan tanggal besok + slot tersedia.
        $this->get(route('reservations.create'))
            ->assertOk()
            ->assertDontSee('>Fasilitas<', false)
            ->assertSee('id="summary-facilities"', false)
            ->assertSee('Yang Anda dapatkan')
            ->assertSee('09:00 - 10:30')
            ->assertSee('5 tahun ke depan');

        // Tanggal 3 tahun ke depan otomatis menghasilkan slot jadwal standar.
        $threeYearsAhead = today()->addYears(3)->toDateString();
        $this->getJson(route('reservations.slots', [
            'service_id' => $studio->id,
            'date' => $threeYearsAhead,
            'include_unavailable' => 1,
        ]))
            ->assertOk()
            ->assertJsonCount(7, 'slots')
            ->assertJsonCount(7, 'all_slots');

        // Tanggal tepat 5 tahun ke depan tetap tersedia.
        $fiveYearsAhead = today()->addYears(5)->toDateString();
        $this->getJson(route('reservations.slots', [
            'service_id' => $studio->id,
            'date' => $fiveYearsAhead,
        ]))
            ->assertOk()
            ->assertJsonCount(7, 'slots');

        // Tanggal melebihi 5 tahun ke depan mengembalikan slot kosong.
        $overHorizon = today()->addYears(5)->addDay()->toDateString();
        $this->getJson(route('reservations.slots', [
            'service_id' => $studio->id,
            'date' => $overHorizon,
        ]))
            ->assertOk()
            ->assertExactJson(['slots' => []]);
    }

    public function test_saat_paket_sudah_dipilih_halaman_reservasi_menyembunyikan_daftar_paket_lainnya(): void
    {
        $this->travelTo(Carbon::parse('2026-12-30 22:45:00', 'Asia/Jakarta'));

        $studio = Service::create([
            'name' => 'Studio Privat KOKOROOM',
            'type' => ServiceType::Studio,
            'is_active' => true,
        ]);
        $solo = Package::create([
            'service_id' => $studio->id,
            'name' => 'Solo Basic',
            'price' => 65000,
            'duration_minutes' => 20,
            'max_people' => 1,
            'is_active' => true,
        ]);
        Package::create([
            'service_id' => $studio->id,
            'name' => 'Duo Frame',
            'price' => 110000,
            'duration_minutes' => 30,
            'max_people' => 2,
            'is_active' => true,
        ]);

        $this->get(route('reservations.create', ['package' => $solo->id]))
            ->assertOk()
            ->assertSee('id="selected-package-card"', false)
            ->assertSee('Ganti paket')
            ->assertSee('id="change-package-panel" class="space-y-6 hidden"', false);
    }
}
