<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePropertyRequest extends FormRequest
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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'sometimes|string|max:255',
            'city' => 'sometimes|string|max:255',
            'address' => 'sometimes|string',
            'type' => 'sometimes|in:HOTEL,VILLA,APARTMENT,GUEST_HOUSE',
            'rating' => 'sometimes|numeric|min:0|max:5'
        ];
    }

    public function messages(): array
    {
        return [
            'name.max' => 'Panjang Maksimal Isian Name Maksimal 255',
            'city.max' => 'Panjang Maksimal Isian Kota Maksimal 255',
            'type.in' => 'Tipe Harus Salah Satu Dari : HOTEL, VILLA, APARTMENT, GUEST_HOUSE',
            'rating.numeric' => 'Isian Rating Harus Berupa Angka',
            'rating.min' => 'Isian Rating Minimal 0',
            'rating.max' => 'Isian Rating Max 5'
        ];
    }
}
