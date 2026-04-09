<?php declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Role;
use App\Models\User;
use App\Services\ForceLogoutService;
use App\Services\RbacService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserRoleManagementController extends Controller
{
    public function __construct(
        private readonly RbacService $rbac,
        private readonly ForceLogoutService $forceLogout,
    ) {
    }

    public function index(Request $request)
    {
        $filterUserId = $request->integer('user_id');

        $users = User::query()
            ->select(['id', 'name', 'email'])
            ->orderBy('name')
            ->get();

        $branches = Branch::query()
            ->with(['company:id,name'])
            ->orderBy('company_id')
            ->orderBy('name')
            ->get();

        $roles = Role::query()->orderBy('slug')->get();

        $assignmentsQuery = DB::table('user_roles')
            ->join('users', 'users.id', '=', 'user_roles.user_id')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->join('branches', 'branches.id', '=', 'user_roles.branch_id')
            ->join('companies', 'companies.id', '=', 'branches.company_id')
            ->select([
                'user_roles.user_id',
                'user_roles.role_id',
                'user_roles.branch_id',
                'user_roles.expires_at',
                'users.name as user_name',
                'users.email as user_email',
                'roles.name as role_name',
                'roles.slug as role_slug',
                'branches.name as branch_name',
                'companies.name as company_name',
            ]);

        if (is_int($filterUserId)) {
            $assignmentsQuery->where('user_roles.user_id', $filterUserId);
        }

        $assignments = $assignmentsQuery
            ->orderBy('users.name')
            ->orderBy('companies.name')
            ->orderBy('branches.name')
            ->orderBy('roles.slug')
            ->get();

        return view('admin.rbac.user_roles.index', [
            'users' => $users,
            'branches' => $branches,
            'roles' => $roles,
            'assignments' => $assignments,
            'filterUserId' => $filterUserId,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'expires_at' => ['nullable', 'date'],
        ]);

        DB::table('user_roles')->updateOrInsert(
            [
                'user_id' => (int) $data['user_id'],
                'role_id' => (int) $data['role_id'],
                'branch_id' => (int) $data['branch_id'],
            ],
            [
                'expires_at' => $data['expires_at'] ?? null,
                'updated_at' => now(),
                'created_at' => now(),
            ],
        );

        $userId = (int) $data['user_id'];
        $branchId = (int) $data['branch_id'];

        $this->rbac->forgetUserBranchCache($userId, $branchId);
        $this->forceLogout->forceLogoutUserIds([$userId]);

        return redirect()->route('admin.rbac.user_roles.index')->with('status', 'User role berhasil disimpan.');
    }

    public function destroy(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer'],
            'role_id' => ['required', 'integer'],
            'branch_id' => ['required', 'integer'],
        ]);

        DB::table('user_roles')
            ->where('user_id', (int) $data['user_id'])
            ->where('role_id', (int) $data['role_id'])
            ->where('branch_id', (int) $data['branch_id'])
            ->delete();

        $userId = (int) $data['user_id'];
        $branchId = (int) $data['branch_id'];

        $this->rbac->forgetUserBranchCache($userId, $branchId);
        $this->forceLogout->forceLogoutUserIds([$userId]);

        return redirect()->route('admin.rbac.user_roles.index')->with('status', 'User role berhasil dihapus.');
    }
}