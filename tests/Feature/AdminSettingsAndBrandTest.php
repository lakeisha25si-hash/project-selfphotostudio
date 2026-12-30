<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminSettingsAndBrandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('selfphotostudio_test', DB::connection()->getDatabaseName());
        Setting::clearCache();
    }

    public function test_nama_brand_bawaan_adalah_kokoroom_dan_tidak_ada_teks_bingkai_di_beranda(): void
    {
        $home = $this->get(route('home'));
        $home->assertOk();
        $home->assertSee('KOKOROOM');
        $home->assertDontSee('Bingkai', false);

        $login = $this->get(route('login'));
        $login->assertOk();
        $login->assertSee('KOKOROOM');

        $admin = $this->createAdmin();
        $dashboard = $this->actingAs($admin)->get(route('admin.dashboard'));
        $dashboard->assertOk();
        $dashboard->assertSee('KOKOROOM');
        $dashboard->assertSee('Pengaturan');
    }

    public function test_pelanggan_non_admin_menerima_403_pada_halaman_dan_aksi_pengaturan(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get(route('admin.settings.edit'))
            ->assertForbidden();

        $this->actingAs($customer)
            ->put(route('admin.settings.update'), [
                'brand_name' => 'Brand Palsu',
            ])
            ->assertForbidden();

        $this->assertSame('KOKOROOM', Setting::brandName());
    }

    public function test_admin_dapat_memperbarui_nama_brand_dan_pengaturan_studio_secara_terpusat(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('Identitas Brand')
            ->assertSee('KOKOROOM');

        $response = $this->actingAs($admin)->put(route('admin.settings.update'), [
            'brand_name' => 'LUMIERE ROOM',
            'brand_tagline' => 'Studio self photo hangat untuk momen manismu.',
            'studio_address' => 'Jl. Melati No. 88, Pekanbaru',
            'whatsapp_number' => '0812-3456-7890',
            'arrival_policy' => 'Wajib datang 15 menit sebelum jadwal booking.',
            'bank_name' => 'BCA',
            'bank_account_name' => 'Lumiere Studio',
            'bank_account_number' => '1234567890',
        ]);

        $response->assertRedirect(route('admin.settings.edit'));
        $response->assertSessionHas('success', 'Pengaturan brand dan studio berhasil disimpan.');

        $this->assertSame('LUMIERE ROOM', Setting::brandName());
        $this->assertSame('Studio self photo hangat untuk momen manismu.', Setting::brandTagline());
        $this->assertSame('Jl. Melati No. 88, Pekanbaru', Setting::studioAddress());
        $this->assertSame('081234567890', Setting::whatsappNumber());
        $this->assertSame('Wajib datang 15 menit sebelum jadwal booking.', Setting::arrivalPolicy());
        $this->assertSame([
            'bank_name' => 'BCA',
            'bank_account_name' => 'Lumiere Studio',
            'bank_account_number' => '1234567890',
        ], Setting::bankInfo());

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('LUMIERE ROOM')
            ->assertSee('Studio self photo hangat untuk momen manismu.');

        auth()->logout();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('LUMIERE ROOM');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('LUMIERE ROOM');
    }

    public function test_validasi_menolak_nama_brand_kosong_dan_nomor_whatsapp_tidak_valid(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->put(route('admin.settings.update'), [
            'brand_name' => '',
            'whatsapp_number' => '12345',
        ]);

        $response->assertSessionHasErrors(['brand_name', 'whatsapp_number']);
        $this->assertSame('KOKOROOM', Setting::brandName());
    }

    private function createAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->role = UserRole::Admin;
        $admin->save();

        return $admin;
    }
}
