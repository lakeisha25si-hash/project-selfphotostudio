@extends('layouts.app')

@section('title', $active === 'login' ? 'Masuk' : 'Daftar')

@section('content')
    <section class="mx-auto max-w-5xl px-4 py-12 sm:px-6">
        <h1 class="sr-only">Masuk atau daftar akun</h1>

        <div class="grid gap-6 md:grid-cols-2">
            <x-card :featured="$active === 'login'" class="reveal">
                <h2 class="text-heading font-bold">Masuk</h2>
                <p class="mt-1 text-sm text-ink-soft">Masuk untuk memesan sesi dan melihat riwayat reservasi.</p>

                <form method="POST" action="{{ route('login.attempt') }}" class="mt-6 space-y-4" data-loading>
                    @csrf

                    <x-field
                        name="email"
                        label="Email"
                        type="email"
                        bag="login"
                        :value="$active === 'login' ? old('email') : ''"
                        autocomplete="email"
                        required
                    />

                    <x-field
                        name="password"
                        label="Kata sandi"
                        type="password"
                        bag="login"
                        autocomplete="current-password"
                        required
                    />

                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" name="remember" value="1" class="size-4 accent-sage-deep">
                        Ingat saya
                    </label>

                    <x-button type="submit" class="w-full" data-loading-text="Memproses...">Masuk</x-button>
                </form>
            </x-card>

            <x-card :featured="$active === 'register'" class="reveal">
                <h2 class="text-heading font-bold">Daftar akun</h2>
                <p class="mt-1 text-sm text-ink-soft">Belum punya akun? Daftar untuk mulai memesan sesi foto.</p>

                <form method="POST" action="{{ route('register.store') }}" class="mt-6 space-y-4" data-loading>
                    @csrf

                    <x-field
                        name="name"
                        label="Nama lengkap"
                        bag="register"
                        :value="$active === 'register' ? old('name') : ''"
                        autocomplete="name"
                        required
                    />

                    <x-field
                        name="email"
                        label="Email"
                        type="email"
                        bag="register"
                        :value="$active === 'register' ? old('email') : ''"
                        autocomplete="email"
                        required
                    />

                    <x-field
                        name="phone"
                        label="Nomor WhatsApp"
                        type="tel"
                        bag="register"
                        :value="$active === 'register' ? old('phone') : ''"
                        hint="Contoh: 081234567890"
                        autocomplete="tel"
                        required
                    />

                    <x-field
                        name="password"
                        label="Kata sandi"
                        type="password"
                        bag="register"
                        hint="Minimal 8 karakter."
                        autocomplete="new-password"
                        required
                    />

                    <x-button type="submit" variant="dark" class="w-full" data-loading-text="Membuat akun...">Buat akun</x-button>
                </form>
            </x-card>
        </div>
    </section>
@endsection
