<?php

namespace Tests\Feature;

use App\Enums\ReservationStatus;
use App\Enums\ServiceType;
use App\Enums\UserRole;
use App\Models\Package;
use App\Models\Reservation;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Testimonial;
use App\Models\User;
use Database\Seeders\TestimonialDummySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PublicTestimonialAndModerationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('selfphotostudio_test', DB::connection()->getDatabaseName());
    }

    public function test_testimonial_dummy_seeder_idempoten_dan_tidak_masuk_hitungan_rating_asli(): void
    {
        $this->seed(TestimonialDummySeeder::class);

        $this->assertSame(4, Testimonial::query()->count());
        $this->assertSame(4, Testimonial::query()->dummy()->count());
        $this->assertSame(4, Testimonial::query()->published()->count());
        $this->assertSame(0, Testimonial::query()->real()->count());

        // Jalankan ulang untuk memastikan tidak terjadi duplikasi.
        $this->seed(TestimonialDummySeeder::class);
        $this->assertSame(4, Testimonial::query()->count());

        // Rating asli wajib kosong (null, 0) karena hanya ada data dummy.
        $summary = Testimonial::realRatingSummary();
        $this->assertNull($summary['average']);
        $this->assertSame(0, $summary['count']);

        $this->get(route('testimonials.index'))
            ->assertOk()
            ->assertSee('Contoh Ulasan')
            ->assertSee('Belum ada rating asli terverifikasi');
    }

    public function test_pengunjung_publik_dapat_mengirim_rating_testimoni_kritik_dan_saran_untuk_dimoderasi(): void
    {
        $this->post(route('testimonials.store'), [
            'author_name' => 'Salsa Putri',
            'author_email' => 'salsa@kokoroom.test',
            'rating' => 4,
            'comment' => 'Studio sangat nyaman dan hasil cetaknya tajam!',
            'criticism' => 'Parkir motor agak terbatas saat akhir pekan.',
            'suggestion' => 'Mohon tambah pilihan backdrop warna pastel.',
        ])
            ->assertRedirect(route('testimonials.index'))
            ->assertSessionHas('success');

        $testimonial = Testimonial::query()->where('author_name', 'Salsa Putri')->firstOrFail();

        $this->assertNull($testimonial->user_id);
        $this->assertNull($testimonial->reservation_id);
        $this->assertSame('public', $testimonial->source);
        $this->assertSame('salsa@kokoroom.test', $testimonial->author_email);
        $this->assertSame(4, $testimonial->rating);
        $this->assertFalse($testimonial->is_published);
        $this->assertFalse($testimonial->is_dummy);
        $this->assertSame('Parkir motor agak terbatas saat akhir pekan.', $testimonial->criticism);
        $this->assertSame('Mohon tambah pilihan backdrop warna pastel.', $testimonial->suggestion);

        // Sebelum dimoderasi admin, ulasan belum tampil di beranda maupun /ulasan.
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Salsa Putri');

        $this->get(route('testimonials.index'))
            ->assertOk()
            ->assertDontSee('Salsa Putri');
    }

    public function test_validasi_form_ulasan_publik_menolak_data_tidak_lengkap(): void
    {
        $this->from(route('testimonials.index'))
            ->post(route('testimonials.store'), [
                'author_name' => '',
                'rating' => 6,
                'comment' => 'Ok',
            ])
            ->assertRedirect(route('testimonials.index'))
            ->assertSessionHasErrors(['author_name', 'rating', 'comment']);

        $this->assertSame(0, Testimonial::query()->count());
    }

    public function test_admin_dapat_filter_moderasi_dan_menghapus_dummy_tanpa_mengganggu_rating_asli(): void
    {
        $this->seed(TestimonialDummySeeder::class);
        $admin = $this->createAdmin();

        // Buat 1 ulasan reservasi asli (rating 5, published).
        $reservationTestimonial = $this->createReservationTestimonial(rating: 5, isPublished: true);

        // Buat 1 ulasan publik asli (rating 3, masih pending).
        $publicTestimonial = Testimonial::query()->create([
            'user_id' => null,
            'reservation_id' => null,
            'source' => 'public',
            'author_name' => 'Bagas Prakoso',
            'author_email' => 'bagas@kokoroom.test',
            'rating' => 3,
            'comment' => 'Suasana studio bagus dan ramah pemula.',
            'criticism' => 'Lampu ruang tunggu sedikit redup.',
            'suggestion' => 'Tambahkan cermin kedua di area persiapan.',
            'is_published' => false,
            'is_dummy' => false,
        ]);

        // Sebelum ulasan publik di-publish, rating asli hanya dari ulasan reservasi (5.0 / 1).
        $summaryBefore = Testimonial::realRatingSummary();
        $this->assertSame(5.0, $summaryBefore['average']);
        $this->assertSame(1, $summaryBefore['count']);

        // Filter sumber: reservation.
        $this->actingAs($admin)
            ->get(route('admin.testimonials.index', ['source' => 'reservation']))
            ->assertOk()
            ->assertSee($reservationTestimonial->user->name)
            ->assertDontSee('Bagas Prakoso');

        // Filter sumber: public.
        $this->actingAs($admin)
            ->get(route('admin.testimonials.index', ['source' => 'public']))
            ->assertOk()
            ->assertSee('Bagas Prakoso')
            ->assertSee('Lampu ruang tunggu sedikit redup.')
            ->assertSee('Tambahkan cermin kedua di area persiapan.')
            ->assertDontSee($reservationTestimonial->user->name);

        // Filter sumber: dummy.
        $this->actingAs($admin)
            ->get(route('admin.testimonials.index', ['source' => 'dummy']))
            ->assertOk()
            ->assertSee('Data Dummy')
            ->assertDontSee('Bagas Prakoso');

        // Publikasikan ulasan publik -> rating asli menjadi (5 + 3) / 2 = 4.0 dari 2 ulasan.
        $this->actingAs($admin)
            ->patch(route('admin.testimonials.toggle', $publicTestimonial))
            ->assertRedirect()
            ->assertSessionHas('success');

        $summaryAfter = Testimonial::realRatingSummary();
        $this->assertSame(4.0, $summaryAfter['average']);
        $this->assertSame(2, $summaryAfter['count']);

        $this->get(route('testimonials.index'))
            ->assertOk()
            ->assertSee('Bagas Prakoso')
            ->assertSee('Pengunjung Publik')
            ->assertSeeInOrder(['4.0', '/ 5']);

        // Hapus semua dummy -> 2 ulasan asli tetap utuh.
        $this->actingAs($admin)
            ->delete(route('admin.testimonials.dummy.destroy'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(0, Testimonial::query()->dummy()->count());
        $this->assertSame(2, Testimonial::query()->real()->count());
        $this->assertDatabaseHas('testimonials', ['id' => $reservationTestimonial->id]);
        $this->assertDatabaseHas('testimonials', ['id' => $publicTestimonial->id]);

        // Hapus ulang saat kosong -> flash info.
        $this->actingAs($admin)
            ->delete(route('admin.testimonials.dummy.destroy'))
            ->assertRedirect()
            ->assertSessionHas('info');
    }

    public function test_pengguna_non_admin_ditolak_saat_menghapus_testimoni_dummy(): void
    {
        $this->seed(TestimonialDummySeeder::class);
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->delete(route('admin.testimonials.dummy.destroy'))
            ->assertForbidden();

        $this->assertSame(4, Testimonial::query()->dummy()->count());
    }

    private function createAdmin(): User
    {
        $admin = User::factory()->create([
            'name' => 'Admin Ulasan',
            'email' => 'admin-ulasan@kokoroom.test',
        ]);
        $admin->role = UserRole::Admin;
        $admin->save();

        return $admin;
    }

    private function createReservationTestimonial(int $rating, bool $isPublished): Testimonial
    {
        $customer = User::factory()->create(['name' => 'Nadia Terverifikasi']);
        $service = Service::create([
            'name' => 'Studio Privat KOKOROOM',
            'type' => ServiceType::Studio,
            'is_active' => true,
        ]);
        $package = Package::create([
            'service_id' => $service->id,
            'name' => 'Duo Frame',
            'price' => 100000,
            'duration_minutes' => 30,
            'max_people' => 2,
            'is_active' => true,
            'is_featured' => true,
        ]);
        $schedule = Schedule::create([
            'service_id' => $service->id,
            'date' => today()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '11:30:00',
            'is_available' => false,
        ]);
        $reservation = Reservation::create([
            'code' => 'BK-777001',
            'user_id' => $customer->id,
            'package_id' => $package->id,
            'schedule_id' => $schedule->id,
            'total_price' => 100000,
            'status' => ReservationStatus::Completed,
        ]);

        return Testimonial::create([
            'user_id' => $customer->id,
            'reservation_id' => $reservation->id,
            'source' => 'reservation',
            'rating' => $rating,
            'comment' => 'Pengalaman berdua sangat berkesan dan privat.',
            'is_published' => $isPublished,
            'is_dummy' => false,
        ]);
    }
}
