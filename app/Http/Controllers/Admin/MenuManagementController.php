<?php declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Permission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MenuManagementController extends Controller
{
    public function index()
    {
        $menus = Menu::query()
            ->orderByRaw('COALESCE(`order`, 0) ASC')
            ->orderBy('id')
            ->get();

        $permissions = Permission::query()->orderBy('slug')->get();

        return view('admin.rbac.menus.index', [
            'menus' => $menus,
            'permissions' => $permissions,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:150', 'regex:/^[a-z0-9]+(?:[._-][a-z0-9]+)*$/', 'unique:menus,slug'],
            'parent_id' => ['nullable', 'integer', 'exists:menus,id'],
            'route' => ['required', 'string', 'max:255'],
            'icon' => ['nullable', 'string', 'max:100'],
            'order' => ['nullable', 'integer'],
            'permission_ids' => ['nullable', 'array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ]);

        $menu = Menu::query()->create([
            'name' => $data['name'],
            'slug' => $data['slug'],
            'parent_id' => $data['parent_id'] ?? null,
            'route' => $data['route'],
            'icon' => $data['icon'] ?? null,
            'order' => $data['order'] ?? null,
        ]);

        $permissionIds = is_array($data['permission_ids'] ?? null) ? $data['permission_ids'] : [];
        $menu->permissions()->sync($permissionIds);

        return redirect()->route('admin.rbac.menus.index')->with('status', 'Menu berhasil dibuat.');
    }

    public function edit(Menu $menu)
    {
        $menus = Menu::query()
            ->where('id', '!=', $menu->id)
            ->orderByRaw('COALESCE(`order`, 0) ASC')
            ->orderBy('id')
            ->get();

        $permissions = Permission::query()->orderBy('slug')->get();
        $selectedPermissionIds = $menu->permissions()->pluck('permissions.id')->map(fn ($v) => (int) $v)->all();

        return view('admin.rbac.menus.edit', [
            'menu' => $menu,
            'menus' => $menus,
            'permissions' => $permissions,
            'selectedPermissionIds' => $selectedPermissionIds,
        ]);
    }

    public function update(Request $request, Menu $menu)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => [
                'required',
                'string',
                'max:150',
                'regex:/^[a-z0-9]+(?:[._-][a-z0-9]+)*$/',
                Rule::unique('menus', 'slug')->ignore($menu->id),
            ],
            'parent_id' => ['nullable', 'integer', 'exists:menus,id', 'not_in:'.$menu->id],
            'route' => ['required', 'string', 'max:255'],
            'icon' => ['nullable', 'string', 'max:100'],
            'order' => ['nullable', 'integer'],
            'permission_ids' => ['nullable', 'array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ]);

        $menu->fill([
            'name' => $data['name'],
            'slug' => $data['slug'],
            'parent_id' => $data['parent_id'] ?? null,
            'route' => $data['route'],
            'icon' => $data['icon'] ?? null,
            'order' => $data['order'] ?? null,
        ])->save();

        $permissionIds = is_array($data['permission_ids'] ?? null) ? $data['permission_ids'] : [];
        $menu->permissions()->sync($permissionIds);

        return redirect()->route('admin.rbac.menus.edit', $menu)->with('status', 'Menu berhasil diupdate.');
    }

    public function reorder(Request $request)
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer', 'distinct', 'exists:menus,id'],
            'items.*.parent_id' => ['nullable', 'integer', 'exists:menus,id'],
            'items.*.order' => ['required', 'integer', 'min:1'],
        ]);

        $items = is_array($data['items'] ?? null) ? $data['items'] : [];

        $ids = [];
        $parentById = [];

        foreach ($items as $item) {
            $id = isset($item['id']) ? (int) $item['id'] : 0;
            $parentId = array_key_exists('parent_id', $item) && $item['parent_id'] !== null ? (int) $item['parent_id'] : null;

            $ids[] = $id;
            $parentById[$id] = $parentId;
        }

        $ids = array_values(array_unique(array_map('intval', $ids)));
        sort($ids);

        $totalMenus = Menu::query()->count();
        if ($totalMenus !== count($ids)) {
            return response()->json([
                'message' => 'Payload harus memuat semua menu sebelum susunan disimpan.',
            ], 422);
        }

        foreach ($parentById as $id => $parentId) {
            if ($parentId === null) {
                continue;
            }

            if ($parentId === (int) $id) {
                return response()->json(['message' => 'Parent tidak boleh dirinya sendiri.'], 422);
            }

            if (! in_array((int) $parentId, $ids, true)) {
                return response()->json(['message' => 'Parent menu tidak valid.'], 422);
            }
        }

        foreach ($ids as $id) {
            $seen = [];
            $cur = $id;

            while (true) {
                $parent = $parentById[$cur] ?? null;
                if ($parent === null) {
                    break;
                }

                if ($parent === $id) {
                    return response()->json(['message' => 'Susunan menu tidak valid (cycle terdeteksi).'], 422);
                }

                if (isset($seen[$parent])) {
                    return response()->json(['message' => 'Susunan menu tidak valid (cycle terdeteksi).'], 422);
                }

                $seen[$parent] = true;
                $cur = $parent;
            }
        }

        DB::transaction(function () use ($items): void {
            foreach ($items as $item) {
                $id = (int) $item['id'];
                $parentId = array_key_exists('parent_id', $item) && $item['parent_id'] !== null ? (int) $item['parent_id'] : null;
                $order = (int) $item['order'];

                Menu::query()
                    ->whereKey($id)
                    ->update([
                        'parent_id' => $parentId,
                        'order' => $order,
                    ]);
            }
        });

        return response()->json([
            'ok' => true,
        ]);
    }

    public function destroy(Menu $menu)
    {
        $menu->delete();

        return redirect()->route('admin.rbac.menus.index')->with('status', 'Menu berhasil dihapus.');
    }
}