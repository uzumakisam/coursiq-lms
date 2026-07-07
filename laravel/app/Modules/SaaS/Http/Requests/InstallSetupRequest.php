<?php

declare(strict_types=1);

namespace App\Modules\SaaS\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InstallSetupRequest extends FormRequest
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
            'db.host' => ['required', 'string', 'max:191'],
            'db.port' => ['required', 'integer', 'min:1', 'max:65535'],
            'db.database' => ['required', 'string', 'max:191'],
            'db.username' => ['required', 'string', 'max:191'],
            'db.password' => ['nullable', 'string', 'max:191'],
            'admin.first_name' => ['required', 'string', 'max:100'],
            'admin.last_name' => ['required', 'string', 'max:100'],
            'admin.email' => ['required', 'email', 'max:191'],
            'admin.password' => ['required', 'string', 'confirmed', 'min:10'],
            'mail.from_address' => ['nullable', 'email', 'max:191'],
            'mail.host' => ['nullable', 'string', 'max:191'],
            'mail.port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'storage.driver' => ['nullable', 'in:local,s3,r2'],
            'install_demo' => ['nullable', 'boolean'],
            'app_version' => ['nullable', 'string', 'max:64'],
            'build_channel' => ['nullable', 'string', 'max:64'],
        ];
    }
}
