<?php

namespace App\Http\Requests\Reservation;

use App\Models\Reservation;
use Illuminate\Foundation\Http\FormRequest;

class StoreTestimonialRequest extends FormRequest
{
    public function authorize(): bool
    {
        $reservation = $this->route('reservation');

        return $this->user() !== null
            && $reservation instanceof Reservation
            && $this->user()->can('createTestimonial', $reservation);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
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
            'rating.required' => 'Silakan pilih jumlah bintang penilaian.',
            'rating.integer' => 'Penilaian harus berupa angka bulat.',
            'rating.min' => 'Penilaian minimal :min bintang.',
            'rating.max' => 'Penilaian maksimal :max bintang.',
            'comment.max' => 'Ulasan maksimal :max karakter.',
            'criticism.max' => 'Kritik maksimal :max karakter.',
            'suggestion.max' => 'Saran maksimal :max karakter.',
        ];
    }
}
