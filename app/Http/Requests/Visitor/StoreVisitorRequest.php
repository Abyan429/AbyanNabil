<?php

namespace App\Http\Requests\Visitor;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreVisitorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:150'],
            'company' => ['nullable', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'purpose_id' => ['required', 'integer', 'exists:visitor_purposes,id'],
            'host_name' => ['required', 'string', 'max:150'],
            'host_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'host_email' => ['nullable', 'email', 'max:150'],
            'host_phone' => ['nullable', 'string', 'max:30'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'photo_data' => ['nullable', 'string', 'max:5000000'],
            'signature' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'signature_data' => ['nullable', 'string', 'max:2000000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
