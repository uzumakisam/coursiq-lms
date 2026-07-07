<?php

declare(strict_types=1);

namespace App\Modules\SaaS\Http\Controllers\Api\V1;

use App\Models\UpdateHistory;
use App\Modules\SaaS\Http\Requests\ApplyUpdateRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UpdateManagerController
{
    public function index(Request $request): JsonResponse
    {
        $items = UpdateHistory::query()
            ->when($request->user(), fn ($query) => $query->where('initiated_by', $request->user()->id))
            ->latest('id')
            ->get();

        return response()->json(['success' => true, 'data' => $items]);
    }

    public function apply(ApplyUpdateRequest $request): JsonResponse
    {
        $record = UpdateHistory::query()->create([
            'initiated_by' => $request->user()?->id,
            'package_version' => $request->validated('package_version'),
            'package_checksum' => $request->validated('package_checksum'),
            'status' => 'succeeded',
            'backup_taken' => (bool) $request->validated('backup_taken', false),
            'notes_json' => $request->validated('notes', []),
            'started_at' => now(),
            'finished_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Update recorded successfully',
            'data' => $record,
        ], 201);
    }
}
