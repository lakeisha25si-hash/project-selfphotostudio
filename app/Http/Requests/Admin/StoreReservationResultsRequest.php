<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreReservationResultsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'files' => ['required', 'array', 'min:1', 'max:10'],
            'files.*' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,zip', 'max:10240'],
            'send_email' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'files' => 'berkas hasil foto',
            'files.*' => 'berkas hasil foto',
            'send_email' => 'kirim notifikasi email',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'files.required' => 'Pilih minimal satu berkas hasil foto untuk diunggah.',
            'files.array' => 'Format unggahan berkas hasil foto tidak valid.',
            'files.min' => 'Pilih minimal :min berkas hasil foto.',
            'files.max' => 'Maksimal :max berkas hasil foto dalam sekali unggah.',
            'files.*.required' => 'Setiap berkas hasil foto wajib valid.',
            'files.*.file' => 'Item yang diunggah harus berupa berkas yang valid.',
            'files.*.mimes' => 'Berkas hasil foto harus berformat JPG, JPEG, PNG, WEBP, atau ZIP.',
            'files.*.max' => 'Ukuran setiap berkas hasil foto maksimal 10 MB.',
            'send_email.boolean' => 'Pilihan kirim notifikasi email tidak valid.',
        ];
    }
}
