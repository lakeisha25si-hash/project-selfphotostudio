@extends('layouts.admin')

@section('title', 'Pengaturan')
@section('heading', 'Pengaturan Studio')

@php
    $settingValue = static function (string $key, string $default = '') use ($settings): string {
        return (string) old($key, data_get($settings ?? [], $key, $default));
    };
@endphp

@section('content')
    <div class="mx-auto max-w-4xl space-y-6">
        <div class="flex flex-col gap-1">
            <p class="text-sm text-ink-soft">
                Kelola identitas brand, informasi operasional studio, koordinasi WhatsApp, dan detail rekening transfer bank.
            </p>
        </div>

        @if ($errors->any())
            <x-alert type="error">
                <p class="font-semibold">Terdapat kesalahan pada isian pengaturan:</p>
                <ul class="mt-1 list-disc space-y-0.5 pl-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-6" data-loading>
            @csrf
            @method('PUT')

            {{-- 1. Identitas Brand --}}
            <x-card class="space-y-5">
                <div class="border-b border-cream-deep pb-4">
                    <h2 class="text-sub font-bold text-ink">Identitas Brand</h2>
                    <p class="mt-1 text-xs text-ink-soft">
                        Nama dan tagline resmi yang ditampilkan di seluruh situs pelanggan maupun panel admin.
                    </p>
                </div>

                <div class="rounded-xl border border-rose bg-rose/50 px-4 py-3 text-xs text-ink">
                    <span class="font-semibold">Info:</span>
                    Perubahan nama brand langsung tampil di Navbar, Logo, Footer, Judul Halaman, dan Panel Admin setelah disimpan.
                </div>

                <div class="grid gap-5">
                    <x-field
                        name="brand_name"
                        label="Nama Brand"
                        :value="$settingValue('brand_name', config('app.name'))"
                        placeholder="Contoh: KOKOROOM"
                        required
                        minlength="2"
                        maxlength="60"
                    />

                    @php
                        $taglineError = $errors->first('brand_tagline');
                    @endphp
                    <div class="field">
                        <label for="default-brand_tagline" class="field-label">Tagline Brand</label>
                        <textarea
                            id="default-brand_tagline"
                            name="brand_tagline"
                            rows="2"
                            maxlength="160"
                            placeholder="Atur pose sendiri. Foto sendiri. Pesan sesi di studio atau minta kami membawa perlengkapan ke rumahmu."
                            @class(['field-input', 'field-input-error' => (bool) $taglineError])
                            @if ($taglineError) aria-invalid="true" aria-describedby="default-brand_tagline-hint default-brand_tagline-error" @else aria-describedby="default-brand_tagline-hint" @endif
                        >{{ $settingValue('brand_tagline') }}</textarea>
                        <p id="default-brand_tagline-hint" class="field-hint">Tampil pada footer situs publik sebagai deskripsi singkat layanan (maks. 160 karakter).</p>
                        @if ($taglineError)
                            <p id="default-brand_tagline-error" class="field-error" role="alert">{{ $taglineError }}</p>
                        @endif
                    </div>
                </div>
            </x-card>

            {{-- 2. Operasional Studio & Koordinasi WhatsApp --}}
            <x-card class="space-y-5">
                <div class="border-b border-cream-deep pb-4">
                    <h2 class="text-sub font-bold text-ink">Operasional Studio &amp; Koordinasi WhatsApp</h2>
                    <p class="mt-1 text-xs text-ink-soft">
                        Alamat fisik studio, kontak WhatsApp untuk koordinasi pelanggan, serta kebijakan kedatangan.
                    </p>
                </div>

                <div class="grid gap-5">
                    @php
                        $addressError = $errors->first('studio_address');
                    @endphp
                    <div class="field">
                        <label for="default-studio_address" class="field-label">Alamat Studio</label>
                        <textarea
                            id="default-studio_address"
                            name="studio_address"
                            rows="3"
                            maxlength="300"
                            placeholder="Masukkan alamat lengkap studio beserta patokan lokasi."
                            @class(['field-input', 'field-input-error' => (bool) $addressError])
                            @if ($addressError) aria-invalid="true" aria-describedby="default-studio_address-error" @endif
                        >{{ $settingValue('studio_address') }}</textarea>
                        @if ($addressError)
                            <p id="default-studio_address-error" class="field-error" role="alert">{{ $addressError }}</p>
                        @endif
                    </div>

                    <x-field
                        name="whatsapp_number"
                        label="Nomor WhatsApp"
                        type="tel"
                        :value="$settingValue('whatsapp_number')"
                        placeholder="081234567890"
                        hint="Gunakan awalan 08, 628, atau +628 (contoh: 081234567890 atau +6281234567890)."
                        maxlength="20"
                    />

                    @php
                        $policyError = $errors->first('arrival_policy');
                    @endphp
                    <div class="field">
                        <label for="default-arrival_policy" class="field-label">Kebijakan Kedatangan</label>
                        <textarea
                            id="default-arrival_policy"
                            name="arrival_policy"
                            rows="3"
                            maxlength="500"
                            placeholder="Contoh: Harap hadir 10 menit sebelum sesi dimulai. Keterlambatan tidak menambah durasi sesi."
                            @class(['field-input', 'field-input-error' => (bool) $policyError])
                            @if ($policyError) aria-invalid="true" aria-describedby="default-arrival_policy-hint default-arrival_policy-error" @else aria-describedby="default-arrival_policy-hint" @endif
                        >{{ $settingValue('arrival_policy') }}</textarea>
                        <p id="default-arrival_policy-hint" class="field-hint">Ditampilkan sebagai pengingat kepada pelanggan pada ringkasan atau instruksi reservasi.</p>
                        @if ($policyError)
                            <p id="default-arrival_policy-error" class="field-error" role="alert">{{ $policyError }}</p>
                        @endif
                    </div>
                </div>
            </x-card>

            {{-- 3. Rekening Transfer Bank --}}
            <x-card class="space-y-5">
                <div class="border-b border-cream-deep pb-4">
                    <h2 class="text-sub font-bold text-ink">Rekening Transfer Bank</h2>
                    <p class="mt-1 text-xs text-ink-soft">
                        Detail rekening tujuan pembayaran transfer bank yang ditampilkan saat pelanggan membuat reservasi.
                    </p>
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <x-field
                        name="bank_name"
                        label="Nama Bank"
                        :value="$settingValue('bank_name')"
                        placeholder="Contoh: BCA / Mandiri / BNI"
                        maxlength="80"
                    />

                    <x-field
                        name="bank_account_number"
                        label="Nomor Rekening"
                        :value="$settingValue('bank_account_number')"
                        placeholder="Contoh: 1234567890"
                        maxlength="50"
                    />

                    <div class="sm:col-span-2">
                        <x-field
                            name="bank_account_name"
                            label="Nama Pemilik Rekening"
                            :value="$settingValue('bank_account_name')"
                            placeholder="Contoh: KOKOROOM Self Photo Studio"
                            maxlength="100"
                        />
                    </div>
                </div>
            </x-card>

            <div class="flex flex-wrap items-center justify-end gap-3 pt-2">
                <x-button :href="route('admin.dashboard')" variant="ghost">Batal</x-button>
                <x-button type="submit" variant="primary" data-loading-text="Menyimpan...">Simpan Pengaturan</x-button>
            </div>
        </form>
    </div>
@endsection
