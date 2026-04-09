<?php declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminRbacSnapshotService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminAuthController extends Controller
{
    public function __construct(
        private readonly AdminRbacSnapshotService $rbacSnapshot,
    ) {
    }

    public function showLogin()
    {
        return view('admin.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials)) {
            return back()
                ->withErrors(['email' => 'Email atau password salah.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        $user = $request->user();
        if ($user !== null) {
            if (! (bool) $user->is_active) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()
                    ->withErrors(['email' => 'Akun dinonaktifkan.'])
                    ->onlyInput('email');
            }

            $request->session()->forget('rbac_snapshot');

            if ($user->twoFactorEnabled()) {
                $request->session()->put('admin_2fa_passed', false);

                return redirect()->route('admin.2fa.challenge');
            }

            $request->session()->put('admin_2fa_passed', true);
            $request->session()->put('rbac_snapshot', $this->rbacSnapshot->build($user));
        }

        return redirect()->intended('/admin/rbac/roles');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->forget('rbac_snapshot');
        $request->session()->forget('admin_2fa_passed');
        $request->session()->forget('admin_2fa_setup');

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}