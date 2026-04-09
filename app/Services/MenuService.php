<?php declare(strict_types=1);

namespace App\Services;

use App\Models\Menu;
use App\Models\User;

class MenuService
{
    public function __construct(
        private readonly RbacService $rbac,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function menusFor(User $user, int $branchId): array
    {
        $permissionScopes = $this->rbac->permissionsByBranch($user, $branchId);
        $allowed = array_fill_keys(array_keys($permissionScopes), true);

        $menus = Menu::query()
            ->with(['permissions:id,slug'])
            ->orderByRaw('COALESCE(`order`, 0) ASC')
            ->orderBy('id')
            ->get();

        $byId = [];
        $childrenByParent = [];

        foreach ($menus as $menu) {
            $permSlugs = $menu->permissions->pluck('slug')->map(fn ($s) => (string) $s)->all();

            $isAllowed = false;
            foreach ($permSlugs as $slug) {
                if (isset($allowed[$slug])) {
                    $isAllowed = true;
                    break;
                }
            }

            $byId[(int) $menu->id] = [
                'id' => (int) $menu->id,
                'name' => (string) $menu->name,
                'slug' => (string) $menu->slug,
                'route' => (string) $menu->route,
                'icon' => $menu->icon !== null ? (string) $menu->icon : null,
                'order' => $menu->order !== null ? (int) $menu->order : null,
                'parent_id' => $menu->parent_id !== null ? (int) $menu->parent_id : null,
                '_allowed' => $isAllowed,
            ];

            $parentId = $menu->parent_id !== null ? (int) $menu->parent_id : 0;
            $childrenByParent[$parentId] ??= [];
            $childrenByParent[$parentId][] = (int) $menu->id;
        }

        $build = function (int $parentId) use (&$build, $byId, $childrenByParent): array {
            $result = [];

            foreach ($childrenByParent[$parentId] ?? [] as $id) {
                $node = $byId[$id] ?? null;
                if ($node === null) {
                    continue;
                }

                $children = $build($id);
                $allowedByChildren = count($children) > 0;

                if (! $node['_allowed'] && ! $allowedByChildren) {
                    continue;
                }

                unset($node['_allowed'], $node['parent_id']);
                $node['children'] = $children;

                $result[] = $node;
            }

            return $result;
        };

        return $build(0);
    }
}