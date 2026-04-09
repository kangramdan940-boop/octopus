<?php declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Permission;
use App\Models\Role;
use App\Services\ForceLogoutService;
use App\Services\RbacService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RolePermissionManagementController extends Controller
{
    public function __construct(
        private readonly RbacService $rbac,
        private readonly ForceLogoutService $forceLogout,
    ) {
    }

    public function edit(Role $role)
    {
        $permissions = Permission::query()->orderBy('slug')->get();

        $scopesByPermissionId = DB::table('role_permissions')
            ->where('role_id', $role->id)
            ->pluck('scope', 'permission_id')
            ->map(fn ($v) => (string) $v)
            ->all();

        $menus = Menu::query()
            ->with(['permissions:id,slug'])
            ->orderByRaw('COALESCE(`order`, 0) ASC')
            ->orderBy('id')
            ->get();

        $byParent = $menus->groupBy('parent_id');
        $menuRows = [];

        $walk = function (?int $parentId, int $depth) use (&$walk, &$menuRows, $byParent): void {
            $children = $byParent->get($parentId) ?? collect();

            foreach ($children as $menu) {
                $actions = [
                    'view' => null,
                    'create' => null,
                    'update' => null,
                    'delete' => null,
                ];

                foreach ($menu->permissions as $perm) {
                    $slug = (string) $perm->slug;
                    $parts = explode('.', $slug);
                    $action = count($parts) >= 2 ? (string) end($parts) : '';

                    if (array_key_exists($action, $actions) && $actions[$action] === null) {
                        $actions[$action] = (int) $perm->id;
                    }
                }

                $menuRows[] = [
                    'id' => (int) $menu->id,
                    'name' => (string) $menu->name,
                    'slug' => (string) $menu->slug,
                    'route' => (string) $menu->route,
                    'depth' => $depth,
                    'actions' => $actions,
                ];

                $walk((int) $menu->id, $depth + 1);
            }
        };

        $walk(null, 0);

        return view('admin.rbac.role_permissions.edit', [
            'role' => $role,
            'permissions' => $permissions,
            'scopesByPermissionId' => $scopesByPermissionId,
            'menuRows' => $menuRows,
        ]);
    }

    public function update(Request $request, Role $role)
    {
        $data = $request->validate([
            'scopes' => ['nullable', 'array'],
            'scopes.*' => ['nullable', 'in:own,branch,all'],
        ]);

        $scopes = is_array($data['scopes'] ?? null) ? $data['scopes'] : [];

        DB::transaction(function () use ($role, $scopes): void {
            $allPermissionIds = Permission::query()->pluck('id')->map(fn ($v) => (int) $v)->all();

            foreach ($allPermissionIds as $permissionId) {
                $raw = $scopes[(string) $permissionId] ?? null;
                $scope = is_string($raw) ? $raw : null;

                if ($scope === null || $scope === '') {
                    DB::table('role_permissions')
                        ->where('role_id', $role->id)
                        ->where('permission_id', $permissionId)
                        ->delete();
                    continue;
                }

                DB::table('role_permissions')->updateOrInsert(
                    ['role_id' => $role->id, 'permission_id' => $permissionId],
                    ['scope' => $scope, 'updated_at' => now(), 'created_at' => now()],
                );
            }
        });

        $pairs = DB::table('user_roles')
            ->select(['user_id', 'branch_id'])
            ->where('role_id', $role->id)
            ->get();

        $userIds = [];

        foreach ($pairs as $row) {
            $userId = (int) $row->user_id;
            $branchId = (int) $row->branch_id;

            $userIds[] = $userId;
            $this->rbac->forgetUserBranchCache($userId, $branchId);
        }

        $this->forceLogout->forceLogoutUserIds($userIds);

        return redirect()->route('admin.rbac.role_permissions.edit', $role)->with('status', 'Role permissions berhasil disimpan.');
    }
}