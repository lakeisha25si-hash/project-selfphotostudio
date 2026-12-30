<?php

namespace Tests\Feature;

use App\Enums\ReservationStatus;
use App\Enums\ServiceType;
use App\Models\Package;
use App\Models\Reservation;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EnvironmentAndBookingConstraintTest extends TestCase
{
    use RefreshDatabase;

    public function test_pengujian_menggunakan_database_terpisah_dan_konfigurasi_yang_benar(): void
    {
        $this->assertSame('selfphotostudio_test', DB::connection()->getDatabaseName());
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $this->assertSame('KOKOROOM', config('app.name'));
        $this->assertSame('id', config('app.locale'));
    }

    public function test_kolom_active_schedule_id_mencegah_double_booking_dan_melepas_slot_saat_dibatalkan(): void
    {
        $user = User::factory()->create();

        $service = Service::create([
            'name' => 'Sesi di Studio',
            'type' => ServiceType::Studio,
            'is_active' => true,
        ]);

        $package = Package::create([
            'service_id' => $service->id,
            'name' => 'Solo Basic',
            'price' => 65000,
            'duration_minutes' => 20,
            'max_people' => 1,
            'is_active' => true,
            'is_featured' => true,
        ]);

        $schedule = Schedule::create([
            'service_id' => $service->id,
            'date' => today()->toDateString(),
            'start_time' => '09:00:00',
            'end_time' => '10:30:00',
            'is_available' => true,
        ]);

        $first = Reservation::create([
            'code' => 'BK-1001',
            'user_id' => $user->id,
            'package_id' => $package->id,
            'schedule_id' => $schedule->id,
            'total_price' => 65000,
            'status' => ReservationStatus::Pending,
        ]);

        $this->assertSame($schedule->id, $first->fresh()->active_schedule_id);

        try {
            Reservation::create([
                'code' => 'BK-1002',
                'user_id' => $user->id,
                'package_id' => $package->id,
                'schedule_id' => $schedule->id,
                'total_price' => 65000,
                'status' => ReservationStatus::Pending,
            ]);

            $this->fail('Seharusnya melempar UniqueConstraintViolationException saat jadwal ganda.');
        } catch (UniqueConstraintViolationException $e) {
            $this->assertStringContainsString('active_schedule_id', $e->getMessage());
        }

        $first->update(['status' => ReservationStatus::Cancelled]);
        $this->assertNull($first->fresh()->active_schedule_id);

        $second = Reservation::create([
            'code' => 'BK-1003',
            'user_id' => $user->id,
            'package_id' => $package->id,
            'schedule_id' => $schedule->id,
            'total_price' => 65000,
            'status' => ReservationStatus::Confirmed,
        ]);

        $this->assertSame($schedule->id, $second->fresh()->active_schedule_id);
    }
}
