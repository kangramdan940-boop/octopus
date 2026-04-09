<?php declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MenuService;
use App\Services\RbacService;
use Illuminate\Http\Request;

class MeController extends Controller
{
    public function __construct(
        private readonly RbacService $rbac,
        private readonly MenuService $menus,
    ) {
    }

    public function show(Request $request)
    {
        $user = $request->user();
        if ($user === null) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $branchId = $request->attributes->get('active_branch_id');
        if (! is_int($branchId)) {
            return response()->json(['message' => 'Branch context tidak tersedia'], 400);
        }

        $roles = $this->rbac->rolesByBranch($user, $branchId);

        $permissionScopes = $this->rbac->permissionsByBranch($user, $branchId);
        $permissions = [];
        foreach ($permissionScopes as $slug => $scope) {
            $permissions[] = [
                'slug' => (string) $slug,
                'scope' => $scope->value,
            ];
        }

        return response()->json([
            'user' => [
                'id' => (int) $user->id,
                'name' => (string) $user->name,
                'email' => (string) $user->email,
            ],
            'active_branch_id' => $branchId,
            'roles' => $roles,
            'permissions' => $permissions,
            'menus' => $this->menus->menusFor($user, $branchId),
        ]);
    }
}