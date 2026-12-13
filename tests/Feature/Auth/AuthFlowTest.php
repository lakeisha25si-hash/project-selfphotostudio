<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('selfphotostudio_test', DB::connection()->getDatabaseName());
    }

    public function test_halaman_masuk_dan_daftar_mengembalikan_200_dengan_kartu_aktif_yang_sesuai(): void
    {
        $loginResponse = $this->get(route('login'));

        $loginResponse->assertOk();
        $loginResponse->assertViewIs('auth.access');
        $loginResponse->assertViewHas('active', 'login');
        $this->assertSame(['Masuk'], $this->featuredCardHeadings($loginResponse->getContent()));

        $registerResponse = $this->get(route('register'));

        $registerResponse->assertOk();
        $registerResponse->assertViewIs('auth.access');
        $registerResponse->assertViewHas('active', 'register');
        $this->assertSame(['Daftar akun'], $this->featuredCardHeadings($registerResponse->getContent()));
    }

    public function test_registrasi_dengan_input_kosong_gagal_pada_error_bag_register_dengan_pesan_bahasa_indonesia(): void
    {
        $response = $this->from(route('register'))->post(route('register.store'), []);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrorsIn('register', [
            'name' => 'nama lengkap wajib diisi.',
            'email' => 'email wajib diisi.',
            'phone' => 'nomor WhatsApp wajib diisi.',
            'password' => 'kata sandi wajib diisi.',
        ]);
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registrasi_gagal_bila_format_nomor_whatsapp_salah(): void
    {
        $response = $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'phone' => '12345',
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrorsIn('register', [
            'phone' => 'Format nomor WhatsApp tidak valid. Contoh: 081234567890.',
        ]);
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registrasi_gagal_bila_kata_sandi_kurang_dari_delapan_karakter(): void
    {
        $response = $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'phone' => '081234567890',
            'password' => '1234567',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrorsIn('register', [
            'password' => 'kata sandi harus terdiri dari minimal 8 karakter.',
        ]);
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registrasi_gagal_bila_email_sudah_terdaftar(): void
    {
        User::factory()->create([
            'email' => 'budi@example.com',
        ]);

        $response = $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Budi Lain',
            'email' => 'budi@example.com',
            'phone' => '081234567890',
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrorsIn('register', [
            'email' => 'Email ini sudah terdaftar. Silakan masuk.',
        ]);
        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_registrasi_valid_menormalisasi_nomor_wa_menetapkan_role_customer_dan_langsung_login(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Siti Aminah',
            'email' => 'siti@example.com',
            'phone' => '0812-3456-7890',
            'password' => 'rahasia123',
            'role' => 'admin',
        ]);

        $response->assertRedirect(route('home'));
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success');

        $user = User::where('email', 'siti@example.com')->firstOrFail();

        $this->assertSame('081234567890', $user->phone);
        $this->assertSame(UserRole::Customer, $user->fresh()->role);
        $this->assertTrue($user->fresh()->isCustomer());
        $this->assertFalse($user->fresh()->isAdmin());
        $this->assertAuthenticatedAs($user);
    }

    public function test_registrasi_valid_menormalisasi_spasi_pada_nomor_whatsapp(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Dewi Lestari',
            'email' => 'dewi@example.com',
            'phone' => '0812 3456 7890',
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect(route('home'));
        $response->assertSessionHasNoErrors();

        $user = User::where('email', 'dewi@example.com')->firstOrFail();

        $this->assertSame('081234567890', $user->phone);
        $this->assertSame(UserRole::Customer, $user->fresh()->role);
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_dengan_kata_sandi_salah_gagal_pada_error_bag_login_dan_menyimpan_old_email(): void
    {
        User::factory()->create([
            'email' => 'pelanggan@example.com',
            'password' => 'rahasia123',
        ]);

        $response = $this->from(route('login'))->post(route('login.attempt'), [
            'email' => 'pelanggan@example.com',
            'password' => 'kata-sandi-salah',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrorsIn('login', [
            'email' => 'Email atau kata sandi tidak sesuai.',
        ]);
        $this->assertSame('pelanggan@example.com', session()->getOldInput('email'));
        $this->assertNull(session()->getOldInput('password'));
        $this->assertGuest();
    }

    public function test_login_valid_sebagai_customer_redirect_ke_beranda(): void
    {
        $customer = User::factory()->create([
            'email' => 'customer@example.com',
            'password' => 'rahasia123',
        ]);

        $this->assertSame(UserRole::Customer, $customer->fresh()->role);

        $response = $this->post(route('login.attempt'), [
            'email' => 'customer@example.com',
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($customer);
    }

    public function test_login_valid_sebagai_admin_redirect_ke_dashboard_admin(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'rahasia123',
        ]);
        $admin->role = UserRole::Admin;
        $admin->save();

        $response = $this->post(route('login.attempt'), [
            'email' => 'admin@example.com',
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_rate_limit_pada_post_masuk_mengembalikan_429_pada_percobaan_ketujuh(): void
    {
        User::factory()->create([
            'email' => 'pelanggan@example.com',
            'password' => 'rahasia123',
        ]);

        for ($attempt = 1; $attempt <= 6; $attempt++) {
            $response = $this->from(route('login'))->post(route('login.attempt'), [
                'email' => 'pelanggan@example.com',
                'password' => 'salah-terus',
            ]);

            $response->assertRedirect(route('login'));
        }

        $blockedResponse = $this->from(route('login'))->post(route('login.attempt'), [
            'email' => 'pelanggan@example.com',
            'password' => 'salah-terus',
        ]);

        $blockedResponse->assertTooManyRequests();
        $blockedResponse->assertSee('Terlalu banyak percobaan');
    }

    public function test_logout_mengeluarkan_sesi_pengguna_dan_redirect_ke_beranda(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect(route('home'));
        $response->assertSessionHas('success', 'Kamu sudah keluar.');
        $this->assertGuest();
    }

    /**
     * Ambil teks heading di dalam kartu yang memiliki kelas `card-featured`.
     *
     * @return array<int, string>
     */
    private function featuredCardHeadings(string $html): array
    {
        $previous = libxml_use_internal_errors(true);

        $dom = new DOMDocument;
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new DOMXPath($dom);
        $nodes = $xpath->query("//div[contains(concat(' ', normalize-space(@class), ' '), ' card-featured ')]//h2");

        $headings = [];

        if ($nodes !== false) {
            foreach ($nodes as $node) {
                $headings[] = trim($node->textContent);
            }
        }

        return $headings;
    }
}
