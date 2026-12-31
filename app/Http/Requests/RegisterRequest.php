<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['sometimes', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'accept_privacy' => ['accepted'],
            'timezone' => ['sometimes', 'timezone:all'],
            'language' => ['sometimes', 'in:en'],
            // The web panel sends no device.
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
