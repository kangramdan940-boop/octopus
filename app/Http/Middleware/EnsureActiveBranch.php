<?php declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\BranchAccessService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveBranch
{
    public function __construct(
        private readonly BranchAccessService $branchAccess,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user === null) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $token = $user->currentAccessToken();
        $abilities = is_array($token?->abilities) ? $token->abilities : [];

        $branchId = null;
        foreach ($abilities as $ability) {
            $ability = (string) $ability;
            if (str_starts_with($ability, 'branch:')) {
                $candidate = substr($ability, strlen('branch:'));
                if (ctype_digit($candidate)) {
                    $branchId = (int) $candidate;
                    break;
                }
            }
        }

        if ($branchId === null) {
            return response()->json(['message' => 'Branch belum dipilih'], 400);
        }

        if (! $this->branchAccess->userHasAccess($user, $branchId)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $request->attributes->set('active_branch_id', $branchId);

        return $next($request);
    }
}