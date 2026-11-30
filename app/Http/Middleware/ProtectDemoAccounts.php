<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ProtectDemoAccounts
{
    // un visitatore che attiva la 2FA o cambia la password chiuderebbe fuori tutti gli altri
    private const LOCKED_ROUTES = [
        'user-password.update',
        'user-profile-information.update',
        'two-factor.enable',
        'two-factor.confirm',
        'two-factor.disable',
        'two-factor.regenerate-recovery-codes',
        'password.email',
        'password.update',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (config('demo.enabled') && $request->routeIs(self::LOCKED_ROUTES) && $this->targetsDemoAccount($request)) {
            return back()->with('error', __('ui.demoAccountLocked'));
        }

        return $next($request);
    }

    private function targetsDemoAccount(Request $request): bool
    {
        $email = $request->user()?->email ?? $request->input('email');

        return User::isDemoEmail($email);
    }
}
