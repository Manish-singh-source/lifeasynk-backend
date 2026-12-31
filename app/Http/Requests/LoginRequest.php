<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'code' => ['nullable', 'digits:6'],
            'device' => [$this->hasSession() ? 'nullable' : 'required', 'array'],
            'device.id' => ['required_with:device', 'uuid'],
            'device.name' => ['required_with:device', 'string', 'max:100'],
            'device.platform' => ['required_with:device', 'in:android,ios'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => strtolower(trim((string) $this->input('email')))]);
    }
}
