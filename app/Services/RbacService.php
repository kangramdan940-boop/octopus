<?php declare(strict_types=1);

namespace App\Services;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\PermissionScope;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class RbacService
{
    public function __construct(
        private readonly BranchAccessService $branchAccess,
    ) {
    }

    public function hasPermission(User $user, string $permissionSlug, int $branchId): bool
    {
        $permissions = $this->permissionsByBranch($user, $branchId);

        return array_key_exists($permissionSlug, $permissions);
    }

    /**
     * @return array<string, PermissionScope> key: permission.slug
     */
    public function permissionsByBranch(User $user, int $branchId): array
    {
        if (! $this->branchAccess->userHasAccess($user, $branchId)) {
            return [];
        }

        $key = $this->cacheKey($user->id, $branchId);

        return Cache::remember($key, now()->addMinutes(15), function () use ($user, $branchId): array {
            $rows = Permission::query()
                ->select(['permissions.slug', 'role_permissions.scope'])
                ->join('role_permissions', 'permissions.id', '=', 'role_permissions.permission_id')
                ->join('user_roles', 'role_permissions.role_id', '=', 'user_roles.role_id')
                ->where('user_roles.user_id', $user->id)
                ->where('user_roles.branch_id', $branchId)
                ->where(function ($q): void {
                    $q->whereNull('user_roles.expires_at')->orWhere('user_roles.expires_at', '>', now());
                })
                ->get();

            $result = [];

            foreach ($rows as $row) {
                $slug = (string) $row->slug;
                $scope = PermissionScope::fromString((string) $row->scope);

                if (! isset($result[$slug])) {
                    $result[$slug] = $scope;
                    continue;
                }

                if ($scope->rank() > $result[$slug]->rank()) {
                    $result[$slug] = $scope;
                }
            }

            return $result;
        });
    }

    /**
     * @return array<int, array{id:int,name:string,slug:string}>
     */
    public function rolesByBranch(User $user, int $branchId): array
    {
        if (! $this->branchAccess->userHasAccess($user, $branchId)) {
            return [];
        }

        return Role::query()
            ->select(['roles.id', 'roles.name', 'roles.slug'])
            ->join('user_roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.user_id', $user->id)
            ->where('user_roles.branch_id', $branchId)
            ->where(function ($q): void {
                $q->whereNull('user_roles.expires_at')->orWhere('user_roles.expires_at', '>', now());
            })
            ->distinct()
            ->orderBy('roles.slug')
            ->get()
            ->map(fn ($r) => [
                'id' => (int) $r->id,
                'name' => (string) $r->name,
                'slug' => (string) $r->slug,
            ])
            ->all();
    }

    public function forgetUserBranchCache(int $userId, int $branchId): void
    {
        Cache::forget($this->cacheKey($userId, $branchId));
    }

    private function cacheKey(int $userId, int $branchId): string
    {
        return "user_permissions:{$userId}:{$branchId}";
    }
}