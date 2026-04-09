<?php declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\RbacService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    public function __construct(
        private readonly RbacService $rbac,
    ) {
    }

    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();
        if ($user === null) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $branchId = $request->attributes->get('active_branch_id');
        if (! is_int($branchId)) {
            return response()->json(['message' => 'Branch context tidak tersedia'], 400);
        }

        if (! $this->rbac->hasPermission($user, $permission, $branchId)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        return $next($request);
    }
}