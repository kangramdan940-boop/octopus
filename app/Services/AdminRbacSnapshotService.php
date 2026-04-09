<?php declare(strict_types=1);

namespace App\Services;

use App\Models\Branch;
use App\Models\User;

class AdminRbacSnapshotService
{
    public function __construct(
        private readonly BranchAccessService $branchAccess,
        private readonly RbacService $rbac,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function build(User $user): array
    {
        $branchIds = $this->branchAccess->accessibleBranchIds($user);

        $branches = Branch::query()
            ->whereIn('id', $branchIds)
            ->with(['company:id,name'])
            ->orderBy('company_id')
            ->orderBy('name')
            ->get()
            ->map(fn (Branch $b) => [
                'id' => (int) $b->id,
                'company_id' => (int) $b->company_id,
                'company_name' => (string) $b->company->name,
                'name' => (string) $b->name,
            ])
            ->all();

        $rolesByBranch = [];
        $permissionsByBranch = [];

        foreach ($branchIds as $branchId) {
            $rolesByBranch[$branchId] = $this->rbac->rolesByBranch($user, $branchId);

            $scopes = $this->rbac->permissionsByBranch($user, $branchId);

            $permissionList = [];
            foreach ($scopes as $slug => $scope) {
                $permissionList[] = [
                    'slug' => (string) $slug,
                    'scope' => $scope->value,
                ];
            }

            $permissionsByBranch[$branchId] = $permissionList;
        }

        return [
            'user_id' => (int) $user->id,
            'branches' => $branches,
            'roles_by_branch' => $rolesByBranch,
            'permissions_by_branch' => $permissionsByBranch,
            'generated_at' => now()->toIso8601String(),
        ];
    }
}