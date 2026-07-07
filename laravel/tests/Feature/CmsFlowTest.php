<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CmsFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_with_cms_manage_can_create_page_and_post(): void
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
            'name' => 'Content',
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

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/cms/pages', [
            'title' => 'About Us',
            'slug' => 'about-us',
            'content_html' => '<h1>About</h1>',
            'status' => 'published',
            'seo' => ['title' => 'About Us'],
        ])->assertCreated();

        $this->postJson('/api/v1/cms/posts', [
            'title' => 'Launch Update',
            'slug' => 'launch-update',
            'excerpt' => 'We launched',
            'content_html' => '<p>Hello</p>',
            'status' => 'published',
            'seo' => ['title' => 'Launch Update'],
        ])->assertCreated();

        $this->assertDatabaseHas('pages', ['tenant_id' => $tenant->id, 'slug' => 'about-us']);
        $this->assertDatabaseHas('posts', ['tenant_id' => $tenant->id, 'slug' => 'launch-update']);
    }
}
