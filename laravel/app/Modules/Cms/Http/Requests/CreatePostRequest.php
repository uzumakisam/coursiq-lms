<?php

declare(strict_types=1);

namespace App\Modules\Cms\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreatePostRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:191'],
            'slug' => [
                'required',
                'string',
                'max:191',
                Rule::unique('posts', 'slug')->where(fn ($query) => $query->where('tenant_id', $this->user()?->tenant_id)),
            ],
            'excerpt' => ['nullable', 'string'],
            'content_html' => ['nullable', 'string'],
            'status' => ['nullable', 'in:draft,published'],
            'seo' => ['nullable', 'array'],
        ];
    }
}
