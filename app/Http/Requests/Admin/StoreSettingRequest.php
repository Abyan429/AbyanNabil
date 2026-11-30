<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'key' => ['required', 'string', 'max:100', Rule::unique('hotel_settings', 'key')],
            'value' => ['nullable', 'string', 'max:5000'],
            'group' => ['required', 'string', 'max:50'],
            'type' => ['required', Rule::in(['string', 'number', 'boolean', 'json'])],
        ];
    }
}
