<?php

declare(strict_types=1);

namespace App\Modules\Cms\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SavePageBuilderDraftRequest extends FormRequest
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
            'layout' => ['nullable', 'array'],
            'components' => ['nullable', 'array'],
            'components.*.component_type' => ['required_with:components', 'string', 'max:120'],
            'components.*.props' => ['nullable', 'array'],
            'components.*.sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
