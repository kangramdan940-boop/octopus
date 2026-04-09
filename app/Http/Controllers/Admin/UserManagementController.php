<?php declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\User;
use App\Services\ForceLogoutService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    public function __construct(
        private readonly ForceLogoutService $forceLogout,
    ) {
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $users = User::query()
            ->with(['branches.company'])
            ->when($q !== '', function ($query) use ($q): void {
                $query->where(function ($q2) use ($q): void {
                    $q2->where('name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%");
                });
            })
            ->orderBy('name')
            ->get();

        $accessSummaryByUserId = $this->accessSummaryByUserId();

        return view('admin.users.index', [
            'users' => $users,
            'q' => $q,
            'accessSummaryByUserId' => $accessSummaryByUserId,
        ]);
    }

    public function create()
    {
        $branches = Branch::query()
            ->with(['company:id,name'])
            ->orderBy('company_id')
            ->orderBy('name')
            ->get();

        return view('admin.users.create', [
            'branches' => $branches,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'branch_ids' => ['nullable', 'array'],
            'branch_ids.*' => ['integer', 'exists:branches,id'],
        ]);

        $user = User::query()->create([
            'name' => (string) $data['name'],
            'email' => (string) $data['email'],
            'password' => Hash::make((string) $data['password']),
        ]);

        $branchIds = is_array($data['branch_ids'] ?? null) ? array_values(array_unique(array_map('intval', $data['branch_ids']))) : [];
        $user->branches()->sync($branchIds);

        return redirect()->route('admin.users.show', $user)->with('status', 'User berhasil dibuat.');
    }

    public function show(Request $request, User $user)
    {
        $tab = (string) $request->query('tab', 'detail');
        if (! in_array($tab, ['detail', 'security'], true)) {
            $tab = 'detail';
        }

        $user->load(['branches.company']);

        $roleParts = $this->accessSummaryByUserId()[$user->id] ?? [];

        return view('admin.users.show', [
            'user' => $user,
            'roleParts' => $roleParts,
            'tab' => $tab,
        ]);
    }

    public function enable(Request $request, User $user)
    {
        if ((int) $request->user()?->id === (int) $user->id) {
            return redirect()->route('admin.users.show', $user)->with('status', 'Tidak bisa mengaktifkan/menonaktifkan akun sendiri dari sini.');
        }

        if ((bool) $user->is_active) {
            return redirect()->route('admin.users.show', [$user, 'tab' => 'security'])->with('status', 'User sudah aktif.');
        }

        $user->forceFill([
            'is_active' => true,
            'disabled_at' => null,
        ])->save();

        $this->forceLogout->forceLogoutUserIds([(int) $user->id]);

        return redirect()->route('admin.users.show', [$user, 'tab' => 'security'])->with('status', 'User berhasil diaktifkan.');
    }

    public function disable(Request $request, User $user)
    {
        if ((int) $request->user()?->id === (int) $user->id) {
            return redirect()->route('admin.users.show', $user)->with('status', 'Tidak bisa mengaktifkan/menonaktifkan akun sendiri dari sini.');
        }

        if (! (bool) $user->is_active) {
            return redirect()->route('admin.users.show', [$user, 'tab' => 'security'])->with('status', 'User sudah nonaktif.');
        }

        $user->forceFill([
            'is_active' => false,
            'disabled_at' => now(),
        ])->save();

        $this->forceLogout->forceLogoutUserIds([(int) $user->id]);

        return redirect()->route('admin.users.show', [$user, 'tab' => 'security'])->with('status', 'User berhasil dinonaktifkan (force logout).');
    }

    public function edit(User $user)
    {
        $user->load(['branches']);

        $branches = Branch::query()
            ->with(['company:id,name'])
            ->orderBy('company_id')
            ->orderBy('name')
            ->get();

        return view('admin.users.edit', [
            'user' => $user,
            'branches' => $branches,
        ]);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'branch_ids' => ['nullable', 'array'],
            'branch_ids.*' => ['integer', 'exists:branches,id'],
        ]);

        $payload = [
            'name' => (string) $data['name'],
            'email' => (string) $data['email'],
        ];

        $password = $data['password'] ?? null;
        if (is_string($password) && $password !== '') {
            $payload['password'] = Hash::make($password);
        }

        $user->fill($payload)->save();

        $branchIds = is_array($data['branch_ids'] ?? null) ? array_values(array_unique(array_map('intval', $data['branch_ids']))) : [];
        $user->branches()->sync($branchIds);

        return redirect()->route('admin.users.show', $user)->with('status', 'User berhasil diupdate.');
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function accessSummaryByUserId(): array
    {
        $rows = DB::table('user_roles')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->join('branches', 'branches.id', '=', 'user_roles.branch_id')
            ->join('companies', 'companies.id', '=', 'branches.company_id')
            ->select([
                'user_roles.user_id',
                'user_roles.branch_id',
                'roles.slug as role_slug',
                'companies.name as company_name',
                'branches.name as branch_name',
            ])
            ->orderBy('companies.name')
            ->orderBy('branches.name')
            ->orderBy('roles.slug')
            ->get();

        $byUser = [];
        foreach ($rows as $r) {
            $userId = (int) $r->user_id;
            $branchId = (int) $r->branch_id;

            $byUser[$userId] ??= [];
            $byUser[$userId][$branchId] ??= [
                'company' => (string) $r->company_name,
                'branch' => (string) $r->branch_name,
                'roles' => [],
            ];

            $byUser[$userId][$branchId]['roles'][] = (string) $r->role_slug;
        }

        $accessSummaryByUserId = [];
        foreach ($byUser as $userId => $branches) {
            $parts = [];
            foreach ($branches as $data) {
                $roles = array_values(array_unique(array_map('strval', $data['roles'])));
                sort($roles);

                $parts[] = $data['company'].' — '.$data['branch'].': '.implode(', ', $roles);
            }
            $accessSummaryByUserId[(int) $userId] = $parts;
        }

        return $accessSummaryByUserId;
    }
}