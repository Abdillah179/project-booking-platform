<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CreateBookingRequest extends FormRequest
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
            'customer_name' => 'required|string|max:255',
            'customer_email' => 'required|email|max:255',
            'room_id'        => 'required|integer|exists:rooms,id',
            'check_in_date'  => 'required|date|date_format:Y-m-d',
            'check_out_date' => 'required|date|date_format:Y-m-d|after:check_in_date',
            'coupon_code'    => 'nullable|string|max:50',
        ];
    }

    public function messages(): array
    {
        return [
            'customer_name.required'  => 'Nama customer wajib diisi.',
            'customer_email.required' => 'Email customer wajib diisi.',
            'customer_email.email'    => 'Format email tidak valid.',
            'room_id.required'        => 'Room ID wajib diisi.',
            'room_id.exists'          => 'Room tidak ditemukan.',
            'check_in_date.required'  => 'Tanggal check-in wajib diisi.',
            'check_in_date.date'      => 'Format tanggal check-in tidak valid.',
            'check_out_date.required' => 'Tanggal check-out wajib diisi.',
            'check_out_date.after'    => 'Tanggal check-out harus setelah tanggal check-in.',
        ];
    }
}
