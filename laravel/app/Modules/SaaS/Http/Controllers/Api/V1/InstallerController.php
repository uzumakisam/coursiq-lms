<?php

declare(strict_types=1);

namespace App\Modules\SaaS\Http\Controllers\Api\V1;

use App\Models\InstallLock;
use App\Models\SystemMeta;
use App\Models\User;
use App\Modules\SaaS\Http\Requests\InstallSetupRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class InstallerController
{
    public function status(): JsonResponse
    {
        $installed = InstallLock::query()->where('key', 'installed')->exists();

        return response()->json([
            'success' => true,
            'data' => [
                'installed' => $installed,
                'requires_install' => ! $installed,
            ],
        ]);
    }

    public function setup(InstallSetupRequest $request): JsonResponse
    {
        if (InstallLock::query()->where('key', 'installed')->exists()) {
            return response()->json(['success' => false, 'message' => 'Installer is already locked.'], 409);
        }

        $validated = $request->validated();

        DB::transaction(function () use ($validated): void {
            User::query()->firstOrCreate(
                ['email' => $validated['admin']['email']],
                [
                    'tenant_id' => null,
                    'first_name' => $validated['admin']['first_name'],
                    'last_name' => $validated['admin']['last_name'],
                    'password' => $validated['admin']['password'],
                    'status' => 'active',
                    'preferred_locale' => 'en',
                    'timezone' => 'UTC',
                ]
            );

            $meta = [
                'installed_version' => (string) ($validated['app_version'] ?? '1.0.0'),
                'build_channel' => (string) ($validated['build_channel'] ?? 'stable'),
                'storage_driver' => (string) data_get($validated, 'storage.driver', 'local'),
                'mail_host' => (string) data_get($validated, 'mail.host', ''),
                'db_host' => (string) data_get($validated, 'db.host', ''),
            ];

            foreach ($meta as $key => $value) {
                SystemMeta::query()->updateOrCreate(['key' => $key], ['value' => $value]);
            }

            InstallLock::query()->create([
                'key' => 'installed',
                'value' => now()->toIso8601String(),
                'locked_at' => now(),
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Installation completed successfully',
            'data' => [
                'installed' => true,
                'next' => '/login',
            ],
        ], 201);
    }
}
