<?php declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class ForceLogoutService
{
    /**
     * @param  array<int>  $userIds
     */
    public function forceLogoutUserIds(array $userIds): void
    {
        $ids = array_values(array_unique(array_map('intval', $userIds)));
        $ids = array_values(array_filter($ids, fn (int $id): bool => $id > 0));

        if ($ids === []) {
            return;
        }

        DB::table('sessions')
            ->whereIn('user_id', $ids)
            ->delete();

        DB::table('personal_access_tokens')
            ->where('tokenable_type', User::class)
            ->whereIn('tokenable_id', $ids)
            ->delete();
    }
}