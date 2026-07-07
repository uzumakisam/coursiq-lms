<?php

declare(strict_types=1);

namespace App\Modules\Courses\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubmitAssignmentRequest extends FormRequest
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
            'submission_text' => ['nullable', 'string'],
            'submission_files' => ['nullable', 'array'],
            'submission_files.*' => ['string', 'max:500'],
        ];
    }
}
