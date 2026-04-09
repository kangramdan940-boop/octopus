<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\BranchManagementController;
use App\Http\Controllers\Admin\CompanyManagementController;
use App\Http\Controllers\Admin\MenuManagementController;
use App\Http\Controllers\Admin\MenuPreviewController;
use App\Http\Controllers\Admin\PermissionManagementController;
use App\Http\Controllers\Admin\RoleManagementController;
use App\Http\Controllers\Admin\RolePermissionManagementController;
use App\Http\Controllers\Admin\RouteListController;
use App\Http\Controllers\Admin\TwoFactorController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Admin\UserRoleManagementController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/login', function () {
    return redirect()->route('admin.login');
})->name('login');

Route::prefix('admin')->group(function (): void {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('admin.login.submit');
    Route::post('/logout', [AdminAuthController::class, 'logout'])->middleware('auth')->name('admin.logout');

    Route::middleware(['auth'])->group(function (): void {
        Route::get('/2fa', [TwoFactorController::class, 'showChallenge'])->name('admin.2fa.challenge');
        Route::post('/2fa', [TwoFactorController::class, 'verifyChallenge'])->name('admin.2fa.verify');

        Route::middleware(['admin2fa'])->group(function (): void {
            Route::redirect('/', '/admin/rbac/roles');

            Route::get('/dashboard', function () {
                return view('admin.dashboard', [
                    'sessionId' => session()->getId(),
                    'userId' => auth()->id(),
                    'rbacSnapshot' => session()->get('rbac_snapshot'),
                ]);
            })->name('admin.dashboard');

            Route::get('/dashboard.json', function () {
                return response()->json([
                    'session_id' => session()->getId(),
                    'user_id' => auth()->id(),
                    'rbac_snapshot' => session()->get('rbac_snapshot'),
                ]);
            })->name('admin.dashboard.json');

            Route::get('/security/2fa', [TwoFactorController::class, 'settings'])->name('admin.security.2fa');
            Route::post('/security/2fa/enable', [TwoFactorController::class, 'startEnable'])->name('admin.security.2fa.enable');
            Route::get('/security/2fa/setup', [TwoFactorController::class, 'showSetup'])->name('admin.security.2fa.setup');
            Route::post('/security/2fa/confirm', [TwoFactorController::class, 'confirmEnable'])->name('admin.security.2fa.confirm');
            Route::post('/security/2fa/disable', [TwoFactorController::class, 'disable'])->name('admin.security.2fa.disable');

            Route::get('/routes', [RouteListController::class, 'index'])->name('admin.routes.index');
            Route::get('/menu-preview', [MenuPreviewController::class, 'index'])->name('admin.menu_preview.index');

            Route::get('/users', [UserManagementController::class, 'index'])->name('admin.users.index');
            Route::get('/users/create', [UserManagementController::class, 'create'])->name('admin.users.create');
            Route::post('/users', [UserManagementController::class, 'store'])->name('admin.users.store');
            Route::get('/users/{user}', [UserManagementController::class, 'show'])->name('admin.users.show');
            Route::get('/users/{user}/edit', [UserManagementController::class, 'edit'])->name('admin.users.edit');
            Route::put('/users/{user}', [UserManagementController::class, 'update'])->name('admin.users.update');
            Route::post('/users/{user}/security/enable', [UserManagementController::class, 'enable'])->name('admin.users.security.enable');
            Route::post('/users/{user}/security/disable', [UserManagementController::class, 'disable'])->name('admin.users.security.disable');

            Route::get('/companies', [CompanyManagementController::class, 'index'])->name('admin.companies.index');
            Route::get('/companies/create', [CompanyManagementController::class, 'create'])->name('admin.companies.create');
            Route::post('/companies', [CompanyManagementController::class, 'store'])->name('admin.companies.store');
            Route::get('/companies/{company}/edit', [CompanyManagementController::class, 'edit'])->name('admin.companies.edit');
            Route::put('/companies/{company}', [CompanyManagementController::class, 'update'])->name('admin.companies.update');
            Route::delete('/companies/{company}', [CompanyManagementController::class, 'destroy'])->name('admin.companies.destroy');

            Route::get('/branches', [BranchManagementController::class, 'index'])->name('admin.branches.index');
            Route::get('/branches/create', [BranchManagementController::class, 'create'])->name('admin.branches.create');
            Route::post('/branches', [BranchManagementController::class, 'store'])->name('admin.branches.store');
            Route::get('/branches/{branch}/edit', [BranchManagementController::class, 'edit'])->name('admin.branches.edit');
            Route::put('/branches/{branch}', [BranchManagementController::class, 'update'])->name('admin.branches.update');
            Route::delete('/branches/{branch}', [BranchManagementController::class, 'destroy'])->name('admin.branches.destroy');

            Route::prefix('rbac')->group(function (): void {
            Route::get('/roles', [RoleManagementController::class, 'index'])->name('admin.rbac.roles.index');
            Route::post('/roles', [RoleManagementController::class, 'store'])->name('admin.rbac.roles.store');
            Route::get('/roles/{role}/edit', [RoleManagementController::class, 'edit'])->name('admin.rbac.roles.edit');
            Route::put('/roles/{role}', [RoleManagementController::class, 'update'])->name('admin.rbac.roles.update');
            Route::delete('/roles/{role}', [RoleManagementController::class, 'destroy'])->name('admin.rbac.roles.destroy');

            Route::get('/permissions', [PermissionManagementController::class, 'index'])->name('admin.rbac.permissions.index');
            Route::post('/permissions', [PermissionManagementController::class, 'store'])->name('admin.rbac.permissions.store');
            Route::post('/permissions/generate', [PermissionManagementController::class, 'generateCrud'])->name('admin.rbac.permissions.generate');
            Route::get('/permissions/{permission}/edit', [PermissionManagementController::class, 'edit'])->name('admin.rbac.permissions.edit');
            Route::put('/permissions/{permission}', [PermissionManagementController::class, 'update'])->name('admin.rbac.permissions.update');
            Route::delete('/permissions/{permission}', [PermissionManagementController::class, 'destroy'])->name('admin.rbac.permissions.destroy');

            Route::get('/roles/{role}/permissions', [RolePermissionManagementController::class, 'edit'])->name('admin.rbac.role_permissions.edit');
            Route::put('/roles/{role}/permissions', [RolePermissionManagementController::class, 'update'])->name('admin.rbac.role_permissions.update');

            Route::get('/menus', [MenuManagementController::class, 'index'])->name('admin.rbac.menus.index');
            Route::post('/menus', [MenuManagementController::class, 'store'])->name('admin.rbac.menus.store');
            Route::post('/menus/reorder', [MenuManagementController::class, 'reorder'])->name('admin.rbac.menus.reorder');
            Route::get('/menus/{menu}/edit', [MenuManagementController::class, 'edit'])->name('admin.rbac.menus.edit');
            Route::put('/menus/{menu}', [MenuManagementController::class, 'update'])->name('admin.rbac.menus.update');
            Route::delete('/menus/{menu}', [MenuManagementController::class, 'destroy'])->name('admin.rbac.menus.destroy');

            Route::get('/user-roles', [UserRoleManagementController::class, 'index'])->name('admin.rbac.user_roles.index');
            Route::post('/user-roles', [UserRoleManagementController::class, 'store'])->name('admin.rbac.user_roles.store');
            Route::delete('/user-roles', [UserRoleManagementController::class, 'destroy'])->name('admin.rbac.user_roles.destroy');
            });
        });
    });
});
