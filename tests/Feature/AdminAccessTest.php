<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('selfphotostudio_test', DB::connection()->getDatabaseName());
    }

    public function test_tamu_mengakses_admin_diarahkan_ke_halaman_masuk(): void
    {
        $response = $this->get(route('admin.dashboard'));

        $response->assertRedirect(route('login'));
    }

    public function test_pelanggan_mengakses_admin_mendapat_403(): void
    {
        $customer = User::factory()->create();

        $this->assertSame(UserRole::Customer, $customer->fresh()->role);

        $response = $this->actingAs($customer)->get(route('admin.dashboard'));

        $response->assertForbidden();
        $response->assertSee('Halaman ini hanya untuk admin.');
    }

    public function test_admin_mengakses_admin_mendapat_200_dan_melihat_layout_admin(): void
    {
        $admin = User::factory()->create();
        $admin->role = UserRole::Admin;
        $admin->save();

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Panel Admin');
        $response->assertSee($admin->name);
    }

    public function test_halaman_tidak_ditemukan_mengembalikan_404_dengan_tampilan_kustom(): void
    {
        $response = $this->get('/halaman-tidak-ada');

        $response->assertNotFound();
        $response->assertSee('Halaman tidak ditemukan');
        $response->assertSee('404');
    }

    public function test_ui_mengembalikan_404_di_environment_testing_dan_view_ui_dapat_dirender(): void
    {
        $this->assertSame('testing', app()->environment());

        $response = $this->get('/_ui');

        $response->assertNotFound();
        $response->assertSee('Halaman tidak ditemukan');

        $this->withViewErrors([]);

        $html = view('ui')->render();

        foreach (ReservationStatus::cases() as $status) {
            $this->assertStringContainsString($status->label(), $html);
        }

        foreach (PaymentStatus::cases() as $status) {
            $this->assertStringContainsString($status->label(), $html);
        }

        $this->assertStringContainsString('badge-warning', $html);
        $this->assertStringContainsString('badge-info', $html);
        $this->assertStringContainsString('badge-success', $html);
        $this->assertStringContainsString('badge-danger', $html);

        $this->assertStringContainsString('alert-success', $html);
        $this->assertStringContainsString('alert-error', $html);
        $this->assertStringContainsString('alert-info', $html);
        $this->assertStringContainsString('Reservasi berhasil diajukan.', $html);
        $this->assertStringContainsString('Slot baru saja dipesan orang lain. Silakan pilih jam lain.', $html);
        $this->assertStringContainsString('Pembayaranmu sedang menunggu verifikasi admin.', $html);

        $this->assertStringContainsString('<svg', $html);
        $this->assertStringContainsString('src="/images/tidak-ada.webp"', $html);
        $this->assertStringContainsString('onerror="this.remove()"', $html);
        $this->assertStringContainsString('alt="Contoh foto yang gagal dimuat"', $html);
    }
}
