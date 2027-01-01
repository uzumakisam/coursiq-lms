<?php

declare(strict_types=1);

namespace App\Modules\Cms\Http\Controllers\Api\V1;

use App\Models\Page;
use App\Models\PageComponent;
use App\Models\PageLayout;
use App\Models\PageRevision;
use App\Modules\Cms\Http\Requests\SavePageBuilderDraftRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PageBuilderController
{
    public function index(Request $request): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        $pages = Page::query()
            ->where('tenant_id', $tenantId)
            ->select(['id', 'title', 'slug', 'status', 'updated_at'])
            ->latest('id')
            ->get();

        return response()->json(['success' => true, 'data' => $pages]);
    }

    public function saveDraft(SavePageBuilderDraftRequest $request, Page $page): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        $this->assertPageScope($page, $tenantId);

        $latestVersion = (int) PageLayout::query()
            ->where('page_id', $page->id)
            ->max('version');
        $nextVersion = $latestVersion + 1;

        $layoutData = $request->validated('layout', []);
        $components = $request->validated('components', []);

        DB::transaction(function () use ($request, $tenantId, $page, $nextVersion, $layoutData, $components): void {
            $layout = PageLayout::query()->create([
                'tenant_id' => $tenantId,
                'page_id' => $page->id,
                'version' => $nextVersion,
                'layout_json' => $layoutData,
                'status' => 'draft',
            ]);

            foreach ($components as $component) {
                PageComponent::query()->create([
                    'tenant_id' => $tenantId,
                    'layout_id' => $layout->id,
                    'component_type' => $component['component_type'],
                    'props_json' => $component['props'] ?? [],
                    'sort_order' => (int) ($component['sort_order'] ?? 0),
                ]);
            }

            PageRevision::query()->create([
                'tenant_id' => $tenantId,
                'page_id' => $page->id,
                'edited_by' => (int) $request->user()->id,
                'snapshot_json' => [
                    'version' => $nextVersion,
                    'layout' => $layoutData,
                    'components' => $components,
                ],
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Draft saved successfully',
            'data' => ['page_id' => $page->id, 'version' => $nextVersion],
        ]);
    }

    public function publish(Request $request, Page $page): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        $this->assertPageScope($page, $tenantId);

        $layout = PageLayout::query()
            ->where('tenant_id', $tenantId)
            ->where('page_id', $page->id)
            ->latest('version')
            ->first();

        if (! $layout) {
            return response()->json(['success' => false, 'message' => 'No draft found to publish.'], 422);
        }

        DB::transaction(function () use ($page, $layout): void {
            PageLayout::query()->where('page_id', $page->id)->where('status', 'published')->update(['status' => 'draft']);

            $layout->forceFill([
                'status' => 'published',
                'published_at' => now(),
            ])->save();

            $page->forceFill([
                'status' => 'published',
                'published_at' => now(),
            ])->save();
        });

        return response()->json(['success' => true, 'message' => 'Page published successfully']);
    }

    public function revisions(Request $request, Page $page): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        $this->assertPageScope($page, $tenantId);

        $items = PageRevision::query()
            ->where('tenant_id', $tenantId)
            ->where('page_id', $page->id)
            ->latest('id')
            ->get();

        return response()->json(['success' => true, 'data' => $items]);
    }

    public function restore(Request $request, Page $page, int $revisionId): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        $this->assertPageScope($page, $tenantId);

        $revision = PageRevision::query()->findOrFail($revisionId);

        if ((int) $revision->tenant_id !== $tenantId || (int) $revision->page_id !== (int) $page->id) {
            abort(403, 'Cross-tenant access is forbidden.');
        }

        $snapshot = $revision->snapshot_json ?? [];
        $layout = is_array($snapshot['layout'] ?? null) ? $snapshot['layout'] : [];
        $components = is_array($snapshot['components'] ?? null) ? $snapshot['components'] : [];

        $latestVersion = (int) PageLayout::query()
            ->where('page_id', $page->id)
            ->max('version');
        $nextVersion = $latestVersion + 1;

        DB::transaction(function () use ($request, $tenantId, $page, $nextVersion, $layout, $components, $revisionId): void {
            $restoredLayout = PageLayout::query()->create([
                'tenant_id' => $tenantId,
                'page_id' => $page->id,
                'version' => $nextVersion,
                'layout_json' => $layout,
                'status' => 'draft',
            ]);

            foreach ($components as $component) {
                if (! is_array($component)) {
                    continue;
                }

                PageComponent::query()->create([
                    'tenant_id' => $tenantId,
                    'layout_id' => $restoredLayout->id,
                    'component_type' => (string) ($component['component_type'] ?? 'section'),
                    'props_json' => is_array($component['props'] ?? null) ? $component['props'] : [],
                    'sort_order' => (int) ($component['sort_order'] ?? 0),
                ]);
            }

            PageRevision::query()->create([
                'tenant_id' => $tenantId,
                'page_id' => $page->id,
                'edited_by' => (int) $request->user()->id,
                'snapshot_json' => [
                    'version' => $nextVersion,
                    'layout' => $layout,
                    'components' => $components,
                    'restored_from_revision_id' => $revisionId,
                ],
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Revision restored successfully',
            'data' => ['page_id' => $page->id, 'version' => $nextVersion],
        ]);
    }

    private function assertPageScope(Page $page, int $tenantId): void
    {
        if ((int) $page->tenant_id !== $tenantId) {
            abort(403, 'Cross-tenant access is forbidden.');
        }
    }
}
