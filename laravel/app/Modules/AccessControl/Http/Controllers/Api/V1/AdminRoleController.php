<?php

declare(strict_types=1);

namespace App\Modules\AccessControl\Http\Controllers\Api\V1;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Modules\AccessControl\Application\Actions\AssignRoleToUserAction;
use App\Modules\AccessControl\Application\Actions\SyncRolePermissionsAction;
use App\Modules\AccessControl\Http\Requests\CreateRoleRequest;
use App\Modules\AccessControl\Http\Requests\SyncRolePermissionsRequest;
use App\Modules\AccessControl\Http\Requests\SyncUserRolesRequest;
use App\Modules\AccessControl\Http\Requests\UpdateRoleRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminRoleController
{
    public function __construct(
        private readonly SyncRolePermissionsAction $syncRolePermissionsAction,
        private readonly AssignRoleToUserAction $assignRoleToUserAction,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;

        $roles = Role::query()
            ->where('tenant_id', $tenantId)
            ->orWhereNull('tenant_id')
            ->with('permissions:id,code')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $roles,
        ]);
    }

    public function store(CreateRoleRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $role = Role::query()->create([
            'tenant_id' => $request->user()->tenant_id,
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'description' => $validated['description'] ?? null,
            'is_system' => false,
        ]);

        return response()->json([
            'success' => true,
            'data' => $role,
        ], 201);
    }

    public function update(UpdateRoleRequest $request, Role $role): JsonResponse
    {
        $this->assertRoleTenant($request, $role);
        if ($role->is_system) {
            return response()->json(['success' => false, 'message' => 'System role is immutable.'], 422);
        }

        $validated = $request->validated();

        $role->fill($validated)->save();

        return response()->json([
            'success' => true,
            'data' => $role,
        ]);
    }

    public function destroy(Request $request, Role $role): JsonResponse
    {
        $this->assertRoleTenant($request, $role);
        if ($role->is_system) {
            return response()->json(['success' => false, 'message' => 'System role is immutable.'], 422);
        }

        $role->delete();

        return response()->json([
            'success' => true,
            'message' => 'Role deleted successfully',
        ]);
    }

    public function syncPermissions(SyncRolePermissionsRequest $request, Role $role): JsonResponse
    {
        $this->assertRoleTenant($request, $role);
        $validated = $request->validated();

        $permissionIds = Permission::query()
            ->whereIn('code', $validated['permissions'])
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $this->syncRolePermissionsAction->execute($role, $permissionIds);

        return response()->json([
            'success' => true,
            'message' => 'Permissions synced successfully',
        ]);
    }

    public function syncUserRoles(SyncUserRolesRequest $request, User $user): JsonResponse
    {
        if ((int) $user->tenant_id !== (int) $request->user()->tenant_id) {
            abort(403, 'Cross-tenant assignment is not allowed.');
        }
        $validated = $request->validated();

        $roleIds = Role::query()
            ->where('tenant_id', $request->user()->tenant_id)
            ->whereIn('slug', $validated['roles'])
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $this->assignRoleToUserAction->execute($user, $roleIds);

        return response()->json([
            'success' => true,
            'message' => 'User roles synced successfully',
        ]);
    }

    private function assertRoleTenant(Request $request, Role $role): void
    {
        if ($role->tenant_id !== null && (int) $role->tenant_id !== (int) $request->user()->tenant_id) {
            abort(403, 'Cross-tenant access is forbidden.');
        }
    }
}
