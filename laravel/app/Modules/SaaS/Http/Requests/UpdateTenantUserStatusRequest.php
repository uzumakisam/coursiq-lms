<?php

declare(strict_types=1);

namespace App\Modules\SaaS\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTenantUserStatusRequest extends FormRequest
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
            'status' => ['required', 'in:active,pending,suspended'],
        ];
    }
}
