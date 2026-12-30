<?php

namespace App\Http\Requests\Reservation;

use App\Enums\PaymentMethod;
use App\Enums\ServiceType;
use App\Models\Package;
use App\Models\Schedule;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreReservationRequest extends FormRequest
{
    private Package|false|null $resolvedPackage = false;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $isGuest = $this->user() === null;

        $requiresProof = in_array(
            $this->input('payment_method'),
            [PaymentMethod::Transfer->value, PaymentMethod::Qris->value],
            true,
        );

        $requiresLocation = $this->selectedPackage()?->service?->type === ServiceType::OnDemand;
        $zoneKeys = array_keys(config('transport.zones', []));

        return [
            'customer_name' => $isGuest
                ? ['required', 'string', 'min:2', 'max:120']
                : ['nullable', 'string', 'min:2', 'max:120'],
            'customer_email' => $isGuest
                ? ['required', 'email', 'max:150']
                : ['nullable', 'email', 'max:150'],
            'customer_phone' => $isGuest
                ? ['required', 'string', 'min:8', 'max:30', 'regex:/^[0-9+\-\s()]+$/']
                : ['nullable', 'string', 'min:8', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'package_id' => ['required', 'integer', 'exists:packages,id'],
            'schedule_id' => ['required', 'integer', 'exists:schedules,id'],
            'customer_note' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['required', 'string', Rule::enum(PaymentMethod::class)],
            'proof_file' => [
                Rule::requiredIf($requiresProof),
                'nullable',
                'file',
                'mimes:jpg,jpeg,png',
                'max:2048',
            ],
            'address' => $requiresLocation
                ? ['required', 'string', 'min:10', 'max:500']
                : ['nullable', 'string', 'max:500'],
            'district' => $requiresLocation
                ? ['required', 'string', Rule::in($zoneKeys)]
                : ['nullable', 'string', Rule::in($zoneKeys)],
            'setup_note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Validasi lanjutan untuk memastikan paket/layanan aktif serta kecocokan dan ketersediaan slot.
     *
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $package = ! $validator->errors()->has('package_id')
                    ? $this->selectedPackage()
                    : null;

                if ($package !== null && (! $package->is_active || ! $package->service?->is_active)) {
                    $validator->errors()->add(
                        'package_id',
                        'Paket atau layanan yang dipilih sedang tidak aktif.',
                    );
                }

                if ($validator->errors()->has('schedule_id')) {
                    return;
                }

                $scheduleId = $this->input('schedule_id');

                if (! is_numeric($scheduleId)) {
                    return;
                }

                $schedule = Schedule::query()
                    ->with('activeReservation')
                    ->find((int) $scheduleId);

                if ($schedule === null) {
                    return;
                }

                if ($package !== null && $schedule->service_id !== $package->service_id) {
                    $validator->errors()->add(
                        'schedule_id',
                        'Slot jadwal yang dipilih tidak sesuai dengan layanan pada paket.',
                    );
                }

                $scheduleDate = $schedule->date->toDateString();
                $today = today()->toDateString();

                if (
                    $scheduleDate < $today
                    || ($scheduleDate === $today && $schedule->start_time <= now()->format('H:i:s'))
                ) {
                    $validator->errors()->add(
                        'schedule_id',
                        'Slot jadwal yang dipilih sudah melewati waktu pemesanan.',
                    );
                }

                if (! $schedule->is_available || $schedule->activeReservation !== null) {
                    $validator->errors()->add(
                        'schedule_id',
                        'Slot jadwal yang dipilih sudah tidak tersedia.',
                    );
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'customer_name' => 'nama lengkap',
            'customer_email' => 'alamat email',
            'customer_phone' => 'nomor telepon/WhatsApp',
            'package_id' => 'paket',
            'schedule_id' => 'jadwal',
            'customer_note' => 'catatan',
            'payment_method' => 'metode pembayaran',
            'proof_file' => 'bukti pembayaran',
            'address' => 'alamat lengkap',
            'district' => 'zona jarak',
            'setup_note' => 'catatan persiapan lokasi',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'customer_name.required' => 'Nama lengkap wajib diisi.',
            'customer_name.min' => 'Nama lengkap minimal :min karakter.',
            'customer_name.max' => 'Nama lengkap maksimal :max karakter.',
            'customer_email.required' => 'Alamat email wajib diisi.',
            'customer_email.email' => 'Format alamat email tidak valid.',
            'customer_email.max' => 'Alamat email maksimal :max karakter.',
            'customer_phone.required' => 'Nomor telepon/WhatsApp wajib diisi.',
            'customer_phone.min' => 'Nomor telepon/WhatsApp minimal :min karakter.',
            'customer_phone.max' => 'Nomor telepon/WhatsApp maksimal :max karakter.',
            'customer_phone.regex' => 'Nomor telepon/WhatsApp hanya boleh berisi angka, spasi, +, -, atau tanda kurung.',
            'package_id.required' => 'Silakan pilih paket sesi terlebih dahulu.',
            'package_id.integer' => 'Paket yang dipilih tidak valid.',
            'package_id.exists' => 'Paket yang dipilih tidak ditemukan.',
            'schedule_id.required' => 'Silakan pilih slot jam terlebih dahulu.',
            'schedule_id.integer' => 'Slot jadwal yang dipilih tidak valid.',
            'schedule_id.exists' => 'Slot jadwal yang dipilih tidak ditemukan.',
            'customer_note.max' => 'Catatan maksimal :max karakter.',
            'payment_method.required' => 'Silakan pilih metode pembayaran.',
            'payment_method.enum' => 'Metode pembayaran yang dipilih tidak valid.',
            'proof_file.required' => 'Bukti pembayaran wajib diunggah untuk metode Transfer Bank atau QRIS.',
            'proof_file.file' => 'Bukti pembayaran harus berupa berkas yang valid.',
            'proof_file.mimes' => 'Bukti pembayaran harus berupa gambar JPG, JPEG, atau PNG.',
            'proof_file.max' => 'Ukuran bukti pembayaran maksimal 2 MB.',
            'address.required' => 'Alamat lengkap wajib diisi untuk layanan On-Demand ke Rumah.',
            'address.min' => 'Alamat lengkap minimal :min karakter.',
            'address.max' => 'Alamat lengkap maksimal :max karakter.',
            'district.required' => 'Zona jarak wajib dipilih untuk layanan On-Demand ke Rumah.',
            'district.in' => 'Zona jarak yang dipilih tidak valid.',
            'setup_note.max' => 'Catatan persiapan lokasi maksimal :max karakter.',
        ];
    }

    /**
     * Muat paket yang dipilih beserta relasi layanannya sekali per request.
     */
    private function selectedPackage(): ?Package
    {
        if ($this->resolvedPackage !== false) {
            return $this->resolvedPackage;
        }

        $packageId = $this->input('package_id');

        if (! is_numeric($packageId)) {
            return $this->resolvedPackage = null;
        }

        return $this->resolvedPackage = Package::query()
            ->with('service')
            ->find((int) $packageId);
    }
}
