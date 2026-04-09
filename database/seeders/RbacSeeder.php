<?php declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Menu;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::query()->firstOrCreate(
            ['name' => 'Default Company'],
            ['name' => 'Default Company'],
        );

        $branchA = Branch::query()->firstOrCreate(
            ['company_id' => $company->id, 'name' => 'Cabang A'],
            ['company_id' => $company->id, 'name' => 'Cabang A'],
        );

        $branchB = Branch::query()->firstOrCreate(
            ['company_id' => $company->id, 'name' => 'Cabang B'],
            ['company_id' => $company->id, 'name' => 'Cabang B'],
        );

        $roles = [
            'admin' => Role::query()->firstOrCreate(['slug' => 'admin'], ['name' => 'Admin', 'slug' => 'admin']),
            'manager' => Role::query()->firstOrCreate(['slug' => 'manager'], ['name' => 'Manager', 'slug' => 'manager']),
            'staff' => Role::query()->firstOrCreate(['slug' => 'staff'], ['name' => 'Staff', 'slug' => 'staff']),
        ];

        $permissionsSeed = [
            ['name' => 'User View', 'slug' => 'user.view'],
            ['name' => 'User Create', 'slug' => 'user.create'],
            ['name' => 'User Update', 'slug' => 'user.update'],
            ['name' => 'User Delete', 'slug' => 'user.delete'],
            ['name' => 'Order View', 'slug' => 'order.view'],
            ['name' => 'Order Create', 'slug' => 'order.create'],
            ['name' => 'Order Update', 'slug' => 'order.update'],
            ['name' => 'Order Delete', 'slug' => 'order.delete'],
            ['name' => 'Order Approve', 'slug' => 'order.approve'],
        ];

        $permissions = [];
        foreach ($permissionsSeed as $p) {
            $permissions[$p['slug']] = Permission::query()->firstOrCreate(
                ['slug' => $p['slug']],
                ['name' => $p['name'], 'slug' => $p['slug']],
            );
        }

        $attachRolePermissions = function (Role $role, array $scopesBySlug): void {
            foreach ($scopesBySlug as $slug => $scope) {
                $permissionId = Permission::query()->where('slug', $slug)->value('id');
                if (! is_int($permissionId)) {
                    continue;
                }

                DB::table('role_permissions')->updateOrInsert(
                    ['role_id' => $role->id, 'permission_id' => $permissionId],
                    ['scope' => $scope, 'updated_at' => now(), 'created_at' => now()],
                );
            }
        };

        $allScopes = [];
        foreach (array_keys($permissions) as $slug) {
            $allScopes[$slug] = 'all';
        }

        $branchScopes = [];
        foreach (array_keys($permissions) as $slug) {
            $branchScopes[$slug] = 'branch';
        }

        $ownScopes = [
            'user.view' => 'own',
            'order.view' => 'own',
            'order.create' => 'own',
            'order.update' => 'own',
        ];

        $attachRolePermissions($roles['admin'], $allScopes);
        $attachRolePermissions($roles['manager'], $branchScopes);
        $attachRolePermissions($roles['staff'], $ownScopes);

        $masterMenu = Menu::query()->firstOrCreate(
            ['slug' => 'master'],
            ['name' => 'Master', 'slug' => 'master', 'parent_id' => null, 'route' => '/master', 'icon' => 'settings', 'order' => 10],
        );

        $userMenu = Menu::query()->firstOrCreate(
            ['slug' => 'master.users'],
            ['name' => 'Users', 'slug' => 'master.users', 'parent_id' => $masterMenu->id, 'route' => '/users', 'icon' => 'users', 'order' => 10],
        );

        $orderMenu = Menu::query()->firstOrCreate(
            ['slug' => 'orders'],
            ['name' => 'Orders', 'slug' => 'orders', 'parent_id' => null, 'route' => '/orders', 'icon' => 'shopping-cart', 'order' => 20],
        );

        $linkMenuPermission = function (Menu $menu, string $permissionSlug): void {
            $permissionId = Permission::query()->where('slug', $permissionSlug)->value('id');
            if (! is_int($permissionId)) {
                return;
            }

            DB::table('menu_permissions')->updateOrInsert(
                ['menu_id' => $menu->id, 'permission_id' => $permissionId],
                ['updated_at' => now(), 'created_at' => now()],
            );
        };

        $linkMenuPermission($userMenu, 'user.view');
        $linkMenuPermission($orderMenu, 'order.view');

        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@example.com'],
            ['name' => 'Admin', 'email' => 'admin@example.com', 'password' => Hash::make('password')],
        );

        DB::table('user_branches')->updateOrInsert(
            ['user_id' => $admin->id, 'branch_id' => $branchA->id],
            ['updated_at' => now(), 'created_at' => now()],
        );

        DB::table('user_branches')->updateOrInsert(
            ['user_id' => $admin->id, 'branch_id' => $branchB->id],
            ['updated_at' => now(), 'created_at' => now()],
        );

        DB::table('user_roles')->updateOrInsert(
            ['user_id' => $admin->id, 'role_id' => $roles['admin']->id, 'branch_id' => $branchA->id],
            ['expires_at' => null, 'updated_at' => now(), 'created_at' => now()],
        );

        DB::table('user_roles')->updateOrInsert(
            ['user_id' => $admin->id, 'role_id' => $roles['admin']->id, 'branch_id' => $branchB->id],
            ['expires_at' => null, 'updated_at' => now(), 'created_at' => now()],
        );
    }
}