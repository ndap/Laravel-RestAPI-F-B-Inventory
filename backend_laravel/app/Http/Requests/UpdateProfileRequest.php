<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'full_name' => 'sometimes|string|max:255',
            'email' => [
                'sometimes',
                'email',
                Rule::unique('users', 'email')->ignore($this->user()->employee_id, 'employee_id')
            ],
            'phone' => 'sometimes|nullable|string|max:20',
            'position_id' => 'sometimes|nullable|string|exists:positions,position_id',
            'store_location_id' => 'sometimes|nullable|string|exists:store_location,store_location_id',
            'area_id' => 'sometimes|nullable|string|exists:area,area_id',
            // photo_profile bisa berupa file (image) atau string (url/path)
            'photo_profile' => [
                'sometimes',
                function ($attribute, $value, $fail) {
                    if (request()->hasFile('photo_profile')) {
                        // Validasi file gambar max 2MB
                        $file = request()->file('photo_profile');
                        if (!$file->isValid() || !in_array($file->extension(), ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
                            $fail('Photo profile harus berupa file gambar (jpg, jpeg, png, webp, gif).');
                        }
                        if ($file->getSize() > 2 * 1024 * 1024) {
                            $fail('Photo profile maksimal 2MB.');
                        }
                    } else if (!is_null($value) && !is_string($value)) {
                        $fail('Photo profile harus berupa file gambar.');
                    }
                }
            ],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'full_name.string' => 'Nama lengkap harus berupa teks.',
            'full_name.max' => 'Nama lengkap maksimal 255 karakter.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan oleh user lain.',
            'phone.string' => 'Nomor telepon harus berupa teks.',
            'phone.max' => 'Nomor telepon maksimal 20 karakter.',
            'position_id.exists' => 'Posisi yang dipilih tidak valid.',
            'store_location_id.exists' => 'Lokasi toko yang dipilih tidak valid.',
            'area_id.exists' => 'Area yang dipilih tidak valid.',
        ];
    }
}
