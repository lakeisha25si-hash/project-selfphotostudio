<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ReservationController as AdminReservationController;
use App\Http\Controllers\Admin\ScheduleController as AdminScheduleController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\ServiceController;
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
    Route::get('/reservasi/buat', [ReservationController::class, 'create'])->name('reservations.create');
    Route::get('/reservasi/slot', [ReservationController::class, 'availableSlots'])->name('reservations.slots');
    Route::post('/reservasi', [ReservationController::class, 'store'])->name('reservations.store');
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

        Route::get('/jadwal', [AdminScheduleController::class, 'index'])->name('schedules.index');
        Route::post('/jadwal', [AdminScheduleController::class, 'store'])->name('schedules.store');
        Route::patch('/jadwal/{schedule}/toggle', [AdminScheduleController::class, 'toggle'])->name('schedules.toggle');
        Route::delete('/jadwal/{schedule}', [AdminScheduleController::class, 'destroy'])->name('schedules.destroy');
    });

/*
|--------------------------------------------------------------------------
| Panduan gaya (hanya di lingkungan lokal)
|--------------------------------------------------------------------------
*/

if (app()->environment('local')) {
    Route::view('/_ui', 'ui')->name('ui');
}
