<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Controllers\Api\V1;

use App\Modules\Auth\Http\Requests\UpdateProfileRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController
{
    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->loadMissing(['profile', 'roles']);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $user->id,
                'email' => $user->email,
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'status' => $user->status,
                'roles' => $user->roles->pluck('slug')->values(),
                'profile' => [
                    'username' => $user->profile?->username,
                    'display_name' => $user->profile?->display_name,
                    'avatar_path' => $user->profile?->avatar_path,
                    'bio' => $user->profile?->bio,
                    'website_url' => $user->profile?->website_url,
                    'preferences' => $user->profile?->preferences_json,
                ],
            ],
        ]);
    }

    public function show(Request $request): JsonResponse
    {
        $profile = $request->user()->profile;

        return response()->json([
            'success' => true,
            'data' => [
                'username' => $profile?->username,
                'display_name' => $profile?->display_name,
                'avatar_url' => $profile?->avatar_path,
                'bio' => $profile?->bio,
                'website_url' => $profile?->website_url,
                'preferences' => $profile?->preferences_json,
            ],
        ]);
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user()->loadMissing('profile');
        $profile = $user->profile;

        $profile->fill([
            'username' => $request->validated('username', $profile->username),
            'display_name' => $request->validated('display_name', $profile->display_name),
            'avatar_path' => $request->validated('avatar_path', $profile->avatar_path),
            'bio' => $request->validated('bio', $profile->bio),
            'website_url' => $request->validated('website_url', $profile->website_url),
            'preferences_json' => $request->validated('preferences', $profile->preferences_json),
        ]);
        $profile->save();

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully',
            'data' => [
                'username' => $profile->username,
                'display_name' => $profile->display_name,
                'avatar_url' => $profile->avatar_path,
                'bio' => $profile->bio,
                'website_url' => $profile->website_url,
                'preferences' => $profile->preferences_json,
            ],
        ]);
    }
}
