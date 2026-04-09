<?php declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RoleManagementController extends Controller
{
    public function index()
    {
        $roles = Role::query()->orderBy('slug')->get();

        return view('admin.rbac.roles.index', [
            'roles' => $roles,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:150', 'regex:/^[a-z0-9]+(?:[._-][a-z0-9]+)*$/', 'unique:roles,slug'],
        ]);

        Role::query()->create($data);

        return redirect()->route('admin.rbac.roles.index')->with('status', 'Role berhasil dibuat.');
    }

    public function edit(Role $role)
    {
        return view('admin.rbac.roles.edit', [
            'role' => $role,
        ]);
    }

    public function update(Request $request, Role $role)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => [
                'required',
                'string',
                'max:150',
                'regex:/^[a-z0-9]+(?:[._-][a-z0-9]+)*$/',
                Rule::unique('roles', 'slug')->ignore($role->id),
            ],
        ]);

        $role->fill($data)->save();

        return redirect()->route('admin.rbac.roles.index')->with('status', 'Role berhasil diupdate.');
    }

    public function destroy(Role $role)
    {
        $role->delete();

        return redirect()->route('admin.rbac.roles.index')->with('status', 'Role berhasil dihapus.');
    }
}