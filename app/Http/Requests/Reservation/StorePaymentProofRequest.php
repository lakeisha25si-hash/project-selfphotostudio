<?php

namespace App\Http\Requests\Reservation;

use App\Enums\PaymentMethod;
use App\Models\Reservation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentProofRequest extends FormRequest
{
    public function authorize(): bool
    {
        $reservation = $this->route('reservation');

        return $this->user() !== null
            && $reservation instanceof Reservation
            && $this->user()->can('uploadPaymentProof', $reservation);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'payment_method' => ['required', 'string', Rule::enum(PaymentMethod::class)],
            'proof_file' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'payment_method' => 'metode pembayaran',
            'proof_file' => 'bukti pembayaran',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'payment_method.required' => 'Silakan pilih metode pembayaran.',
            'payment_method.enum' => 'Metode pembayaran yang dipilih tidak valid.',
            'proof_file.required' => 'Bukti pembayaran wajib diunggah.',
            'proof_file.file' => 'Bukti pembayaran harus berupa berkas yang valid.',
            'proof_file.mimes' => 'Bukti pembayaran harus berupa gambar JPG, JPEG, atau PNG.',
            'proof_file.max' => 'Ukuran bukti pembayaran maksimal 2 MB.',
        ];
    }
}
