<?php

declare(strict_types=1);

namespace App\Modules\SaaS\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AttachDomainRequest extends FormRequest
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
            'host' => ['required', 'string', 'max:191', Rule::unique('tenant_domains', 'host')],
            'is_primary' => ['nullable', 'boolean'],
        ];
    }
}
