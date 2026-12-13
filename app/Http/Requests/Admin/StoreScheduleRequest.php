<?php

namespace App\Http\Requests\Admin;

use App\Models\Schedule;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreScheduleRequest extends FormRequest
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
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ];
    }

    /**
     * Validasi lanjutan untuk memastikan jam slot tidak bertabrakan pada layanan dan tanggal yang sama.
     *
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['service_id', 'date', 'start_time', 'end_time'])) {
                    return;
                }

                $serviceId = (int) $this->input('service_id');
                $date = (string) $this->input('date');
                $startTime = (string) $this->input('start_time');
                $endTime = (string) $this->input('end_time');

                $hasOverlap = Schedule::query()
                    ->where('service_id', $serviceId)
                    ->whereDate('date', $date)
                    ->where('start_time', '<', $endTime.':00')
                    ->where('end_time', '>', $startTime.':00')
                    ->exists();

                if ($hasOverlap) {
                    $validator->errors()->add(
                        'start_time',
                        'Jam slot bertabrakan dengan jadwal lain pada layanan dan tanggal yang sama.',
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
            'service_id' => 'layanan',
            'date' => 'tanggal',
            'start_time' => 'jam mulai',
            'end_time' => 'jam selesai',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'service_id.required' => 'Silakan pilih layanan terlebih dahulu.',
            'service_id.integer' => 'Layanan yang dipilih tidak valid.',
            'service_id.exists' => 'Layanan yang dipilih tidak ditemukan.',
            'date.required' => 'Tanggal slot wajib diisi.',
            'date.date_format' => 'Format tanggal harus YYYY-MM-DD.',
            'date.after_or_equal' => 'Tanggal slot tidak boleh sebelum hari ini.',
            'start_time.required' => 'Jam mulai wajib diisi.',
            'start_time.date_format' => 'Format jam mulai harus HH:MM.',
            'end_time.required' => 'Jam selesai wajib diisi.',
            'end_time.date_format' => 'Format jam selesai harus HH:MM.',
            'end_time.after' => 'Jam selesai harus lebih besar dari jam mulai.',
        ];
    }
}
