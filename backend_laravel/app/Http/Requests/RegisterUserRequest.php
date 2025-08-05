<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterUserRequest extends FormRequest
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
            'full_name' => 'required|string|max:255',
            'employee_id' => 'required|string|unique:users,employee_id',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'phone' => 'nullable|string|max:20',
            'photo_profile' => 'nullable|string|max:255',
            'position_id' => 'nullable|string',
            'store_location_id' => 'nullable|exists:store_location,store_location_id',
            'area_id' => 'nullable|exists:area,id',
        ];
    }
}
