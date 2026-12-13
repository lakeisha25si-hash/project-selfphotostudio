<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePackageRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:100'],
            'price' => ['required', 'integer', 'min:0'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'max_people' => ['required', 'integer', 'min:1', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'cover_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
            'is_active' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'facility_ids' => ['nullable', 'array'],
            'facility_ids.*' => ['integer', 'exists:facilities,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'service_id' => 'layanan',
            'name' => 'nama paket',
            'price' => 'harga paket',
            'duration_minutes' => 'durasi sesi',
            'max_people' => 'kapasitas maksimal orang',
            'description' => 'deskripsi paket',
            'cover_image' => 'gambar sampul',
            'is_active' => 'status aktif',
            'is_featured' => 'paket unggulan',
            'facility_ids' => 'fasilitas paket',
            'facility_ids.*' => 'fasilitas',
        ];
    }
}
