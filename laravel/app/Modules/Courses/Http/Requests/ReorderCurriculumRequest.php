<?php

declare(strict_types=1);

namespace App\Modules\Courses\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReorderCurriculumRequest extends FormRequest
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
            'sections' => ['nullable', 'array'],
            'sections.*.id' => ['required_with:sections', 'integer', 'exists:course_sections,id'],
            'sections.*.sort_order' => ['required_with:sections', 'integer', 'min:0'],
            'lessons' => ['nullable', 'array'],
            'lessons.*.id' => ['required_with:lessons', 'integer', 'exists:course_lessons,id'],
            'lessons.*.section_id' => ['nullable', 'integer', 'exists:course_sections,id'],
            'lessons.*.sort_order' => ['required_with:lessons', 'integer', 'min:0'],
        ];
    }
}
