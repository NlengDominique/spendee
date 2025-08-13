<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MfaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'mfa_code' => 'required|string|size:6',
        ];
    }

    public function messages(): array
    {
        return [
            'mfa_code.required' => 'MFA code is required',
            'mfa_code.size' => 'MFA code must be exactly 6 digits',
        ];
    }
}
