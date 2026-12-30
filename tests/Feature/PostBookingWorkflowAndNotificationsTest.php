<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Enums\ServiceType;
use App\Enums\UserRole;
use App\Mail\ReservationLifecycleMail;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PostBookingWorkflowAndNotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('selfphotostudio_test', DB::connection()->getDatabaseName());
        Storage::fake('local');
        Mail::fake();
    }

    public function test_alur_studio_mengirim_email_aturan_15_menit_dan_hasil_foto_berlink_aman(): void
    {
        $this->travelTo(Carbon::parse('2026-12-30 10:00:00', 'Asia/Jakarta'));

        $admin = $this->createAdmin();
        $studio = Service::create([
            'name' => 'Studio Privat KOKOROOM',
            'type' => ServiceType::Studio,
            'is_active' => true,
        ]);
        $package = Package::create([
            'service_id' => $studio->id,
            'name' => 'Solo Basic',
            'price' => 65000,
            'duration_minutes' => 20,
            'max_people' => 1,
            'is_active' => true,
        ]);
        $schedule = Schedule::create([
            'service_id' => $studio->id,
            'date' => '2026-12-30',
            'start_time' => '14:00:00',
            'end_time' => '15:30:00',
            'is_available' => true,
        ]);

        // 1. Tamu membuat reservasi Studio -> email 'created' terkirim.
        $this->post(route('reservations.store'), [
            'customer_name' => 'Larasati',
            'customer_email' => 'larasati@kokoroom.test',
            'customer_phone' => '081234567800',
            'package_id' => $package->id,
            'schedule_id' => $schedule->id,
            'payment_method' => PaymentMethod::Transfer->value,
        ])->assertSessionHasNoErrors();

        $reservation = Reservation::query()->where('customer_email', 'larasati@kokoroom.test')->firstOrFail();

        Mail::assertSent(ReservationLifecycleMail::class, fn (ReservationLifecycleMail $mail) => $mail->hasTo('larasati@kokoroom.test')
            && $mail->event === 'created'
            && $mail->reservation->id === $reservation->id
        );

        // 2. Simulasi pembayaran berhasil -> email 'payment_confirmed' memuat kode, alamat, & aturan 15 menit.
        $this->post(route('reservations.payment.simulate', $reservation->tracking_token), [
            'payment_method' => PaymentMethod::Transfer->value,
        ])->assertRedirect(route('reservations.track.show', $reservation->tracking_token));

        Mail::assertSent(ReservationLifecycleMail::class, function (ReservationLifecycleMail $mail) use ($reservation) {
            if (! $mail->hasTo('larasati@kokoroom.test') || $mail->event !== 'payment_confirmed') {
                return false;
            }
            $html = $mail->render();

            return str_contains($html, $reservation->code) && str_contains($html, '15 menit');
        });

        $this->get(route('reservations.track.show', $reservation->tracking_token))
            ->assertOk()
            ->assertSee('15 menit');

        // 3. Pengingat jadwal studio (via aksi admin & Artisan command).
        $this->actingAs($admin)
            ->post(route('admin.reservations.reminder.send', $reservation))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->artisan('kokoroom:send-studio-reminders')->assertExitCode(0);

        Mail::assertSent(ReservationLifecycleMail::class, fn (ReservationLifecycleMail $mail) => $mail->hasTo('larasati@kokoroom.test')
            && $mail->event === 'studio_reminder'
        );

        // 4. Admin unggah hasil foto (multi upload ke disk privat local) -> email 'results_ready' terkirim.
        $this->actingAs($admin)
            ->post(route('admin.reservations.results.store', $reservation), [
                'files' => [
                    UploadedFile::fake()->image('hasil-1.jpg'),
                    UploadedFile::fake()->image('hasil-2.jpg'),
                ],
                'send_email' => 1,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $resultFiles = $reservation->fresh()->resultFiles;
        $this->assertCount(2, $resultFiles);
        $firstFile = $resultFiles->first();
        Storage::disk('local')->assertExists($firstFile->file_path);

        Mail::assertSent(ReservationLifecycleMail::class, fn (ReservationLifecycleMail $mail) => $mail->hasTo('larasati@kokoroom.test')
            && $mail->event === 'results_ready'
        );

        // 5. Keamanan tautan unduh: tanpa signature & bukan pemilik/admin ditolak 403.
        $this->app['auth']->forgetGuards();
        $this->get(route('reservations.results.download', [$reservation, $firstFile]))
            ->assertForbidden();

        // Akses dengan signedDownloadUrl() berhasil mengunduh file.
        $signedUrl = $firstFile->signedDownloadUrl();
        $this->get($signedUrl)
            ->assertOk()
            ->assertDownload($firstFile->original_name);

        // 6. Halaman /lacak/{token} menampilkan tombol unduh hasil foto.
        $this->get(route('reservations.track.show', $reservation->tracking_token))
            ->assertOk()
            ->assertSee('hasil-1.jpg');

        // 7. Admin hapus 1 file hasil foto -> file fisik ikut terhapus.
        $this->actingAs($admin)
            ->delete(route('admin.reservations.results.destroy', [$reservation, $firstFile]))
            ->assertRedirect()
            ->assertSessionHas('success');

        Storage::disk('local')->assertMissing($firstFile->file_path);
        $this->assertCount(1, $reservation->fresh()->resultFiles);
    }

    public function test_alur_on_demand_menampilkan_koordinasi_whatsapp_dan_badge_pembeda_di_admin(): void
    {
        $this->travelTo(Carbon::parse('2026-12-30 10:00:00', 'Asia/Jakarta'));

        $admin = $this->createAdmin();
        $onDemand = Service::create([
            'name' => 'Home Studio On-Demand',
            'type' => ServiceType::OnDemand,
            'is_active' => true,
        ]);
        $package = Package::create([
            'service_id' => $onDemand->id,
            'name' => 'Home Mini',
            'price' => 250000,
            'duration_minutes' => 60,
            'max_people' => 4,
            'is_active' => true,
        ]);
        $schedule = Schedule::create([
            'service_id' => $onDemand->id,
            'date' => '2026-12-31',
            'start_time' => '13:00:00',
            'end_time' => '15:00:00',
            'is_available' => true,
        ]);

        $this->post(route('reservations.store'), [
            'customer_name' => 'Keluarga Budi',
            'customer_email' => 'budi@kokoroom.test',
            'customer_phone' => '081355556666',
            'package_id' => $package->id,
            'schedule_id' => $schedule->id,
            'address' => 'Jl. Sudirman No. 88, Pekanbaru',
            'district' => 'zona_1',
            'payment_method' => PaymentMethod::Qris->value,
        ])->assertSessionHasNoErrors();

        $reservation = Reservation::query()->where('customer_email', 'budi@kokoroom.test')->firstOrFail();

        // Sebelum dibayar/dikonfirmasi, antrean dashboard admin menampilkan badge On-Demand.
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('On-Demand');

        $this->app['auth']->forgetGuards();

        $this->post(route('reservations.payment.simulate', $reservation->tracking_token), [
            'payment_method' => PaymentMethod::Qris->value,
        ])->assertRedirect(route('reservations.track.show', $reservation->tracking_token));

        Mail::assertSent(ReservationLifecycleMail::class, function (ReservationLifecycleMail $mail) {
            if (! $mail->hasTo('budi@kokoroom.test') || $mail->event !== 'payment_confirmed') {
                return false;
            }
            $html = $mail->render();

            return str_contains($html, 'wa.me') && str_contains(strtolower($html), 'bukan fotografer');
        });

        $this->get(route('reservations.track.show', $reservation->tracking_token))
            ->assertOk()
            ->assertSee('wa.me')
            ->assertSee('Live Location');

        $this->actingAs($admin)
            ->get(route('admin.reservations.index'))
            ->assertOk()
            ->assertSee('On-Demand')
            ->assertSee('wa.me');
    }

    public function test_email_siklus_hidup_admin_confirm_complete_cancel_dan_payment_rejected(): void
    {
        $admin = $this->createAdmin();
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
            'start_time' => '10:00:00',
            'end_time' => '11:30:00',
            'is_available' => false,
        ]);
        $reservation = Reservation::create([
            'code' => 'BK-999111',
            'tracking_token' => 'token-lifecycle-999111',
            'user_id' => null,
            'customer_name' => 'Tamu Email',
            'customer_email' => 'tamu-email@kokoroom.test',
            'customer_phone' => '081244443333',
            'package_id' => $package->id,
            'schedule_id' => $schedule->id,
            'total_price' => 110000,
            'status' => ReservationStatus::Pending,
        ]);
        $payment = Payment::create([
            'reservation_id' => $reservation->id,
            'method' => PaymentMethod::Transfer,
            'amount' => 110000,
            'status' => PaymentStatus::Pending,
        ]);

        // Reject payment -> email payment_rejected.
        $this->actingAs($admin)
            ->patch(route('admin.payments.verify', $payment), [
                'status' => PaymentStatus::Rejected->value,
                'rejection_reason' => 'Nominal tidak sesuai.',
            ])
            ->assertRedirect();

        Mail::assertSent(ReservationLifecycleMail::class, fn (ReservationLifecycleMail $mail) => $mail->event === 'payment_rejected' && $mail->reason === 'Nominal tidak sesuai.');

        // Confirm -> email confirmed.
        $this->actingAs($admin)->patch(route('admin.reservations.confirm', $reservation))->assertRedirect();
        Mail::assertSent(ReservationLifecycleMail::class, fn (ReservationLifecycleMail $mail) => $mail->event === 'confirmed');

        // Complete -> email completed.
        $this->actingAs($admin)->patch(route('admin.reservations.complete', $reservation))->assertRedirect();
        Mail::assertSent(ReservationLifecycleMail::class, fn (ReservationLifecycleMail $mail) => $mail->event === 'completed');

        // Cancel on another pending reservation -> email cancelled.
        $schedule2 = Schedule::create([
            'service_id' => $studio->id,
            'date' => today()->addDays(2)->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '11:30:00',
            'is_available' => false,
        ]);
        $reservation2 = Reservation::create([
            'code' => 'BK-999222',
            'tracking_token' => 'token-lifecycle-999222',
            'user_id' => null,
            'customer_name' => 'Tamu Batal',
            'customer_email' => 'tamu-batal@kokoroom.test',
            'customer_phone' => '081244445555',
            'package_id' => $package->id,
            'schedule_id' => $schedule2->id,
            'total_price' => 110000,
            'status' => ReservationStatus::Pending,
        ]);
        $this->actingAs($admin)->patch(route('admin.reservations.cancel', $reservation2))->assertRedirect();
        Mail::assertSent(ReservationLifecycleMail::class, fn (ReservationLifecycleMail $mail) => $mail->hasTo('tamu-batal@kokoroom.test') && $mail->event === 'cancelled');
    }

    private function createAdmin(): User
    {
        $admin = User::factory()->create(['email' => 'admin-notif@kokoroom.test']);
        $admin->role = UserRole::Admin;
        $admin->save();

        return $admin;
    }
}
