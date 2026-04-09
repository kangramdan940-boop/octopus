<?php declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class BranchAccessService
{
    public function userHasAccess(User $user, int $branchId): bool
    {
        $inUserBranches = DB::table('user_branches')
            ->where('user_id', $user->id)
            ->where('branch_id', $branchId)
            ->exists();

        if ($inUserBranches) {
            return true;
        }

        return DB::table('user_roles')
            ->where('user_id', $user->id)
            ->where('branch_id', $branchId)
            ->where(function ($q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->exists();
    }

    /**
     * @return array<int>
     */
    public function accessibleBranchIds(User $user): array
    {
        $branchIdsFromMembership = DB::table('user_branches')
            ->where('user_id', $user->id)
            ->pluck('branch_id')
            ->all();

        $branchIdsFromRoles = DB::table('user_roles')
            ->where('user_id', $user->id)
            ->where(function ($q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->pluck('branch_id')
            ->all();

        $merged = array_values(array_unique(array_map('intval', array_merge($branchIdsFromMembership, $branchIdsFromRoles))));
        sort($merged);

        return $merged;
    }
}