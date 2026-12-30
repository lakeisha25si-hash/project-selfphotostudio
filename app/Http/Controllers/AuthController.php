<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.access', ['active' => 'login']);
    }

    public function showRegister(): View
    {
        return view('auth.access', ['active' => 'register']);
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->only('email', 'password');

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau kata sandi tidak sesuai.'], 'login');
        }

        $request->session()->regenerate();

        /** @var User $user */
        $user = $request->user();

        return redirect()
            ->intended($this->homeFor($user))
            ->with('success', 'Selamat datang kembali, '.$user->name.'.');
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        // Kolom role tidak fillable, jadi akun baru selalu menjadi pelanggan (default database).
        $user = User::create($request->validated());

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('home')
            ->with('success', 'Akun berhasil dibuat. Selamat datang di '.Setting::brandName().'!');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('home')
            ->with('success', 'Kamu sudah keluar.');
    }

    private function homeFor(User $user): string
    {
        return $user->isAdmin() ? route('admin.dashboard') : route('home');
    }
}
