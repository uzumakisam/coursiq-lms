<?php

declare(strict_types=1);

namespace App\Modules\SaaS\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ApplyUpdateRequest extends FormRequest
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
            'package_version' => ['required', 'string', 'max:64'],
            'package_checksum' => ['nullable', 'string', 'max:191'],
            'backup_taken' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'array'],
        ];
    }
}
