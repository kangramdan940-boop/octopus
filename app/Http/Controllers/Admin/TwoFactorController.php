<?php declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminRbacSnapshotService;
use App\Services\TwoFactorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;

class TwoFactorController extends Controller
{
    public function __construct(
        private readonly TwoFactorService $twoFactor,
        private readonly AdminRbacSnapshotService $rbacSnapshot,
    ) {
    }

    public function showChallenge(Request $request)
    {
        $user = $request->user();
        if ($user === null) {
            return redirect()->route('admin.login');
        }

        if (! $user->twoFactorEnabled()) {
            $request->session()->put('admin_2fa_passed', true);
            $request->session()->put('rbac_snapshot', $this->rbacSnapshot->build($user));

            return redirect()->intended('/admin/rbac/roles');
        }

        if ($request->session()->get('admin_2fa_passed') === true) {
            return redirect()->intended('/admin/rbac/roles');
        }

        return view('admin.2fa.challenge', [
            'user' => $user,
        ]);
    }

    public function verifyChallenge(Request $request)
    {
        $user = $request->user();
        if ($user === null) {
            return redirect()->route('admin.login');
        }

        if (! $user->twoFactorEnabled()) {
            $request->session()->put('admin_2fa_passed', true);
            $request->session()->put('rbac_snapshot', $this->rbacSnapshot->build($user));

            return redirect()->intended('/admin/rbac/roles');
        }

        $data = $request->validate([
            'code' => ['nullable', 'string'],
            'recovery_code' => ['nullable', 'string'],
        ]);

        $code = isset($data['code']) && is_string($data['code']) ? trim($data['code']) : '';
        $recovery = isset($data['recovery_code']) && is_string($data['recovery_code']) ? strtoupper(trim($data['recovery_code'])) : '';

        $secret = Crypt::decryptString((string) $user->two_factor_secret);

        $ok = false;

        if ($code !== '' && $this->twoFactor->verifyTotp($secret, $code)) {
            $ok = true;
        }

        if (! $ok && $recovery !== '') {
            $codes = [];

            if ($user->two_factor_recovery_codes !== null) {
                $codes = json_decode(Crypt::decryptString((string) $user->two_factor_recovery_codes), true);
                $codes = is_array($codes) ? array_values(array_map('strval', $codes)) : [];
            }

            $idx = array_search($recovery, $codes, true);
            if ($idx !== false) {
                unset($codes[$idx]);
                $codes = array_values($codes);

                $user->forceFill([
                    'two_factor_recovery_codes' => Crypt::encryptString(json_encode($codes, JSON_UNESCAPED_SLASHES)),
                ])->save();

                $ok = true;
            }
        }

        if (! $ok) {
            return back()->withErrors([
                'code' => 'Kode 2FA tidak valid.',
            ]);
        }

        $request->session()->put('admin_2fa_passed', true);
        $request->session()->put('rbac_snapshot', $this->rbacSnapshot->build($user));

        return redirect()->intended('/admin/rbac/roles');
    }

    public function settings(Request $request)
    {
        $user = $request->user();
        if ($user === null) {
            return redirect()->route('admin.login');
        }

        return view('admin.security.2fa.index', [
            'user' => $user,
        ]);
    }

    public function startEnable(Request $request)
    {
        $user = $request->user();
        if ($user === null) {
            return redirect()->route('admin.login');
        }

        if ($user->twoFactorEnabled()) {
            return redirect()->route('admin.security.2fa')->with('status', '2FA sudah aktif.');
        }

        $secret = $this->twoFactor->generateSecret();
        $recoveryCodes = $this->twoFactor->generateRecoveryCodes();

        $request->session()->put('admin_2fa_setup', [
            'secret' => $secret,
            'recovery_codes' => $recoveryCodes,
        ]);

        return redirect()->route('admin.security.2fa.setup');
    }

    public function showSetup(Request $request)
    {
        $user = $request->user();
        if ($user === null) {
            return redirect()->route('admin.login');
        }

        $setup = $request->session()->get('admin_2fa_setup');
        if (! is_array($setup) || ! isset($setup['secret'])) {
            return redirect()->route('admin.security.2fa')->with('status', 'Mulai enable 2FA dulu.');
        }

        $secret = (string) $setup['secret'];
        $recoveryCodes = isset($setup['recovery_codes']) && is_array($setup['recovery_codes']) ? $setup['recovery_codes'] : [];

        $appName = (string) config('app.name');
        $accountLabel = (string) $user->email;
        $otpauth = $this->twoFactor->otpAuthUri($appName, $accountLabel, $secret);

        return view('admin.security.2fa.setup', [
            'user' => $user,
            'secret' => $secret,
            'otpauth' => $otpauth,
            'recoveryCodes' => $recoveryCodes,
        ]);
    }

    public function confirmEnable(Request $request)
    {
        $user = $request->user();
        if ($user === null) {
            return redirect()->route('admin.login');
        }

        $setup = $request->session()->get('admin_2fa_setup');
        if (! is_array($setup) || ! isset($setup['secret'])) {
            return redirect()->route('admin.security.2fa')->with('status', 'Mulai enable 2FA dulu.');
        }

        $data = $request->validate([
            'code' => ['required', 'string'],
        ]);

        $secret = (string) $setup['secret'];
        $recoveryCodes = isset($setup['recovery_codes']) && is_array($setup['recovery_codes']) ? $setup['recovery_codes'] : [];

        if (! $this->twoFactor->verifyTotp($secret, (string) $data['code'])) {
            return back()->withErrors(['code' => 'Kode OTP tidak valid.']);
        }

        $user->forceFill([
            'two_factor_secret' => Crypt::encryptString($secret),
            'two_factor_recovery_codes' => Crypt::encryptString(json_encode(array_values(array_map('strval', $recoveryCodes)), JSON_UNESCAPED_SLASHES)),
            'two_factor_confirmed_at' => now(),
        ])->save();

        $request->session()->forget('admin_2fa_setup');
        $request->session()->put('admin_2fa_passed', true);

        return redirect()->route('admin.security.2fa')->with('status', '2FA berhasil diaktifkan.');
    }

    public function disable(Request $request)
    {
        $user = $request->user();
        if ($user === null) {
            return redirect()->route('admin.login');
        }

        $data = $request->validate([
            'password' => ['required', 'string'],
        ]);

        if (! Hash::check((string) $data['password'], (string) $user->password)) {
            return back()->withErrors(['password' => 'Password salah.']);
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        $request->session()->forget('admin_2fa_setup');
        $request->session()->put('admin_2fa_passed', true);

        return redirect()->route('admin.security.2fa')->with('status', '2FA berhasil dinonaktifkan.');
    }
}