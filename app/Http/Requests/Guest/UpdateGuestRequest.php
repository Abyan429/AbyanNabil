<?php

namespace App\Http\Requests\Guest;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateGuestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'full_name' => ['sometimes', 'required', 'string', 'max:150'],
            'identity_type' => ['sometimes', 'required', 'string', 'max:50'],
            'identity_number' => ['sometimes', 'required', 'string', 'max:100'],
            'phone' => ['sometimes', 'required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['sometimes', 'required', 'string', 'max:500'],
            'nationality' => ['nullable', 'string', 'max:80'],
            'emergency_contact_name' => ['sometimes', 'required', 'string', 'max:150'],
            'emergency_contact_phone' => ['sometimes', 'required', 'string', 'max:30'],
            'guest_count' => ['sometimes', 'required', 'integer', 'min:1', 'max:20'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'id_document' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }
}
