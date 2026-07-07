<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PageBuilderFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_content_manager_can_save_publish_and_restore_page_builder_revisions(): void
    {
        $tenant = Tenant::query()->create([
            'name' => 'Acme Academy',
            'slug' => 'acme-academy',
            'status' => 'active',
            'owner_user_id' => null,
            'billing_email' => 'billing@acme.com',
            'default_locale' => 'en',
            'default_timezone' => 'UTC',
        ]);

        $permission = Permission::query()->create([
            'module' => 'cms',
            'action' => 'manage',
            'code' => 'cms.manage',
            'description' => null,
        ]);

        $role = Role::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Content Manager',
            'slug' => 'content_manager',
            'description' => null,
            'is_system' => false,
        ]);
        $role->permissions()->sync([$permission->id]);

        $user = User::query()->create([
            'tenant_id' => $tenant->id,
            'first_name' => 'Con',
            'last_name' => 'Tent',
            'email' => 'content@acme.com',
            'password' => 'StrongPass!123',
            'status' => 'active',
            'preferred_locale' => 'en',
            'timezone' => 'UTC',
        ]);
        $user->roles()->sync([$role->id]);

        $page = Page::query()->create([
            'tenant_id' => $tenant->id,
            'title' => 'Home',
            'slug' => 'home',
            'content_html' => '<h1>Home</h1>',
            'status' => 'draft',
        ]);

        Sanctum::actingAs($user);

        $this->postJson("/api/v1/admin/page-builder/pages/{$page->id}/save-draft", [
            'layout' => ['theme' => 'clean', 'device' => 'desktop'],
            'components' => [
                [
                    'component_type' => 'hero',
                    'props' => ['title' => 'Learn faster'],
                    'sort_order' => 1,
                ],
                [
                    'component_type' => 'pricing',
                    'props' => ['plans' => ['starter', 'growth']],
                    'sort_order' => 2,
                ],
            ],
        ])->assertOk()->assertJsonPath('data.version', 1);

        $this->postJson("/api/v1/admin/page-builder/pages/{$page->id}/publish")
            ->assertOk()
            ->assertJsonPath('success', true);

        $revisions = $this->getJson("/api/v1/admin/page-builder/pages/{$page->id}/revisions")
            ->assertOk()
            ->assertJsonPath('success', true);

        $revisionId = (int) $revisions->json('data.0.id');

        $this->postJson("/api/v1/admin/page-builder/pages/{$page->id}/restore/{$revisionId}")
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('page_layouts', ['page_id' => $page->id, 'status' => 'published']);
        $this->assertDatabaseHas('page_revisions', ['page_id' => $page->id]);
    }
}
