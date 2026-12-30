<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePublicTestimonialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'author_name' => $this->user() === null
                ? ['required', 'string', 'min:2', 'max:120']
                : ['nullable', 'string', 'min:2', 'max:120'],
            'author_email' => ['nullable', 'email', 'max:150'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['required', 'string', 'min:5', 'max:1000'],
            'criticism' => ['nullable', 'string', 'max:1000'],
            'suggestion' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'author_name' => 'nama',
            'author_email' => 'email',
            'rating' => 'penilaian',
            'comment' => 'ulasan',
            'criticism' => 'kritik',
            'suggestion' => 'saran',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'author_name.required' => 'Nama wajib diisi.',
            'author_name.min' => 'Nama minimal :min karakter.',
            'author_name.max' => 'Nama maksimal :max karakter.',
            'author_email.email' => 'Format email tidak valid.',
            'author_email.max' => 'Email maksimal :max karakter.',
            'rating.required' => 'Silakan pilih jumlah bintang penilaian.',
            'rating.integer' => 'Penilaian harus berupa angka bulat.',
            'rating.min' => 'Penilaian minimal :min bintang.',
            'rating.max' => 'Penilaian maksimal :max bintang.',
            'comment.required' => 'Ulasan wajib diisi.',
            'comment.min' => 'Ulasan minimal :min karakter.',
            'comment.max' => 'Ulasan maksimal :max karakter.',
            'criticism.max' => 'Kritik maksimal :max karakter.',
            'suggestion.max' => 'Saran maksimal :max karakter.',
        ];
    }
}
