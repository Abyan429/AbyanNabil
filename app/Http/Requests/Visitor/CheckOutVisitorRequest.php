<?php

namespace App\Http\Requests\Visitor;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CheckOutVisitorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'token' => ['nullable', 'string', 'max:255'],
            'visit_number' => ['nullable', 'string', 'max:50'],
        ];
    }

    /** @return array<int, callable(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (blank($this->input('token')) && blank($this->input('visit_number'))) {
                    $validator->errors()->add('visit_number', 'Masukkan token kartu atau nomor kunjungan.');
                }
            },
        ];
    }
}
