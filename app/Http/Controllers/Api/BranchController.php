<?php declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\BranchAccessService;
use Illuminate\Http\Request;

class BranchController extends Controller
{
    public function __construct(
        private readonly BranchAccessService $branchAccess,
    ) {
    }

    public function selectBranch(Request $request)
    {
        $user = $request->user();
        if ($user === null) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $data = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
        ]);

        $branchId = (int) $data['branch_id'];

        if (! $this->branchAccess->userHasAccess($user, $branchId)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $currentToken = $user->currentAccessToken();
        if ($currentToken !== null) {
            $currentToken->delete();
        }

        $token = $user->createToken('api', ["branch:{$branchId}"])->plainTextToken;

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'active_branch_id' => $branchId,
        ]);
    }
}