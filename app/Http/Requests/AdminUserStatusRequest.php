<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AdminUserStatusRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'status' => ['required', 'in:active,suspended'],
            'reason' => ['required', 'string', 'max:500'],
        ];
    }
}
