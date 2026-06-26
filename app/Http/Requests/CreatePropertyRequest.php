<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CreatePropertyRequest extends FormRequest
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
            'name' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'address' => 'required|string',
            'type' => 'required|in:HOTEL,VILLA,APARTMENT,GUEST_HOUSE',
            'rating' => 'required|numeric|min:0|max:5'
        ];
    }

    public function messages(): array
    {

        return [
            'name.required' => 'Nama Property Wajib Diisi',
            'name.max' => 'Panjang Nama Property Maksimal 255',
            'city.required' => 'Kota Wajib Diisi',
            'city.max' => 'Panjang Isian Kota Maksimal 255',
            'address.required' => 'Alamat Property Wajib Diisi',
            'type.required' => 'Tipe Property Wajib Diisi',
            'type.in' => 'Tipe Harus Salah Satu Dari : HOTEL, VILLA, APARTMENT, GUEST_HOUSE',
            'rating.required' => 'Rating Wajib Diisi',
            'rating.numeric' => 'Isian Rating Harus Berupa Angka',
            'rating.min' => 'Rating Minimal 0',
            'rating.max' => 'Rating Maksimal 5'
        ];
    }
}
