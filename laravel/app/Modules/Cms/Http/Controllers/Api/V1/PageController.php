<?php

declare(strict_types=1);

namespace App\Modules\Cms\Http\Controllers\Api\V1;

use App\Models\Page;
use App\Modules\Cms\Http\Requests\CreatePageRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PageController
{
    public function index(Request $request): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        $items = Page::query()->where('tenant_id', $tenantId)->latest('id')->get();

        return response()->json(['success' => true, 'data' => $items]);
    }

    public function store(CreatePageRequest $request): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        $status = (string) $request->validated('status', 'draft');

        $page = Page::query()->create([
            'tenant_id' => $tenantId,
            'title' => $request->validated('title'),
            'slug' => $request->validated('slug'),
            'content_html' => $request->validated('content_html'),
            'status' => $status,
            'published_at' => $status === 'published' ? now() : null,
            'seo_json' => $request->validated('seo', []),
        ]);

        return response()->json(['success' => true, 'data' => $page], 201);
    }
}
