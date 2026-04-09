<?php declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user === null) {
            return redirect()->route('admin.login');
        }

        if (! $user->twoFactorEnabled()) {
            $request->session()->put('admin_2fa_passed', true);

            return $next($request);
        }

        if ($request->session()->get('admin_2fa_passed') === true) {
            return $next($request);
        }

        return redirect()->route('admin.2fa.challenge');
    }
}