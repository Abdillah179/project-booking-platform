<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateRoomRequest extends FormRequest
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
            'capacity' => 'sometimes|integer|min:1',
            'price_per_night' => 'sometimes|numeric|min:0',
            'total_unit' => 'sometimes|integer|min:1',
            'available_unit' => 'sometimes|integer|min:1'
        ];
    }

    public function messages(): array
    {
        return [
            'name.max' => 'Panjang Nama Maksimal 255',
            'capacity.integer' => 'Capacity Harus Berupa Angka',
            'capacity.min' => 'Capacity Harus Minimal 1',
            'price_per_night.numeric' => 'Price Per Night Harus Berupa Angka',
            'price_per_night.min' => 'Price Per Night Minimal 0',
            'total_unit.integer' => 'Total Unit Harus Berupa Angka',
            'total_unit.min' => 'Total Unit Minimal 1',
            'available_unit.integer' => 'Available Unit Harus Berupa Angka',
            'available_unit.min' => 'Available Unit Minimal 1'
        ];
    }
}
