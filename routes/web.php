<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GalleryController as AdminGalleryController;
use App\Http\Controllers\Admin\PackageController as AdminPackageController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\ReservationController as AdminReservationController;
use App\Http\Controllers\Admin\ScheduleController as AdminScheduleController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Admin\TestimonialController as AdminTestimonialController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\TestimonialController;
use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Publik
|--------------------------------------------------------------------------
*/

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/layanan', [ServiceController::class, 'index'])->name('services.index');
Route::get('/galeri', [GalleryController::class, 'index'])->name('gallery.index');
Route::get('/ulasan', [TestimonialController::class, 'index'])->name('testimonials.index');
Route::post('/ulasan', [TestimonialController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('testimonials.store');

Route::get('/reservasi/buat', [ReservationController::class, 'create'])->name('reservations.create');
Route::get('/reservasi/slot', [ReservationController::class, 'availableSlots'])->name('reservations.slots');
Route::post('/reservasi', [ReservationController::class, 'store'])
    ->middleware('throttle:15,1')
    ->name('reservations.store');

Route::get('/lacak', [ReservationController::class, 'showTrackForm'])->name('reservations.track');
Route::post('/lacak', [ReservationController::class, 'lookupTrack'])
    ->middleware('throttle:10,1')
    ->name('reservations.track.lookup');
Route::get('/lacak/{token}', [ReservationController::class, 'showTracked'])->name('reservations.track.show');
Route::post('/lacak/{token}/bukti', [ReservationController::class, 'storeTrackedPaymentProof'])
    ->middleware('throttle:10,1')
    ->name('reservations.track.payment-proof.store');
Route::post('/lacak/{token}/konfirmasi-simulasi', [ReservationController::class, 'simulatePayment'])
    ->middleware('throttle:10,1')
    ->name('reservations.payment.simulate');
Route::get('/hasil-foto/{reservation}/{result}', [ReservationController::class, 'downloadResultFile'])
    ->name('reservations.results.download');

/*
|--------------------------------------------------------------------------
| Autentikasi
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])
        ->middleware('throttle:6,1')
        ->name('login.attempt');

    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])
        ->middleware('throttle:10,1')
        ->name('register.store');
});

Route::post('/keluar', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Pelanggan (Reservasi)
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    Route::get('/reservasi', [ReservationController::class, 'index'])->name('reservations.index');
    Route::post('/reservasi/{reservation}/bukti', [ReservationController::class, 'storePaymentProof'])->name('reservations.payment-proof.store');
    Route::get('/reservasi/{reservation}/bukti/{payment}', [ReservationController::class, 'showPaymentProof'])->name('reservations.payment-proof.show');
    Route::post('/reservasi/{reservation}/ulasan', [ReservationController::class, 'storeTestimonial'])->name('reservations.testimonial.store');
});

/*
|--------------------------------------------------------------------------
| Admin
|--------------------------------------------------------------------------
*/

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', EnsureUserIsAdmin::class])
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/reservasi', [AdminReservationController::class, 'index'])->name('reservations.index');
        Route::patch('/reservasi/{reservation}/konfirmasi', [AdminReservationController::class, 'confirm'])->name('reservations.confirm');
        Route::patch('/reservasi/{reservation}/tolak', [AdminReservationController::class, 'cancel'])->name('reservations.cancel');
        Route::patch('/reservasi/{reservation}/selesai', [AdminReservationController::class, 'complete'])->name('reservations.complete');
        Route::patch('/pembayaran/{payment}/verifikasi', [AdminReservationController::class, 'verifyPayment'])->name('payments.verify');
        Route::post('/reservasi/{reservation}/hasil-foto', [AdminReservationController::class, 'storeResults'])->name('reservations.results.store');
        Route::delete('/reservasi/{reservation}/hasil-foto/{result}', [AdminReservationController::class, 'destroyResult'])->name('reservations.results.destroy');
        Route::post('/reservasi/{reservation}/kirim-hasil-email', [AdminReservationController::class, 'sendResultsEmail'])->name('reservations.results.notify-email');
        Route::post('/reservasi/{reservation}/kirim-pengingat', [AdminReservationController::class, 'sendStudioReminder'])->name('reservations.reminder.send');

        Route::get('/jadwal', [AdminScheduleController::class, 'index'])->name('schedules.index');
        Route::post('/jadwal', [AdminScheduleController::class, 'store'])->name('schedules.store');
        Route::patch('/jadwal/{schedule}/toggle', [AdminScheduleController::class, 'toggle'])->name('schedules.toggle');
        Route::delete('/jadwal/{schedule}', [AdminScheduleController::class, 'destroy'])->name('schedules.destroy');

        Route::get('/paket', [AdminPackageController::class, 'index'])->name('packages.index');
        Route::post('/layanan', [AdminPackageController::class, 'storeService'])->name('services.store');
        Route::put('/layanan/{service}', [AdminPackageController::class, 'updateService'])->name('services.update');
        Route::patch('/layanan/{service}/toggle', [AdminPackageController::class, 'toggleService'])->name('services.toggle');
        Route::delete('/layanan/{service}', [AdminPackageController::class, 'destroyService'])->name('services.destroy');
        Route::post('/paket', [AdminPackageController::class, 'storePackage'])->name('packages.store');
        Route::put('/paket/{package}', [AdminPackageController::class, 'updatePackage'])->name('packages.update');
        Route::patch('/paket/{package}/toggle', [AdminPackageController::class, 'togglePackage'])->name('packages.toggle');
        Route::delete('/paket/{package}', [AdminPackageController::class, 'destroyPackage'])->name('packages.destroy');
        Route::post('/fasilitas', [AdminPackageController::class, 'storeFacility'])->name('facilities.store');
        Route::put('/fasilitas/{facility}', [AdminPackageController::class, 'updateFacility'])->name('facilities.update');
        Route::delete('/fasilitas/{facility}', [AdminPackageController::class, 'destroyFacility'])->name('facilities.destroy');

        Route::get('/galeri', [AdminGalleryController::class, 'index'])->name('galleries.index');
        Route::post('/galeri', [AdminGalleryController::class, 'store'])->name('galleries.store');
        Route::put('/galeri/{gallery}', [AdminGalleryController::class, 'update'])->name('galleries.update');
        Route::patch('/galeri/{gallery}/toggle', [AdminGalleryController::class, 'togglePublished'])->name('galleries.toggle');
        Route::delete('/galeri/{gallery}', [AdminGalleryController::class, 'destroy'])->name('galleries.destroy');
        Route::delete('/galeri-dummy/hapus-semua', [AdminGalleryController::class, 'destroyAllDummy'])->name('galleries.dummy.destroy');
        Route::post('/galeri/{gallery}/foto', [AdminGalleryController::class, 'storeImages'])->name('galleries.images.store');
        Route::delete('/galeri/foto/{image}', [AdminGalleryController::class, 'destroyImage'])->name('galleries.images.destroy');

        Route::get('/testimoni', [AdminTestimonialController::class, 'index'])->name('testimonials.index');
        Route::patch('/testimoni/{testimonial}/toggle', [AdminTestimonialController::class, 'toggle'])->name('testimonials.toggle');
        Route::delete('/testimoni/{testimonial}', [AdminTestimonialController::class, 'destroy'])->name('testimonials.destroy');
        Route::delete('/testimoni-dummy/hapus-semua', [AdminTestimonialController::class, 'destroyAllDummy'])->name('testimonials.dummy.destroy');

        Route::get('/laporan', [AdminReportController::class, 'index'])->name('reports.index');

        Route::get('/pengaturan', [AdminSettingController::class, 'edit'])->name('settings.edit');
        Route::put('/pengaturan', [AdminSettingController::class, 'update'])->name('settings.update');
    });

/*
|--------------------------------------------------------------------------
| Panduan gaya (hanya di lingkungan lokal)
|--------------------------------------------------------------------------
*/

if (app()->environment('local')) {
    Route::view('/_ui', 'ui')->name('ui');
}
