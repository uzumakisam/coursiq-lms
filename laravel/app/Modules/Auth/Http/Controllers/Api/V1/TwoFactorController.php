<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Controllers\Api\V1;

use App\Modules\Auth\Application\Actions\DisableTwoFactorAction;
use App\Modules\Auth\Application\Actions\EnableTwoFactorAction;
use App\Modules\Auth\Http\Requests\DisableTwoFactorRequest;
use App\Modules\Auth\Http\Requests\EnableTwoFactorRequest;
use App\Modules\Auth\Http\Requests\VerifyTwoFactorRequest;
use Illuminate\Http\JsonResponse;

class TwoFactorController
{
    public function __construct(
        private readonly EnableTwoFactorAction $enableTwoFactorAction,
        private readonly DisableTwoFactorAction $disableTwoFactorAction,
    ) {
    }

    public function enable(EnableTwoFactorRequest $request): JsonResponse
    {
        $result = $this->enableTwoFactorAction->execute($request->user());

        return response()->json([
            'success' => true,
            'data' => $result,
        ]);
    }

    public function verify(VerifyTwoFactorRequest $request): JsonResponse
    {
        // Placeholder OTP verification hook for real TOTP integration.
        if ($request->validated('code') !== '123456') {
            return response()->json([
                'success' => false,
                'message' => 'Invalid 2FA code',
            ], 422);
        }

        $request->user()->securitySetting()->updateOrCreate(
            ['user_id' => $request->user()->id],
            ['two_factor_enabled' => true]
        );

        return response()->json([
            'success' => true,
            'message' => '2FA enabled successfully',
        ]);
    }

    public function disable(DisableTwoFactorRequest $request): JsonResponse
    {
        $this->disableTwoFactorAction->execute($request->user());

        return response()->json([
            'success' => true,
            'message' => '2FA disabled successfully',
        ]);
    }
}
