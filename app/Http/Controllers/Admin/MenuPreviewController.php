<?php declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Menu;
use App\Models\User;
use App\Services\BranchAccessService;
use App\Services\MenuService;
use App\Services\RbacService;
use Illuminate\Http\Request;

class MenuPreviewController extends Controller
{
    public function __construct(
        private readonly BranchAccessService $branchAccess,
        private readonly MenuService $menus,
        private readonly RbacService $rbac,
    ) {
    }

    public function index(Request $request)
    {
        $viewer = $request->user();
        if ($viewer === null) {
            return redirect()->route('admin.login');
        }

        $users = User::query()
            ->select(['id', 'name', 'email'])
            ->orderBy('name')
            ->get();

        $requestedUserId = $request->integer('user_id');
        $previewUser = $requestedUserId !== null
            ? User::query()->whereKey($requestedUserId)->first(['id', 'name', 'email'])
            : null;

        if ($previewUser === null) {
            $previewUser = $viewer;
        }

        $branchIds = $this->branchAccess->accessibleBranchIds($previewUser);

        $branches = Branch::query()
            ->whereIn('id', $branchIds)
            ->with(['company:id,name'])
            ->orderBy('company_id')
            ->orderBy('name')
            ->get();

        $branchId = $request->integer('branch_id');
        if (! in_array($branchId, $branchIds, true)) {
            $branchId = null;
        }

        $menuTree = [];
        $accessByMenuId = [];
        $accessCounts = ['view' => 0, 'create' => 0, 'update' => 0, 'delete' => 0];

        if (is_int($branchId)) {
            $menuTree = $this->menus->menusFor($previewUser, $branchId);

            $permissionScopes = $this->rbac->permissionsByBranch($previewUser, $branchId);
            [$accessByMenuId, $accessCounts] = $this->menuCrudAccess($menuTree, $permissionScopes);
        }

        return view('admin.menu_preview.index', [
            'users' => $users,
            'previewUser' => $previewUser,
            'branches' => $branches,
            'branchId' => $branchId,
            'menuTree' => $menuTree,
            'accessByMenuId' => $accessByMenuId,
            'accessCounts' => $accessCounts,
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $menuTree
     * @param  array<string, mixed>  $permissionScopes
     * @return array{0: array<int, array{view:bool,create:bool,update:bool,delete:bool}>, 1: array{view:int,create:int,update:int,delete:int}}
     */
    private function menuCrudAccess(array $menuTree, array $permissionScopes): array
    {
        $menuIds = $this->collectMenuIds($menuTree);
        if ($menuIds === []) {
            return [[], ['view' => 0, 'create' => 0, 'update' => 0, 'delete' => 0]];
        }

        $menus = Menu::query()
            ->select(['id'])
            ->whereIn('id', $menuIds)
            ->with(['permissions:id,slug'])
            ->get();

        $accessByMenuId = [];
        $counts = ['view' => 0, 'create' => 0, 'update' => 0, 'delete' => 0];

        foreach ($menus as $menu) {
            $flags = ['view' => false, 'create' => false, 'update' => false, 'delete' => false];

            foreach ($menu->permissions as $perm) {
                $slug = (string) $perm->slug;
                if (! array_key_exists($slug, $permissionScopes)) {
                    continue;
                }

                $parts = explode('.', $slug);
                $action = count($parts) >= 2 ? (string) end($parts) : '';

                if (array_key_exists($action, $flags)) {
                    $flags[$action] = true;
                }
            }

            $accessByMenuId[(int) $menu->id] = $flags;

            foreach (['view', 'create', 'update', 'delete'] as $action) {
                if ($flags[$action]) {
                    $counts[$action]++;
                }
            }
        }

        return [$accessByMenuId, $counts];
    }

    /**
     * @param  array<int, array<string, mixed>>  $nodes
     * @return array<int>
     */
    private function collectMenuIds(array $nodes): array
    {
        $result = [];

        foreach ($nodes as $node) {
            $id = $node['id'] ?? null;
            if (is_int($id)) {
                $result[] = $id;
            }

            $children = $node['children'] ?? null;
            if (is_array($children)) {
                foreach ($this->collectMenuIds($children) as $childId) {
                    $result[] = $childId;
                }
            }
        }

        $result = array_values(array_unique(array_map('intval', $result)));
        sort($result);

        return $result;
    }
}