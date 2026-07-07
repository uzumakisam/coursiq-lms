<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Controllers\Api\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SessionController
{
    public function index(Request $request): JsonResponse
    {
        $tokens = $request->user()->tokens()->get(['id', 'name', 'last_used_at', 'created_at']);

        return response()->json([
            'success' => true,
            'data' => $tokens,
        ]);
    }

    public function destroy(Request $request, string $tokenId): JsonResponse
    {
        $request->user()->tokens()->whereKey($tokenId)->delete();

        return response()->json([
            'success' => true,
            'message' => 'Session revoked',
        ]);
    }

    public function destroyAllExceptCurrent(Request $request): JsonResponse
    {
        $currentId = $request->user()->currentAccessToken()?->id;
        $request->user()->tokens()->when($currentId, fn ($query) => $query->where('id', '!=', $currentId))->delete();

        return response()->json([
            'success' => true,
            'message' => 'All other sessions revoked',
        ]);
    }
}
