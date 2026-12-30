<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\ReservationStatus;
use App\Enums\ServiceType;
use App\Enums\UserRole;
use App\Models\Package;
use App\Models\Reservation;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GuestBookingAndTrackingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('selfphotostudio_test', DB::connection()->getDatabaseName());
        Storage::fake('local');
    }

    public function test_tamu_dapat_membuat_reservasi_studio_tanpa_login_dan_diarahkan_ke_halaman_lacak(): void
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
            'is_featured' => true,
        ]);
        $availableSlot = Schedule::create([
            'service_id' => $studio->id,
            'date' => '2026-12-15',
            'start_time' => '10:00:00',
            'end_time' => '11:30:00',
            'is_available' => true,
        ]);
        $closedSlot = Schedule::create([
            'service_id' => $studio->id,
            'date' => '2026-12-15',
            'start_time' => '12:00:00',
            'end_time' => '13:30:00',
            'is_available' => false,
        ]);

        // Halaman /reservasi/buat dapat diakses tamu tanpa login dan menampilkan slot tercoret.
        $this->get(route('reservations.create', ['date' => '2026-12-15']))
            ->assertOk()
            ->assertSee('Data Pemesan')
            ->assertSee('10:00 - 11:30')
            ->assertSee('12:00 - 13:30')
            ->assertSee('line-through');

        // Endpoint JSON include_unavailable=1 mengembalikan kedua slot beserta status selectable.
        $slotsResponse = $this->getJson(route('reservations.slots', [
            'service_id' => $studio->id,
            'date' => '2026-12-15',
            'include_unavailable' => 1,
        ]));

        $slotsResponse->assertOk()
            ->assertJsonCount(1, 'slots')
            ->assertJsonCount(2, 'all_slots');

        $allSlots = collect($slotsResponse->json('all_slots'))->keyBy('id');
        $this->assertTrue($allSlots[$availableSlot->id]['selectable']);
        $this->assertFalse($allSlots[$closedSlot->id]['selectable']);

        // Kirim reservasi sebagai tamu tanpa login.
        $response = $this->post(route('reservations.store'), [
            'customer_name' => 'Rara Amelia',
            'customer_email' => 'rara@kokoroom.test',
            'customer_phone' => '081234567899',
            'package_id' => $package->id,
            'schedule_id' => $availableSlot->id,
            'payment_method' => PaymentMethod::Transfer->value,
            'proof_file' => UploadedFile::fake()->image('bukti-tamu.jpg'),
            'customer_note' => 'Tanpa login dari HP.',
        ]);

        $reservation = Reservation::query()->where('customer_email', 'rara@kokoroom.test')->firstOrFail();

        $this->assertNull($reservation->user_id);
        $this->assertSame('Rara Amelia', $reservation->customer_name);
        $this->assertSame('081234567899', $reservation->customer_phone);
        $this->assertNotEmpty($reservation->tracking_token);
        $this->assertSame($package->price, $reservation->total_price);
        $this->assertFalse($availableSlot->fresh()->is_available);

        $response->assertRedirect(route('reservations.track.show', ['token' => $reservation->tracking_token]));
        $response->assertSessionHas('success');

        $this->get(route('reservations.track.show', ['token' => $reservation->tracking_token]))
            ->assertOk()
            ->assertSee($reservation->code)
            ->assertSee('Rara Amelia')
            ->assertSee('Solo Basic');
    }

    public function test_pelacakan_reservasi_memverifikasi_kode_dan_email_atau_whatsapp(): void
    {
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
            'date' => today()->addDay()->toDateString(),
            'start_time' => '14:00:00',
            'end_time' => '15:30:00',
            'is_available' => false,
        ]);
        $reservation = Reservation::create([
            'code' => 'BK-555123',
            'tracking_token' => 'token-unik-lacak-555123',
            'user_id' => null,
            'customer_name' => 'Dika Permana',
            'customer_email' => 'dika@kokoroom.test',
            'customer_phone' => '081398765432',
            'package_id' => $package->id,
            'schedule_id' => $schedule->id,
            'total_price' => 110000,
            'status' => ReservationStatus::Pending,
        ]);

        // Gagal bila kontak tidak cocok.
        $this->from(route('reservations.track'))
            ->post(route('reservations.track.lookup'), [
                'code' => 'BK-555123',
                'contact' => 'salah@kokoroom.test',
            ])
            ->assertRedirect(route('reservations.track'))
            ->assertSessionHas('error');

        // Berhasil dengan email (case-insensitive).
        $this->post(route('reservations.track.lookup'), [
            'code' => 'bk-555123',
            'contact' => 'DIKA@KOKOROOM.TEST',
        ])
            ->assertRedirect(route('reservations.track.show', ['token' => $reservation->tracking_token]));

        // Berhasil dengan nomor WhatsApp format +62.
        $this->post(route('reservations.track.lookup'), [
            'code' => 'BK-555123',
            'contact' => '+62 813-9876-5432',
        ])
            ->assertRedirect(route('reservations.track.show', ['token' => $reservation->tracking_token]));
    }

    public function test_halaman_layanan_menampilkan_syarat_reservasi_dan_admin_melihat_matriks_mingguan_serta_cari_tamu(): void
    {
        $admin = User::factory()->create(['email' => 'admin-jadwal@kokoroom.test']);
        $admin->role = UserRole::Admin;
        $admin->save();

        $studio = Service::create([
            'name' => 'Studio Privat KOKOROOM',
            'type' => ServiceType::Studio,
            'is_active' => true,
        ]);
        $package = Package::create([
            'service_id' => $studio->id,
            'name' => 'Group Fun',
            'price' => 150000,
            'duration_minutes' => 30,
            'max_people' => 5,
            'is_active' => true,
        ]);
        $schedule = Schedule::create([
            'service_id' => $studio->id,
            'date' => today()->toDateString(),
            'start_time' => '09:00:00',
            'end_time' => '10:30:00',
            'is_available' => false,
        ]);
        Reservation::create([
            'code' => 'BK-888456',
            'tracking_token' => 'token-unik-tamu-888456',
            'user_id' => null,
            'customer_name' => 'Citra Tamu',
            'customer_email' => 'citra-tamu@kokoroom.test',
            'customer_phone' => '081211112222',
            'package_id' => $package->id,
            'schedule_id' => $schedule->id,
            'total_price' => 150000,
            'status' => ReservationStatus::Pending,
        ]);

        // Halaman /layanan memuat syarat & ketentuan reservasi.
        $this->get(route('services.index'))
            ->assertOk()
            ->assertSee('Syarat')
            ->assertSee('15 menit');

        // Halaman /admin/jadwal menampilkan matriks mingguan (Sen..Min) dan nama pemesan tamu.
        $this->actingAs($admin)
            ->get(route('admin.schedules.index'))
            ->assertOk()
            ->assertSee('Matriks Jadwal Mingguan')
            ->assertSee('Sen')
            ->assertSee('Min')
            ->assertSee('Citra Tamu');

        // Halaman /admin/reservasi menemukan reservasi tamu berdasarkan nama & email.
        $this->actingAs($admin)
            ->get(route('admin.reservations.index', ['q' => 'Citra Tamu']))
            ->assertOk()
            ->assertSee('BK-888456')
            ->assertSee('Citra Tamu')
            ->assertSee('Tamu');

        $this->actingAs($admin)
            ->get(route('admin.reservations.index', ['q' => 'citra-tamu@kokoroom.test']))
            ->assertOk()
            ->assertSee('BK-888456');
    }
}
