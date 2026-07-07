<?php

declare(strict_types=1);

namespace App\Modules\Courses\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLessonRequest extends FormRequest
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
            'section_id' => ['sometimes', 'integer', 'exists:course_sections,id'],
            'title' => ['sometimes', 'string', 'max:191'],
            'slug' => [
                'sometimes',
                'string',
                'max:191',
                Rule::unique('course_lessons', 'slug')
                    ->where(fn ($query) => $query->where('course_id', $this->route('lesson')?->course_id))
                    ->ignore($this->route('lesson')?->id),
            ],
            'type' => ['sometimes', 'in:video,text,file,live,embed'],
            'content' => ['nullable', 'array'],
            'duration_minutes' => ['sometimes', 'integer', 'min:0'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_free_preview' => ['sometimes', 'boolean'],
            'is_published' => ['sometimes', 'boolean'],
        ];
    }
}
