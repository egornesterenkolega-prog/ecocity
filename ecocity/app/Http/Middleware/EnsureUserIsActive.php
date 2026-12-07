<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * 1) Заблокированный пользователь в активной сессии принудительно выходит при следующем запросе.
 * 2) Пользователь с временным паролем обязан сменить его: все страницы, кроме смены пароля и выхода, ведут на /profile/password.
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();
        if ($user === null) {
            return $next($request);
        }

        if ($user->is_blocked) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', __('messages.user_blocked'));
        }

        if ($user->must_change_password
            && ! $request->routeIs('profile.password', 'profile.password.update', 'logout')) {
            return redirect()->route('profile.password');
        }

        return $next($request);
    }
}
