<?php declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\User;
use App\Services\BranchAccessService;
use App\Services\RbacService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(
        private readonly BranchAccessService $branchAccess,
        private readonly RbacService $rbac,
    ) {
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()->where('email', $data['email'])->first();

        if ($user === null || ! Hash::check($data['password'], (string) $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Kredensial tidak valid.'],
            ]);
        }

        if (! (bool) $user->is_active) {
            throw ValidationException::withMessages([
                'email' => ['Akun dinonaktifkan.'],
            ]);
        }

        $branchIds = $this->branchAccess->accessibleBranchIds($user);

        $branches = Branch::query()
            ->whereIn('id', $branchIds)
            ->with(['company:id,name'])
            ->orderBy('company_id')
            ->orderBy('name')
            ->get()
            ->map(function (Branch $branch) use ($user): array {
                $roles = $this->rbac->rolesByBranch($user, (int) $branch->id);
                $permissionScopes = $this->rbac->permissionsByBranch($user, (int) $branch->id);

                $permissions = [];
                foreach ($permissionScopes as $slug => $scope) {
                    $permissions[] = [
                        'slug' => (string) $slug,
                        'scope' => $scope->value,
                    ];
                }

                return [
                    'branch' => [
                        'id' => (int) $branch->id,
                        'company_id' => (int) $branch->company_id,
                        'company' => [
                            'id' => (int) $branch->company->id,
                            'name' => (string) $branch->company->name,
                        ],
                        'name' => (string) $branch->name,
                    ],
                    'roles' => $roles,
                    'permissions' => $permissions,
                ];
            })
            ->all();

        $token = $user->createToken('api', ['branch:none'])->plainTextToken;

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'active_branch_id' => null,
            'user' => [
                'id' => (int) $user->id,
                'name' => (string) $user->name,
                'email' => (string) $user->email,
            ],
            'branches' => $branches,
        ]);
    }
}