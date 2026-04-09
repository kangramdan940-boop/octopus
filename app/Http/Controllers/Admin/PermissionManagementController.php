<?php declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PermissionManagementController extends Controller
{
    public function index()
    {
        $permissions = Permission::query()->orderBy('slug')->get();

        return view('admin.rbac.permissions.index', [
            'permissions' => $permissions,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:150', 'regex:/^[a-z0-9]+(?:\\.[a-z0-9]+)+$/', 'unique:permissions,slug'],
        ]);

        Permission::query()->create($data);

        return redirect()->route('admin.rbac.permissions.index')->with('status', 'Permission berhasil dibuat.');
    }

    public function generateCrud(Request $request)
    {
        $data = $request->validate([
            'resource' => ['required', 'string', 'max:80'],
            'label' => ['nullable', 'string', 'max:80'],
        ]);

        $resource = (string) $data['resource'];
        $resourceSlug = (string) Str::of($resource)->trim()->lower()->snake();

        if ($resourceSlug === '') {
            return redirect()->route('admin.rbac.permissions.index')->with('status', 'Resource tidak valid.');
        }

        if (! preg_match('/^[a-z0-9_]+$/', $resourceSlug)) {
            return redirect()->route('admin.rbac.permissions.index')->with('status', 'Resource hanya boleh huruf kecil, angka, atau underscore.');
        }

        $labelRaw = isset($data['label']) && is_string($data['label']) && trim($data['label']) !== '' ? trim((string) $data['label']) : $resource;
        $label = (string) Str::of($labelRaw)->trim()->headline();

        $actions = ['view', 'create', 'update', 'delete'];

        $created = 0;
        $skipped = 0;

        DB::transaction(function () use ($resourceSlug, $label, $actions, &$created, &$skipped): void {
            foreach ($actions as $action) {
                $slug = $resourceSlug.'.'.$action;
                $name = $label.' '.Str::of($action)->headline();

                $exists = Permission::query()->where('slug', $slug)->exists();
                if ($exists) {
                    $skipped++;
                    continue;
                }

                Permission::query()->create([
                    'name' => (string) $name,
                    'slug' => $slug,
                ]);

                $created++;
            }
        });

        return redirect()->route('admin.rbac.permissions.index')->with('status', "Generate CRUD selesai. Dibuat: {$created}, dilewati: {$skipped}.");
    }

    public function edit(Permission $permission)
    {
        return view('admin.rbac.permissions.edit', [
            'permission' => $permission,
        ]);
    }

    public function update(Request $request, Permission $permission)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => [
                'required',
                'string',
                'max:150',
                'regex:/^[a-z0-9]+(?:\\.[a-z0-9]+)+$/',
                Rule::unique('permissions', 'slug')->ignore($permission->id),
            ],
        ]);

        $permission->fill($data)->save();

        return redirect()->route('admin.rbac.permissions.index')->with('status', 'Permission berhasil diupdate.');
    }

    public function destroy(Permission $permission)
    {
        $permission->delete();

        return redirect()->route('admin.rbac.permissions.index')->with('status', 'Permission berhasil dihapus.');
    }
}