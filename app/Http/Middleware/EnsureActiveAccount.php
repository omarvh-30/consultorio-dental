<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('web');
        $user = $guard->user();
        $hasBrowserLogin = $request->session()->has($guard->getName());
        $expired = $hasBrowserLogin && now()->getTimestamp() >= $request->session()->get('login_expires_at', 0);

        if ($user && (! $user->is_active || $expired)) {
            $guard->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['message' => __('Unauthenticated.')], 401);
            }

            $login = redirect()->route('login');

            return $expired && $user->is_active
                ? $login->with('status', 'Vuelve a iniciar sesión para continuar.')
                : $login;
        }

        return $next($request);
    }
}
