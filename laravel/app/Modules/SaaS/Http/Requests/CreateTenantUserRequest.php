<?php

declare(strict_types=1);

namespace App\Modules\SaaS\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateTenantUserRequest extends FormRequest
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
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:191', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'confirmed', 'min:10'],
            'phone' => ['nullable', 'string', 'max:30'],
            'preferred_locale' => ['nullable', 'string', 'max:10'],
            'timezone' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', 'in:active,pending,suspended'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', 'max:100'],
        ];
    }
}
