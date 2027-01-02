<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:191'],
            'password' => ['required', 'string', 'max:256'],
            'code' => ['nullable', 'string', 'digits:8'],
            'remember' => ['nullable', 'boolean'],
            'recaptcha_token' => ['nullable', 'string'],
        ];
    }
}
