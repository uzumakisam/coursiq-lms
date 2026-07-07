<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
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
        $tenantId = $this->user()?->tenant_id;
        $profileId = $this->user()?->profile?->id;

        return [
            'username' => [
                'nullable',
                'string',
                'max:80',
                Rule::unique('profiles', 'username')
                    ->where(fn ($query) => $query->where('tenant_id', $tenantId))
                    ->ignore($profileId),
            ],
            'display_name' => ['nullable', 'string', 'max:120'],
            'avatar_path' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'website_url' => ['nullable', 'url', 'max:255'],
            'preferences' => ['nullable', 'array'],
        ];
    }
}
