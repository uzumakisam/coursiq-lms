<?php

declare(strict_types=1);

namespace App\Modules\Cms\Http\Controllers\Api\V1;

use App\Models\Post;
use App\Modules\Cms\Http\Requests\CreatePostRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PostController
{
    public function index(Request $request): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        $items = Post::query()->where('tenant_id', $tenantId)->latest('id')->get();

        return response()->json(['success' => true, 'data' => $items]);
    }

    public function store(CreatePostRequest $request): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        $status = (string) $request->validated('status', 'draft');

        $post = Post::query()->create([
            'tenant_id' => $tenantId,
            'author_id' => $request->user()->id,
            'title' => $request->validated('title'),
            'slug' => $request->validated('slug'),
            'excerpt' => $request->validated('excerpt'),
            'content_html' => $request->validated('content_html'),
            'status' => $status,
            'published_at' => $status === 'published' ? now() : null,
            'seo_json' => $request->validated('seo', []),
        ]);

        return response()->json(['success' => true, 'data' => $post], 201);
    }
}
