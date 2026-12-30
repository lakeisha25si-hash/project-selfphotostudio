<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Rapikan nomor WhatsApp sebelum divalidasi; nilai kosong dijadikan null.
     */
    protected function prepareForValidation(): void
    {
        $whatsapp = $this->input('whatsapp_number');

        if (is_scalar($whatsapp)) {
            $cleaned = preg_replace('/[\s\-().]/', '', (string) $whatsapp) ?? '';

            $this->merge([
                'whatsapp_number' => $cleaned !== '' ? $cleaned : null,
            ]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'brand_name' => ['required', 'string', 'min:2', 'max:60'],
            'brand_tagline' => ['nullable', 'string', 'max:160'],
            'studio_address' => ['nullable', 'string', 'max:300'],
            'whatsapp_number' => ['nullable', 'regex:/^(\+62|62|0)8[0-9]{8,12}$/'],
            'arrival_policy' => ['nullable', 'string', 'max:500'],
            'bank_name' => ['nullable', 'string', 'max:80'],
            'bank_account_name' => ['nullable', 'string', 'max:100'],
            'bank_account_number' => ['nullable', 'string', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'brand_name' => 'nama brand',
            'brand_tagline' => 'tagline brand',
            'studio_address' => 'alamat studio',
            'whatsapp_number' => 'nomor WhatsApp',
            'arrival_policy' => 'kebijakan kedatangan',
            'bank_name' => 'nama bank',
            'bank_account_name' => 'nama pemilik rekening',
            'bank_account_number' => 'nomor rekening',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'brand_name.required' => 'Nama brand wajib diisi.',
            'brand_name.string' => 'Nama brand harus berupa teks.',
            'brand_name.min' => 'Nama brand minimal 2 karakter.',
            'brand_name.max' => 'Nama brand maksimal 60 karakter.',
            'brand_tagline.string' => 'Tagline brand harus berupa teks.',
            'brand_tagline.max' => 'Tagline brand maksimal 160 karakter.',
            'studio_address.string' => 'Alamat studio harus berupa teks.',
            'studio_address.max' => 'Alamat studio maksimal 300 karakter.',
            'whatsapp_number.regex' => 'Format nomor WhatsApp tidak valid. Contoh: 081234567890 atau +6281234567890.',
            'arrival_policy.string' => 'Kebijakan kedatangan harus berupa teks.',
            'arrival_policy.max' => 'Kebijakan kedatangan maksimal 500 karakter.',
            'bank_name.string' => 'Nama bank harus berupa teks.',
            'bank_name.max' => 'Nama bank maksimal 80 karakter.',
            'bank_account_name.string' => 'Nama pemilik rekening harus berupa teks.',
            'bank_account_name.max' => 'Nama pemilik rekening maksimal 100 karakter.',
            'bank_account_number.string' => 'Nomor rekening harus berupa teks.',
            'bank_account_number.max' => 'Nomor rekening maksimal 50 karakter.',
        ];
    }
}
